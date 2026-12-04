<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\FrontierAccount;
use App\Models\FrontierMeter;
use App\Models\FrontierProperty;
use App\Models\Property;
use App\Models\Room;
use App\Services\Frontier\FrontierManager;
use Illuminate\Http\Request;

/** The owner's electricity (Frontier prepaid) meters on the website. Owners only: a PG manager never sees the login. */
class ElectricityController extends Controller
{
    public function __construct(private FrontierManager $frontier)
    {
    }

    private function owner(): int
    {
        abort_unless(auth()->user()->role === 'owner', 403);

        return (int) auth()->id();
    }

    public function index()
    {
        $ownerId = $this->owner();
        $accounts = $this->frontier->overview($ownerId);
        $pgs = Property::where('owner_id', $ownerId)->orderBy('name')->get(['id', 'name']);
        $rooms = Room::where('owner_id', $ownerId)->orderBy('room_number')->get(['id', 'property_id', 'room_number'])->groupBy('property_id');

        $actionsEnabled = $this->frontier->actionsEnabled();

        return view('owner.electricity.index', compact('accounts', 'pgs', 'rooms', 'actionsEnabled'));
    }

    public function connect(Request $request)
    {
        $ownerId = $this->owner();
        $data = $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:100',
            'base_url' => 'nullable|url|max:200',
        ]);

        try {
            $account = $this->frontier->connect($ownerId, trim($data['username']), $data['password'], $data['base_url'] ?? null);
        } catch (\App\Services\Frontier\FrontierException $e) {
            return back()->withInput($request->only('username', 'base_url'))->with('error', $e->getMessage());
        }

        return back()->with($account->status === 'ok' ? 'success' : 'error', $account->status === 'ok'
            ? 'Connected. Your Frontier properties and meters are below: choose the PG for each property, then the room of each meter.'
            : 'Connected, but the meters could not be read: ' . $account->last_error);
    }

    public function sync(FrontierAccount $account)
    {
        abort_unless($account->owner_id === $this->owner(), 404);
        $ok = $this->frontier->sync($account);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Meters updated.' : 'Could not update: ' . $account->refresh()->last_error);
    }

    public function disconnect(FrontierAccount $account)
    {
        abort_unless($account->owner_id === $this->owner(), 404);
        $account->delete(); // the saved password goes with it

        return back()->with('success', 'Disconnected. Your Frontier login was removed from Pizi.');
    }

    public function mapProperty(Request $request, FrontierProperty $fproperty)
    {
        $ownerId = $this->owner();
        $data = $request->validate(['property_id' => 'nullable|integer']);
        try {
            $done = $this->frontier->mapProperty($ownerId, $fproperty->id, $data['property_id'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
        abort_unless($done, 404);

        return back()->with('success', 'Saved.');
    }

    public function recharge(Request $request, FrontierMeter $fmeter)
    {
        $ownerId = $this->owner();
        $data = $request->validate(['amount' => 'required|numeric']);
        try {
            $log = $this->frontier->recharge($ownerId, auth()->id(), $fmeter->id, (float) $data['amount']);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($log->status === 'failed' ? 'error' : 'success', $log->message);
    }

    public function supply(Request $request, FrontierMeter $fmeter)
    {
        $ownerId = $this->owner();
        $data = $request->validate(['action' => 'required|in:on,off']);
        try {
            $log = $this->frontier->supply($ownerId, auth()->id(), $fmeter->id, $data['action']);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($log->status === 'failed' ? 'error' : 'success', $log->message);
    }

    public function mapMeter(Request $request, FrontierMeter $fmeter)
    {
        $ownerId = $this->owner();
        $data = $request->validate(['room_id' => 'nullable|integer']);
        try {
            $done = $this->frontier->mapMeter($ownerId, $fmeter->id, $data['room_id'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
        abort_unless($done, 404);

        return back()->with('success', 'Saved.');
    }
}
