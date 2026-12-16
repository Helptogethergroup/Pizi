<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Booking;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bookings: a tenant comes to the PG, books a bed (pays something now, says when they will move in)
 * and leaves. The bed they chose is kept for them (marked reserved). On the check-in day the owner
 * or PG manager presses Check in, and the Add Tenant form opens with these details filled in.
 */
class BookingController extends Controller
{
    public function index(Request $request)
    {
        $this->checkAccess();
        $ids = $this->propertyIds();
        $tab = in_array($request->query('tab'), ['upcoming', 'checked_in', 'cancelled', 'all'], true) ? $request->query('tab') : 'upcoming';
        $propertyId = $ids->contains((int) $request->query('property')) ? (int) $request->query('property') : null;
        $q = trim((string) $request->query('q', ''));

        $scope = fn () => Booking::whereIn('property_id', $ids)->when($propertyId, fn ($x) => $x->where('property_id', $propertyId));
        $today = now()->startOfDay();

        $bookings = $scope()
            ->with(['property:id,name', 'bed.room:id,room_number'])
            ->when($tab === 'upcoming', fn ($x) => $x->where('status', 'booked'))
            ->when($tab === 'checked_in', fn ($x) => $x->where('status', 'checked_in'))
            ->when($tab === 'cancelled', fn ($x) => $x->where('status', 'cancelled'))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', '%' . preg_replace('/\D/', '', $q) . '%')))
            ->when($tab === 'upcoming', fn ($x) => $x->orderBy('check_in_date'), fn ($x) => $x->latest())
            ->paginate(25)->withQueryString();

        $stats = [
            'upcoming' => $scope()->where('status', 'booked')->count(),
            'week' => $scope()->where('status', 'booked')->whereBetween('check_in_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->count(),
            'late' => $scope()->where('status', 'booked')->whereDate('check_in_date', '<', $today)->count(),
            'held' => (float) $scope()->where('status', 'booked')->sum('amount_paid'),
        ];

        $properties = Property::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);

        return view('owner.bookings.index', compact('bookings', 'stats', 'tab', 'properties', 'propertyId', 'q'));
    }

    public function create()
    {
        $this->checkAccess();

        return view('owner.bookings.form', [
            'booking' => new Booking(['booked_on' => now(), 'check_in_date' => now()->addDays(1), 'paid_for' => 'deposit', 'payment_method' => 'cash']),
            'properties' => Property::whereIn('id', $this->propertyIds())->with('locality')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->checkAccess();
        $data = $this->validated($request);

        try {
            $booking = DB::transaction(function () use ($data) {
                $this->holdBed($data['bed_id'] ?? null, (int) $data['property_id']);

                return Booking::create($data + [
                    'owner_id' => $this->effectiveOwnerId(),
                    'created_by' => auth()->id(),
                    'status' => 'booked',
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['bed_id' => $e->getMessage()])->withInput();
        }

        return redirect()->route('owner.bookings.index')
            ->with('success', 'Booking saved for ' . $booking->name . '. Check-in on ' . $booking->check_in_date->format('d M Y') . '.');
    }

    public function edit(Booking $booking)
    {
        $this->own($booking);
        if ($booking->status !== 'booked') {
            return redirect()->route('owner.bookings.index')->with('error', 'Only a booking that is still waiting can be changed.');
        }

        return view('owner.bookings.form', [
            'booking' => $booking->load('bed.room'),
            'properties' => Property::whereIn('id', $this->propertyIds())->with('locality')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $this->own($booking);
        if ($booking->status !== 'booked') {
            return redirect()->route('owner.bookings.index')->with('error', 'Only a booking that is still waiting can be changed.');
        }
        $data = $this->validated($request);

        try {
            DB::transaction(function () use ($booking, $data) {
                $newBed = $data['bed_id'] ?? null;
                if ((int) $newBed !== (int) $booking->bed_id) {
                    $this->releaseBed($booking);
                    $this->holdBed($newBed, (int) $data['property_id']);
                }
                $booking->update($data);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['bed_id' => $e->getMessage()])->withInput();
        }

        return redirect()->route('owner.bookings.index')->with('success', 'Booking updated.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->own($booking);
        if ($booking->status !== 'booked') {
            return back()->with('error', 'This booking is not waiting any more.');
        }
        $data = $request->validate([
            'cancel_reason' => 'nullable|string|max:500',
            'refund_amount' => 'nullable|numeric|min:0|max:' . max(0, (float) $booking->amount_paid),
        ]);

        DB::transaction(function () use ($booking, $data) {
            $this->releaseBed($booking);
            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $data['cancel_reason'] ?? null,
                'refund_amount' => $data['refund_amount'] ?? null,
            ]);
        });

        return back()->with('success', 'Booking of ' . $booking->name . ' cancelled' . ($booking->bed_id ? ' and the bed is free again' : '') . '.');
    }

    /** Check in: the Add Tenant form, filled in from this booking. The booking closes when the tenant is saved. */
    public function checkIn(Booking $booking)
    {
        $this->own($booking);
        if ($booking->status !== 'booked') {
            return back()->with('error', 'This booking is not waiting any more.');
        }

        return redirect()->route('owner.tenants.create', ['booking' => $booking->id]);
    }

    // ── helpers ──────────────────────────────────────────────────────

    private function validated(Request $request): array
    {
        $ids = $this->propertyIds()->map(fn ($i) => (int) $i)->all();
        $data = $request->validate([
            'property_id' => ['required', 'integer', \Illuminate\Validation\Rule::in($ids)],
            'bed_id' => 'nullable|integer|exists:beds,id',
            'room_number' => 'nullable|string|max:50',
            'bed_number' => 'nullable|string|max:20',
            'name' => 'required|string|max:200',
            'phone' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                if (strlen(preg_replace('/\D/', '', $value)) < 10) {
                    $fail('Enter a 10-digit mobile number.');
                }
            }],
            'email' => 'nullable|email|max:150',
            'monthly_rent' => 'required|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'paid_for' => 'required|in:' . implode(',', array_keys(Booking::PAID_FOR)),
            'payment_method' => 'nullable|in:' . implode(',', array_keys(Booking::METHODS)),
            'payment_reference' => 'nullable|string|max:100',
            'booked_on' => 'required|date',
            'check_in_date' => 'required|date|after_or_equal:booked_on',
            'notes' => 'nullable|string|max:1000',
        ], [
            'property_id.in' => 'Choose one of your PGs.',
            'check_in_date.after_or_equal' => 'The check-in date cannot be before the booking date.',
        ]);

        $data['phone'] = substr(preg_replace('/\D/', '', $data['phone']), -10);
        $data['amount_paid'] = (float) ($data['amount_paid'] ?? 0);
        if ($data['amount_paid'] > 0 && empty($data['payment_method'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment_method' => 'How was the money paid? Choose cash, UPI or another way.']);
        }
        if ($data['amount_paid'] <= 0) {
            $data['payment_method'] = null;
            $data['payment_reference'] = null;
        }
        // a bed from the list, or a room typed by hand, not both
        if (!empty($data['bed_id'])) {
            $data['room_number'] = null;
            $data['bed_number'] = null;
        }

        return $data;
    }

    /** Keeps the chosen bed for this booking: only a vacant bed of the same PG can be held. */
    private function holdBed($bedId, int $propertyId): void
    {
        if (!$bedId) {
            return;
        }
        $bed = Bed::where('id', $bedId)->where('property_id', $propertyId)->lockForUpdate()->first();
        if (!$bed || $bed->status !== 'vacant') {
            throw new \RuntimeException('This bed is no longer free. Choose another bed.');
        }
        $bed->update(['status' => 'reserved']);
    }

    /** Frees the bed this booking was holding (only if it is still just reserved). */
    private function releaseBed(Booking $booking): void
    {
        if ($booking->bed_id) {
            Bed::where('id', $booking->bed_id)->where('status', 'reserved')->whereNull('tenant_id')->update(['status' => 'vacant']);
        }
    }

    private function own(Booking $booking): void
    {
        $this->checkAccess();
        abort_unless($this->propertyIds()->contains($booking->property_id), 404);
    }

    private function propertyIds()
    {
        return auth()->user()->getManagedPropertyIds()->map(fn ($i) => (int) $i);
    }

    private function effectiveOwnerId()
    {
        $user = auth()->user();

        return $user->role === 'pg_manager' ? $user->owner_id : $user->id;
    }

    /** Bookings belong with tenants: a PG manager needs the Tenants feature. */
    private function checkAccess(): void
    {
        abort_unless(auth()->user()->hasFeature('tenants'), 403, 'You do not have access to Tenants.');
    }
}
