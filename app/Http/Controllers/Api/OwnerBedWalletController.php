<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BedPayment;
use App\Models\BedTopupPackage;
use App\Models\BedWalletTransaction;
use App\Services\BedBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;

/** The owner app's Bed Wallet: the deal, the balance, the history and the top-up (Razorpay). Owner only. */
class OwnerBedWalletController extends Controller
{
    public function __construct(private BedBillingService $billing)
    {
    }

    private function denied(Request $request)
    {
        return $request->user()->role === 'owner'
            ? null
            : response()->json(['success' => false, 'message' => 'Only the owner can use the Bed Wallet.'], 403);
    }

    public function show(Request $request)
    {
        if ($r = $this->denied($request)) {
            return $r;
        }
        $id = (int) $request->user()->id;
        $s = $this->billing->summary($id);
        $sub = $s['sub'];

        return response()->json(['success' => true, 'data' => [
            'enabled' => $this->billing->enabled(),
            'has_deal' => $s['on_plan'],
            'status' => $sub?->status,                 // active | expired | disabled | null
            'restricted' => $s['restricted'],
            'unit' => $s['unit'],                      // bed | room
            'units' => $s['units'],
            'beds' => $s['beds'],
            'rooms' => $s['rooms'],
            'price' => $s['price'],
            'gst_percent' => (float) $s['gst_percent'],
            'renewal_cost' => $s['renewal_cost'],
            'cycle_end' => $sub?->cycle_end?->toDateString(),
            'balance' => (float) $s['wallet']->balance,
            'packages' => BedTopupPackage::where('is_active', true)->orderBy('display_order')->orderBy('amount_inr')->get()
                ->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->name, 'amount_inr' => (int) $p->amount_inr,
                    'bonus_inr' => (int) $p->bonus_inr, 'wallet_credit' => (int) $p->wallet_credit,
                ])->values(),
            'transactions' => $s['wallet']->transactions()->limit(40)->get()
                ->map(fn ($t) => [
                    'id' => $t->id,
                    'type' => $t->type,                // credit | debit
                    'amount' => (float) $t->amount,
                    'balance_after' => (float) $t->balance_after,
                    'label' => BedWalletTransaction::sourceLabel($t->source),
                    'notes' => $t->notes,
                    'at' => $t->created_at?->toIso8601String(),
                ])->values(),
        ]]);
    }

    /** Step 1 of a top-up: make the Razorpay order for a package. */
    public function order(Request $request)
    {
        if ($r = $this->denied($request)) {
            return $r;
        }
        $data = $request->validate(['package_id' => 'required|integer']);
        $package = BedTopupPackage::where('is_active', true)->find($data['package_id']);
        if (!$package) {
            return response()->json(['success' => false, 'message' => 'This package is not available.'], 404);
        }
        $uid = (int) $request->user()->id;

        try {
            $order = $this->razorpay()->order->create([
                'amount' => (int) $package->amount_inr * 100,
                'currency' => 'INR',
                'receipt' => 'bed_' . $uid . '_' . time(),
                'notes' => ['purpose' => 'bed_wallet', 'user_id' => $uid, 'package_id' => $package->id],
            ]);
        } catch (\Throwable $e) {
            \Log::error('Bed wallet (app) order failed: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Could not start the payment. Please try again.'], 500);
        }

        BedPayment::create([
            'user_id' => $uid,
            'bed_topup_package_id' => $package->id,
            'amount_inr' => $package->amount_inr,
            'wallet_credit' => $package->wallet_credit,
            'razorpay_order_id' => $order['id'],
            'status' => 'created',
        ]);

        return response()->json(['success' => true, 'data' => [
            'key' => config('services.razorpay.key'),
            'order_id' => $order['id'],
            'amount' => $order['amount'],
            'currency' => $order['currency'],
            'name' => $package->name,
        ]]);
    }

    /** Step 2: the payment is done. Check Razorpay's signature, then credit the wallet exactly once. */
    public function verify(Request $request)
    {
        if ($r = $this->denied($request)) {
            return $r;
        }
        $data = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);
        $uid = (int) $request->user()->id;

        $payment = BedPayment::where('razorpay_order_id', $data['razorpay_order_id'])->where('user_id', $uid)->first();
        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'Payment not found.'], 404);
        }
        if ($payment->status === 'paid') {
            return response()->json(['success' => true, 'message' => 'Already added to your Bed Wallet.']);
        }

        try {
            $this->razorpay()->utility->verifyPaymentSignature($data);
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'failure_reason' => 'Signature check failed']);

            return response()->json(['success' => false, 'message' => 'The payment could not be verified. If money was deducted, it will be added to your wallet after we check it, or refunded.'], 422);
        }

        DB::transaction(function () use ($payment, $data) {
            $locked = BedPayment::lockForUpdate()->find($payment->id);
            if ($locked->status === 'paid') {
                return;
            }
            $locked->update(['status' => 'paid', 'razorpay_payment_id' => $data['razorpay_payment_id']]);
            $this->billing->credit(
                $locked->user_id, (float) $locked->wallet_credit, 'topup', $data['razorpay_payment_id'],
                'Top-up ₹' . number_format($locked->amount_inr) . ($locked->wallet_credit > $locked->amount_inr ? ' + ₹' . number_format($locked->wallet_credit - $locked->amount_inr) . ' bonus' : ''),
                null, 'topup:' . $locked->razorpay_order_id
            );
        });

        $s = $this->billing->summary($uid);

        return response()->json([
            'success' => true,
            'message' => 'Money added to your Bed Wallet.',
            'data' => [
                'balance' => (float) $s['wallet']->fresh()->balance,
                'plan_active' => $s['sub'] ? $s['sub']->fresh()->status === 'active' : null,
            ],
        ]);
    }

    private function razorpay(): Api
    {
        return new Api(config('services.razorpay.key'), config('services.razorpay.secret'));
    }
}
