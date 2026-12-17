<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\TenantCheckout;
use App\Services\TenantCheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * The owner app's tenant checkout, the same as the website (Owner\CheckoutController):
 * room check with photos, final account, money settled, the tenant's OTP, and the record afterwards.
 * Owners and PG managers with the Tenants permission.
 */
class OwnerCheckoutController extends Controller
{
    public function __construct(private TenantCheckoutService $checkouts) {}

    public function index(Request $request)
    {
        $ids = $this->propertyIds($request);
        $tab = $request->query('tab') === 'pending' ? 'pending' : 'all';
        $pg = in_array((int) $request->query('pg'), $ids, true) ? (int) $request->query('pg') : null;
        $base = fn () => TenantCheckout::whereIn('property_id', $ids)->when($pg, fn ($x) => $x->where('property_id', $pg));

        $rows = $base()->with(['tenant:id,name,phone', 'property:id,name'])
            ->when($tab === 'pending', fn ($x) => $x->where('settlement', '!=', 'settled'))
            ->when($request->filled('tenant'), fn ($x) => $x->where('tenant_id', (int) $request->query('tenant')))
            ->orderByDesc('checkout_date')->orderByDesc('id')->limit(200)->get();

        $tenants = Tenant::whereIn('property_id', $ids)->whereIn('status', ['notice_period', 'active'])
            ->with('property:id,name')
            ->orderByRaw("status = 'notice_period' DESC")->orderBy('notice_date')->orderBy('name')
            ->get(['id', 'name', 'phone', 'room_number', 'bed_number', 'status', 'notice_date', 'property_id']);

        return $this->ok([
            'stats' => [
                'month' => $base()->whereRaw("DATE_FORMAT(checkout_date, '%Y-%m') = ?", [now()->format('Y-m')])->count(),
                'refund_pending' => (float) $base()->where('settlement', 'refund_pending')->sum('balance'),
                'refund_count' => $base()->where('settlement', 'refund_pending')->count(),
                'refund_late' => $base()->where('settlement', 'refund_pending')->whereDate('refund_due_on', '<', now()->toDateString())->count(),
                'owed' => (float) $base()->where('settlement', 'due_from_tenant')->sum('balance'),
                'owed_count' => $base()->where('settlement', 'due_from_tenant')->count(),
            ],
            'checkouts' => $rows->map(fn ($c) => $this->row($c))->values(),
            'tenants' => $tenants->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'phone' => $t->phone,
                'room_number' => $t->room_number, 'bed_number' => $t->bed_number,
                'pg' => $t->property?->name, 'on_notice' => $t->status === 'notice_period',
                'notice_date' => $t->notice_date?->toDateString(),
            ])->values(),
            'pgs' => Property::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']),
            'methods' => TenantCheckoutService::METHODS,
        ]);
    }

    /** What the checkout form starts with. ?date=YYYY-MM-DD works it out for another day. */
    public function prepare(Request $request, $tenantId)
    {
        $tenant = $this->tenant($request, $tenantId);
        if (!$tenant) return $this->notFound();
        if ($tenant->status === 'left') {
            return $this->fail('This tenant has already moved out.', ['checkout_id' => $tenant->checkouts()->value('id')]);
        }

        $p = $this->checkouts->prepare($tenant, $this->dateFrom($request->query('date'), $tenant));
        $tenant->loadMissing('property:id,name');

        return $this->ok([
            'tenant' => [
                'id' => $tenant->id, 'name' => $tenant->name, 'phone' => $tenant->phone,
                'pg' => $tenant->property?->name, 'room_number' => $tenant->room_number, 'bed_number' => $tenant->bed_number,
                'move_in_date' => $tenant->move_in_date?->toDateString(), 'monthly_rent' => (float) $tenant->monthly_rent,
                'notice_reason' => $tenant->notice_reason,
            ],
            'date' => $p['date']->toDateString(),
            'deposit_held' => $p['deposit_held'],
            'lock_end' => $p['lock_end']?->toDateString(),
            'forfeits' => $p['forfeits'],
            'notice_given_on' => $p['notice_given_on']?->toDateString(),
            'notice_days_given' => $p['notice_days_given'],
            'notice_agreed' => $p['notice_agreed'],
            'no_notice' => $p['no_notice'],
            'short_notice' => $p['short_notice'],
            'bills_due' => $p['bills_due'],
            'charges' => $p['charges'],
            'refund_days' => $p['refund_days'],
            'checklist' => $p['checklist'],
            'last_meter' => $p['last_meter'],
            'charge_types' => collect(TenantCheckout::CHARGE_TYPES)->except('bill'),
            'methods' => TenantCheckoutService::METHODS,
        ]);
    }

    public function sendOtp(Request $request, $tenantId)
    {
        $tenant = $this->tenant($request, $tenantId);
        if (!$tenant) return $this->notFound();
        $r = $this->checkouts->sendOtp($tenant);

        return response()->json(['success' => $r['ok'], 'message' => $r['message'] ?? ''], $r['ok'] ? 200 : 422);
    }

    /** Complete the checkout. Multipart: photos[] files; checklist and charges may come as JSON text. */
    public function store(Request $request, $tenantId)
    {
        $tenant = $this->tenant($request, $tenantId);
        if (!$tenant) return $this->notFound();

        $input = $request->all();
        foreach (['checklist', 'charges', 'photo_captions'] as $k) {
            if (isset($input[$k]) && is_string($input[$k])) {
                $input[$k] = json_decode($input[$k], true) ?: [];
            }
        }

        $v = Validator::make($input + ['photos' => $request->file('photos', [])], [
            'checkout_date' => 'required|date|before_or_equal:today',
            'reason' => 'nullable|string|max:500',
            'checklist' => 'nullable|array|max:30',
            'checklist.*.label' => 'nullable|string|max:120',
            'checklist.*.note' => 'nullable|string|max:255',
            'meter_reading' => 'nullable|numeric|min:0|max:99999999',
            'photos' => 'nullable|array|max:12',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
            'photo_captions' => 'nullable|array',
            'charges' => 'nullable|array|max:40',
            'charges.*.type' => 'nullable|string|max:20',
            'charges.*.label' => 'nullable|string|max:150',
            'charges.*.amount' => 'nullable|numeric|min:0|max:10000000',
            'refund_days' => 'nullable|integer|min:0|max:365',
            'paid_now' => 'nullable|numeric|min:0|max:10000000',
            'method' => 'nullable|in:' . implode(',', array_keys(TenantCheckoutService::METHODS)),
            'reference' => 'nullable|string|max:100',
            'confirmed_by' => 'required|in:otp,owner',
            'otp' => 'nullable|required_if:confirmed_by,otp|string|max:10',
            'confirm_note' => 'nullable|required_if:confirmed_by,owner|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ], [
            'otp.required_if' => 'Enter the OTP the tenant got on their phone.',
            'confirm_note.required_if' => 'Write why the tenant could not give the OTP.',
            'checkout_date.before_or_equal' => 'The checkout date cannot be in the future.',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), $v->errors()->toArray());
        }
        $data = $v->validated();

        $photos = [];
        foreach ($request->file('photos', []) as $i => $file) {
            $photos[] = ['path' => $file->store('checkouts/' . $tenant->id, 'public'), 'caption' => $data['photo_captions'][$i] ?? null];
        }
        $data['photos'] = $photos;

        try {
            $checkout = $this->checkouts->complete($tenant, $data, $request->user()->id, function () use ($tenant, $data) {
                if ($data['confirmed_by'] === 'otp') {
                    $check = $this->checkouts->verifyOtp($tenant, (string) $data['otp']);
                    if (!$check['ok']) {
                        throw new RuntimeException('OTP: ' . $check['message']);
                    }
                }
            });
        } catch (RuntimeException $e) {
            foreach ($photos as $p) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($p['path']);
            }

            return $this->fail($e->getMessage());
        }

        return $this->ok($this->detail($checkout->fresh(['tenant', 'property:id,name', 'creator:id,name'])));
    }

    public function show(Request $request, $id)
    {
        $c = $this->checkout($request, $id);

        return $c ? $this->ok($this->detail($c->load(['tenant', 'property:id,name', 'creator:id,name']))) : $this->notFound();
    }

    public function pay(Request $request, $id)
    {
        $c = $this->checkout($request, $id);
        if (!$c) return $this->notFound();

        $v = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1|max:10000000',
            'method' => 'required|in:' . implode(',', array_keys(TenantCheckoutService::METHODS)),
            'reference' => 'nullable|string|max:100',
            'paid_on' => 'required|date|before_or_equal:today',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), $v->errors()->toArray());
        }

        try {
            $c = $this->checkouts->addPayment($c, $v->validated(), $request->user()->id);
        } catch (RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok($this->detail($c->load(['tenant', 'property:id,name', 'creator:id,name'])));
    }

    public function pdf(Request $request, $id)
    {
        $c = $this->checkout($request, $id);
        if (!$c) return $this->notFound();
        $c->load(['tenant', 'property', 'creator:id,name']);

        $bytes = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.checkout', ['c' => $c, 'methods' => TenantCheckoutService::METHODS])->setPaper('a4')->output();
        $name = 'checkout-' . \Illuminate\Support\Str::slug($c->tenant->name ?? 'tenant') . '-' . $c->checkout_date->format('Y-m-d') . '.pdf';

        return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $name . '"']);
    }

    private function row(TenantCheckout $c): array
    {
        return [
            'id' => $c->id,
            'tenant_id' => $c->tenant_id,
            'tenant_name' => $c->tenant?->name,
            'tenant_phone' => $c->tenant?->phone,
            'pg' => $c->property?->name,
            'room_number' => $c->room_number,
            'bed_number' => $c->bed_number,
            'checkout_date' => $c->checkout_date->toDateString(),
            'deposit_held' => (float) $c->deposit_held,
            'total_charges' => (float) $c->total_charges,
            'net_amount' => (float) $c->net_amount,
            'net_label' => $c->netLabel(),
            'paid_total' => (float) $c->paid_total,
            'balance' => (float) $c->balance,
            'settlement' => $c->settlement,
            'settlement_label' => $c->settlementLabel(),
            'refund_days' => $c->refund_days,
            'refund_due_on' => $c->refund_due_on?->toDateString(),
            'refund_late' => $c->settlement === 'refund_pending' && $c->refund_due_on && $c->refund_due_on->lt(today()),
        ];
    }

    private function detail(TenantCheckout $c): array
    {
        $users = \App\Models\User::whereIn('id', collect($c->payments)->pluck('by')->filter()->unique())->pluck('name', 'id');

        return $this->row($c) + [
            'move_in_date' => $c->tenant?->move_in_date?->toDateString(),
            'reason' => $c->reason,
            'notice_given_on' => $c->notice_given_on?->toDateString(),
            'short_notice' => (bool) $c->short_notice,
            'checklist' => $c->checklist ?? [],
            'meter_reading' => $c->meter_reading !== null ? (float) $c->meter_reading : null,
            'photos' => collect($c->photos ?? [])->map(fn ($p) => ['url' => asset('storage/' . $p['path']), 'caption' => $p['caption'] ?? null])->values(),
            'charges' => $c->charges ?? [],
            'bills_settled' => (float) $c->bills_settled,
            'payments' => collect($c->payments ?? [])->map(fn ($p) => $p + ['by_name' => $users[$p['by'] ?? 0] ?? null])->values(),
            'confirmed_by' => $c->confirmed_by,
            'confirm_note' => $c->confirm_note,
            'confirmed_at' => $c->confirmed_at?->toDateTimeString(),
            'done_by' => $c->creator?->name,
            'notes' => $c->notes,
        ];
    }

    private function dateFrom(?string $value, Tenant $tenant): Carbon
    {
        try {
            $d = $value ? Carbon::parse($value) : null;
        } catch (\Throwable) {
            $d = null;
        }
        $d ??= $tenant->notice_date && $tenant->notice_date->lte(now()) ? $tenant->notice_date : now();

        return $d->gt(now()) ? now()->startOfDay() : $d->copy()->startOfDay();
    }

    private function tenant(Request $request, $id): ?Tenant
    {
        return Tenant::whereIn('property_id', $this->propertyIds($request))->find($id);
    }

    private function checkout(Request $request, $id): ?TenantCheckout
    {
        return TenantCheckout::whereIn('property_id', $this->propertyIds($request))->find($id);
    }

    private function propertyIds(Request $request): array
    {
        return $request->user()->getManagedPropertyIds()->map(fn ($i) => (int) $i)->all();
    }

    private function ok($data)
    {
        return response()->json(['success' => true, 'data' => $data]);
    }

    private function fail(string $message, array $errors = [], int $code = 422)
    {
        return response()->json(['success' => false, 'message' => $message] + ($errors ? ['errors' => $errors] : []), $code);
    }

    private function notFound()
    {
        return response()->json(['success' => false, 'message' => 'Not found'], 404);
    }
}
