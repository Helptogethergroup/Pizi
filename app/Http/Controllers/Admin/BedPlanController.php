<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BedPlan;
use App\Models\BedSubscription;
use App\Models\BedTopupPackage;
use App\Models\BedWalletTransaction;
use App\Models\User;
use App\Services\BedBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Admin control of the Bed Plan: prices, top-up packages, who is on the plan, and every wallet. */
class BedPlanController extends Controller
{
    public function __construct(private BedBillingService $billing)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        $owners = User::where('role', 'owner')
            ->leftJoin('bed_subscriptions as s', 's.user_id', '=', 'users.id')
            ->leftJoin('bed_wallets as w', 'w.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.phone', 'users.email',
                's.status as plan_status', 's.cycle_end', 's.custom_price_per_bed', 's.bed_plan_id', 's.billing_unit', 's.gst_percent',
                DB::raw('(SELECT price_per_bed FROM bed_plans bp WHERE bp.id = s.bed_plan_id) as plan_price'),
                DB::raw('(SELECT COUNT(*) FROM rooms r WHERE r.owner_id = users.id AND r.deleted_at IS NULL) as room_count'),
                DB::raw('COALESCE(w.balance, 0) as wallet_balance'),
                DB::raw('(SELECT COUNT(*) FROM beds b WHERE b.owner_id = users.id AND b.deleted_at IS NULL) as bed_count'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('users.name', 'like', "%{$search}%")
                ->orWhere('users.phone', 'like', "%{$search}%")->orWhere('users.email', 'like', "%{$search}%")))
            ->when($status === 'none', fn ($q) => $q->whereNull('s.id'))
            ->when(in_array($status, ['active', 'expired', 'disabled'], true), fn ($q) => $q->where('s.status', $status))
            ->orderByRaw("FIELD(COALESCE(s.status, 'zz'), 'expired', 'active', 'disabled', 'zz')")
            ->orderBy('users.name')
            ->paginate(25)
            ->withQueryString();

        // the two money cards follow the period the admin picks
        $periods = ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'month' => 'This month'];
        $period = array_key_exists((string) $request->get('period'), $periods) ? (string) $request->get('period') : '30';
        $since = $period === 'month' ? now()->startOfMonth() : now()->subDays((int) $period);

        $stats = [
            'active' => BedSubscription::where('status', 'active')->count(),
            'expired' => BedSubscription::where('status', 'expired')->count(),
            'disabled' => BedSubscription::where('status', 'disabled')->count(),
            'not_on_plan' => User::where('role', 'owner')->whereDoesntHave('bedSubscription')->count(),
            'wallet_total' => (float) DB::table('bed_wallets')->sum('balance'),
            'topups_30d' => (float) DB::table('bed_wallet_transactions')->where('source', 'topup')->where('created_at', '>=', $since)->sum('amount'),
            'billed_30d' => (float) DB::table('bed_wallet_transactions')->whereIn('source', ['plan_renewal', 'new_beds'])->where('created_at', '>=', $since)->sum('amount'),
        ];

        // which owners are behind a money card (the card the admin clicked)
        $view = in_array($request->get('view'), ['wallet', 'topups', 'billed'], true) ? $request->get('view') : null;
        $money = null;
        if ($view === 'wallet') {
            $money = DB::table('bed_wallets as w')->join('users as u', 'u.id', '=', 'w.user_id')
                ->where('w.balance', '>', 0)->orderByDesc('w.balance')
                ->get(['u.id', 'u.name', 'u.phone', DB::raw('w.balance as amount'), DB::raw('NULL as entries'), DB::raw('NULL as last_at')]);
        } elseif ($view) {
            $sources = $view === 'topups' ? ['topup'] : ['plan_renewal', 'new_beds'];
            $money = DB::table('bed_wallet_transactions as t')->join('users as u', 'u.id', '=', 't.user_id')
                ->whereIn('t.source', $sources)->where('t.created_at', '>=', $since)
                ->groupBy('u.id', 'u.name', 'u.phone')->orderByRaw('SUM(t.amount) DESC')
                ->get(['u.id', 'u.name', 'u.phone', DB::raw('SUM(t.amount) as amount'), DB::raw('COUNT(*) as entries'), DB::raw('MAX(t.created_at) as last_at')]);
        }

        $pickOwners = User::where('role', 'owner')->orderBy('name')->get(['id', 'name', 'phone']);

        return view('admin.bed-plans.index', [
            'pickOwners' => $pickOwners,
            'enabled' => $this->billing->enabled(),
            'plans' => BedPlan::orderByDesc('is_default')->orderBy('id')->get(),
            'packages' => BedTopupPackage::orderBy('display_order')->orderBy('amount_inr')->get(),
            'owners' => $owners,
            'stats' => $stats,
            'periods' => $periods,
            'view' => $view,
            'money' => $money,
            'period' => $period,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function settings(Request $request)
    {
        $this->billing->setSetting('enabled', $request->boolean('enabled') ? '1' : '0');

        return back()->with('success', $request->boolean('enabled')
            ? 'Bed Plan is ON. Owners who are on the plan are charged and restricted as set.'
            : 'Bed Plan is OFF. Nobody is charged and nobody is restricted until you switch it on again.');
    }

    // ── plans (price lists) ──────────────────────────────────────────────

    public function planStore(Request $request)
    {
        $data = $this->validatePlan($request);
        DB::transaction(function () use ($data) {
            if ($data['is_default'] ?? false) {
                BedPlan::query()->update(['is_default' => false]);
            }
            BedPlan::create($data);
        });

        return back()->with('success', 'Plan added.');
    }

    public function planUpdate(Request $request, BedPlan $plan)
    {
        $data = $this->validatePlan($request);
        DB::transaction(function () use ($data, $plan) {
            if ($data['is_default'] ?? false) {
                BedPlan::where('id', '!=', $plan->id)->update(['is_default' => false]);
            }
            $plan->update($data);
        });

        return back()->with('success', 'Plan updated. The new price is used from each owner\'s next charge.');
    }

    private function validatePlan(Request $request): array
    {
        $v = $request->validate([
            'name' => 'required|string|max:100',
            'price_per_bed' => 'required|numeric|min:0|max:100000',
            'gst_percent' => 'required|numeric|min:0|max:40',
            'description' => 'nullable|string|max:500',
        ]);
        $v['is_default'] = $request->boolean('is_default');
        $v['is_active'] = $request->boolean('is_active', true);

        return $v;
    }

    // ── top-up packages ──────────────────────────────────────────────────

    public function packageStore(Request $request)
    {
        BedTopupPackage::create($this->validatePackage($request));

        return back()->with('success', 'Top-up package added.');
    }

    public function packageUpdate(Request $request, BedTopupPackage $package)
    {
        $package->update($this->validatePackage($request));

        return back()->with('success', 'Top-up package updated.');
    }

    private function validatePackage(Request $request): array
    {
        $v = $request->validate([
            'name' => 'required|string|max:100',
            'amount_inr' => 'required|integer|min:1|max:1000000',
            'bonus_inr' => 'nullable|integer|min:0|max:1000000',
            'display_order' => 'nullable|integer|min:0|max:1000',
        ]);
        $v['bonus_inr'] = (int) ($v['bonus_inr'] ?? 0);
        $v['display_order'] = (int) ($v['display_order'] ?? 0);
        $v['is_active'] = $request->boolean('is_active', true);

        return $v;
    }

    // ── owners ───────────────────────────────────────────────────────────

    public function owner(User $owner)
    {
        abort_unless($owner->role === 'owner', 404);

        return view('admin.bed-plans.owner', [
            'owner' => $owner,
            'summary' => $this->billing->summary($owner->id),
            'plans' => BedPlan::where('is_active', true)->orderByDesc('is_default')->get(),
            'transactions' => BedWalletTransaction::where('user_id', $owner->id)->latest('id')->paginate(30),
            'enabled' => $this->billing->enabled(),
        ]);
    }

    /** Start a deal with this owner: what is charged (bed or room), the price and the GST. The first month is charged now. */
    public function activate(Request $request, User $owner)
    {
        abort_unless($owner->role === 'owner', 404);
        $data = $this->validateDeal($request);

        $sub = $this->billing->activate(
            $owner->id, null, (float) $data['price'], auth()->user(),
            $data['billing_unit'], (float) $data['gst_percent'], $data['notes'] ?? null
        );

        if ($sub->status === 'active') {
            $this->tellOwnerPlanStarted($owner, $sub);
        }

        return back()->with($sub->status === 'active' ? 'success' : 'error', $sub->status === 'active'
            ? "Deal started with {$owner->name}: ₹" . number_format((float) $data['price'], 2) . " per {$data['billing_unit']} a month. This month is paid from the Bed Wallet."
            : "Deal started with {$owner->name}, but the Bed Wallet cannot pay this month, so they are restricted until they recharge.");
    }

    /** Step 3 is done: the first month was paid from the Bed Wallet. Tell the owner on WhatsApp (never blocks the deal if it fails). */
    private function tellOwnerPlanStarted(User $owner, BedSubscription $sub): void
    {
        try {
            if (!$owner->phone) {
                return;
            }
            $s = $this->billing->summary($owner->id);
            app(\App\Services\WhatsAppService::class)->sendTemplate($owner->phone, 'bed_plan_started', [
                $owner->name ?: 'there',
                rtrim(rtrim(number_format($s['price'], 2, '.', ''), '0'), '.'),
                $s['unit'],
                number_format($s['renewal_cost'], 2, '.', ''),
                $sub->cycle_end?->format('d M Y') ?? '-',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Bed Plan WhatsApp notice failed', ['owner' => $owner->id, 'error' => $e->getMessage()]);
        }
    }

    private function validateDeal(Request $request): array
    {
        return $request->validate([
            'billing_unit' => 'required|in:bed,room',
            'price' => 'required|numeric|min:0.01|max:100000',
            'gst_percent' => 'required|numeric|min:0|max:40',
            'notes' => 'nullable|string|max:500',
        ]);
    }
    public function disable(User $owner)
    {
        abort_unless($owner->role === 'owner', 404);
        $this->billing->disable($owner->id);

        return back()->with('success', "{$owner->name} is off the Bed Plan: no charge and no restriction.");
    }

    /** Change the deal of an owner who is already on the plan. Used from the next charge; this month stays as it was paid. */
    public function price(Request $request, User $owner)
    {
        abort_unless($owner->role === 'owner', 404);
        $data = $this->validateDeal($request);
        $sub = $this->billing->subscriptionFor($owner->id);
        if (!$sub) {
            return back()->with('error', 'Start a deal with this owner first.');
        }

        $unitChanged = $this->billing->unitOf($sub) !== $data['billing_unit'];
        $sub->billing_unit = $data['billing_unit'];
        $sub->custom_price_per_bed = $data['price'];
        $sub->gst_percent = $data['gst_percent'];
        $sub->notes = $data['notes'] ?? null;
        if ($unitChanged) {
            // this month was paid on the old basis: count what the owner has now under the new one as paid, so nothing is charged twice
            $sub->paid_beds = $this->billing->billedCount($sub);
        }
        $sub->save();

        return back()->with('success', 'Deal saved. It is used from this owner\'s next charge.');
    }
    /** Put money into, or take money out of, one owner's Bed Wallet by hand. */
    public function adjust(Request $request, User $owner)
    {
        abort_unless($owner->role === 'owner', 404);
        $data = $request->validate([
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'notes' => 'required|string|max:300',
        ]);

        try {
            if ($data['type'] === 'credit') {
                $this->billing->credit($owner->id, (float) $data['amount'], 'admin_credit', null, $data['notes'], auth()->user());
            } else {
                $this->billing->adminDebit($owner->id, (float) $data['amount'], $data['notes'], auth()->user());
            }
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bed Wallet updated.');
    }
}
