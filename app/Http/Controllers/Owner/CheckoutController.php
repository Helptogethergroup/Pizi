<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\TenantCheckout;
use App\Services\TenantCheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Tenant checkout for owners and PG managers: start from a tenant who is leaving, check the room (with photos),
 * settle the account (deposit, unpaid bills, last month's rent, damage), take the tenant's OTP, and keep the record.
 */
class CheckoutController extends Controller
{
    public function __construct(private TenantCheckoutService $checkouts) {}

    public function index(Request $request)
    {
        $this->checkAccess();
        $ids = $this->propertyIds();
        $tab = in_array($request->query('tab'), ['pending', 'all'], true) ? $request->query('tab') : 'all';
        $propertyId = $ids->contains((int) $request->query('property')) ? (int) $request->query('property') : null;
        $q = trim((string) $request->query('q', ''));

        $base = fn () => TenantCheckout::whereIn('property_id', $ids)
            ->when($propertyId, fn ($x) => $x->where('property_id', $propertyId));

        $list = $base()->with(['tenant:id,name,phone', 'property:id,name'])
            ->when($tab === 'pending', fn ($x) => $x->where('settlement', '!=', 'settled'))
            ->when($q !== '', fn ($x) => $x->whereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', '%' . preg_replace('/\D/', '', $q) . '%')))
            ->orderByDesc('checkout_date')->orderByDesc('id')->paginate(25)->withQueryString();

        $month = now()->format('Y-m');
        $stats = [
            'month' => $base()->whereRaw("DATE_FORMAT(checkout_date, '%Y-%m') = ?", [$month])->count(),
            'refund_pending' => (float) $base()->where('settlement', 'refund_pending')->sum('balance'),
            'refund_count' => $base()->where('settlement', 'refund_pending')->count(),
            'refund_late' => $base()->where('settlement', 'refund_pending')->whereDate('refund_due_on', '<', now()->toDateString())->count(),
            'owed' => (float) $base()->where('settlement', 'due_from_tenant')->sum('balance'),
            'owed_count' => $base()->where('settlement', 'due_from_tenant')->count(),
        ];

        // tenants who can be checked out: the ones on notice first
        $tenants = Tenant::whereIn('property_id', $ids)->whereIn('status', ['notice_period', 'active'])
            ->orderByRaw("status = 'notice_period' DESC")->orderBy('notice_date')->orderBy('name')
            ->get(['id', 'name', 'phone', 'room_number', 'bed_number', 'status', 'notice_date']);
        $properties = Property::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);

        return view('owner.checkouts.index', compact('tab', 'list', 'stats', 'tenants', 'properties', 'propertyId', 'q'));
    }

    public function create(Request $request, Tenant $tenant)
    {
        $this->own($tenant);
        if ($tenant->status === 'left') {
            $last = $tenant->checkouts()->first();

            return $last ? redirect()->route('owner.checkouts.show', $last) : redirect()->route('owner.tenants.show', $tenant)->with('error', 'This tenant has already moved out.');
        }

        $date = $this->dateFrom($request->query('date'), $tenant);
        $prep = $this->checkouts->prepare($tenant, $date);
        $tenant->loadMissing('property:id,name');

        return view('owner.checkouts.create', [
            'tenant' => $tenant,
            'prep' => $prep,
            'methods' => TenantCheckoutService::METHODS,
            'types' => collect(TenantCheckout::CHARGE_TYPES)->except('bill')->all(),
        ]);
    }

    public function sendOtp(Tenant $tenant)
    {
        $this->own($tenant);
        $r = $this->checkouts->sendOtp($tenant);

        return response()->json(['ok' => $r['ok'], 'message' => $r['message'] ?? ''], $r['ok'] ? 200 : 422);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $this->own($tenant);
        $data = $request->validate([
            'checkout_date' => 'required|date|before_or_equal:today',
            'reason' => 'nullable|string|max:500',
            'checklist' => 'nullable|array|max:30',
            'checklist.*.label' => 'nullable|string|max:120',
            'checklist.*.ok' => 'nullable',
            'checklist.*.note' => 'nullable|string|max:255',
            'meter_reading' => 'nullable|numeric|min:0|max:99999999',
            'photos' => 'nullable|array|max:12',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
            'photo_captions' => 'nullable|array',
            'photo_captions.*' => 'nullable|string|max:100',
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

        $photos = [];
        foreach ($request->file('photos', []) as $i => $file) {
            $photos[] = [
                'path' => $file->store('checkouts/' . $tenant->id, 'public'),
                'caption' => $data['photo_captions'][$i] ?? null,
            ];
        }
        $data['photos'] = $photos;

        try {
            $checkout = $this->checkouts->complete($tenant, $data, auth()->id(), fn () => $this->confirm($tenant, $data));
        } catch (RuntimeException $e) {
            $this->dropPhotos($photos);

            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()->route('owner.checkouts.show', $checkout)->with('success', '✓ ' . $tenant->name . ' checked out. The bed is free now.');
    }

    public function show(TenantCheckout $checkout)
    {
        $this->ownCheckout($checkout);
        $checkout->load(['tenant', 'property:id,name', 'creator:id,name']);
        $users = \App\Models\User::whereIn('id', collect($checkout->payments)->pluck('by')->filter()->unique())->pluck('name', 'id');

        return view('owner.checkouts.show', ['c' => $checkout, 'users' => $users, 'methods' => TenantCheckoutService::METHODS]);
    }

    public function pay(Request $request, TenantCheckout $checkout)
    {
        $this->ownCheckout($checkout);
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:10000000',
            'method' => 'required|in:' . implode(',', array_keys(TenantCheckoutService::METHODS)),
            'reference' => 'nullable|string|max:100',
            'paid_on' => 'required|date|before_or_equal:today',
        ]);

        try {
            $this->checkouts->addPayment($checkout, $data, auth()->id());
        } catch (RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('success', $checkout->isRefund() ? '✓ Refund saved.' : '✓ Payment saved.');
    }

    public function pdf(TenantCheckout $checkout)
    {
        $this->ownCheckout($checkout);
        $checkout->load(['tenant', 'property', 'creator:id,name']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.checkout', ['c' => $checkout, 'methods' => TenantCheckoutService::METHODS])->setPaper('a4');

        return $pdf->download('checkout-' . \Illuminate\Support\Str::slug($checkout->tenant->name ?? 'tenant') . '-' . $checkout->checkout_date->format('Y-m-d') . '.pdf');
    }

    /** The tenant's OTP, checked only once the rest of the form is fine. */
    private function confirm(Tenant $tenant, array $data): void
    {
        if ($data['confirmed_by'] === 'otp') {
            $check = $this->checkouts->verifyOtp($tenant, (string) $data['otp']);
            if (!$check['ok']) {
                throw new RuntimeException('OTP: ' . $check['message']);
            }
        }
    }

    private function dropPhotos(array $photos): void
    {
        foreach ($photos as $p) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($p['path']);
        }
    }

    /** The day from the form (never in the future); otherwise the leaving date when it has come, else today. */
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

    private function own(Tenant $tenant): void
    {
        $this->checkAccess();
        abort_unless($this->propertyIds()->contains((int) $tenant->property_id), 404);
    }

    private function ownCheckout(TenantCheckout $checkout): void
    {
        $this->checkAccess();
        abort_unless($this->propertyIds()->contains((int) $checkout->property_id), 404);
    }

    private function propertyIds()
    {
        return auth()->user()->getManagedPropertyIds()->map(fn ($i) => (int) $i);
    }

    private function checkAccess(): void
    {
        abort_unless(auth()->user()->hasFeature('tenants'), 403, 'You do not have access to Tenants.');
    }
}
