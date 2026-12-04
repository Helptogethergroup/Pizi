<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FrontierAccount;
use App\Models\Property;
use App\Models\Room;
use App\Services\Frontier\FrontierException;
use App\Services\Frontier\FrontierManager;
use Illuminate\Http\Request;

/** The owner app's electricity (Frontier prepaid) meters. Owners only; the Frontier password is never sent back. */
class OwnerElectricityController extends Controller
{
    public function __construct(private FrontierManager $frontier)
    {
    }

    private function ownerId(Request $request): ?int
    {
        $u = $request->user();

        return $u && $u->role === 'owner' ? (int) $u->id : null;
    }

    private function deny()
    {
        return response()->json(['success' => false, 'message' => 'Only the owner can use electricity meters.'], 403);
    }

    private function fail(string $message, int $code = 422)
    {
        return response()->json(['success' => false, 'message' => $message], $code);
    }

    public function index(Request $request)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }

        return response()->json(['success' => true, 'data' => [
            'accounts' => $this->frontier->overview($owner),
            'actions_enabled' => $this->frontier->actionsEnabled(),
            // what the owner can choose from when mapping
            'pgs' => Property::where('owner_id', $owner)->orderBy('name')->get(['id', 'name']),
            'rooms' => Room::where('owner_id', $owner)->orderBy('room_number')->get(['id', 'property_id', 'room_number']),
        ]]);
    }

    public function connect(Request $request)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $data = $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:100',
            'base_url' => 'nullable|url|max:200',
        ]);
        try {
            $account = $this->frontier->connect($owner, trim($data['username']), $data['password'], $data['base_url'] ?? null);
        } catch (FrontierException $e) {
            return $this->fail($e->getMessage());
        }

        return response()->json(['success' => true, 'data' => ['status' => $account->status, 'message' => $account->last_error, 'accounts' => $this->frontier->overview($owner)]]);
    }

    public function sync(Request $request, int $id)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $account = FrontierAccount::where('owner_id', $owner)->find($id);
        if (!$account) {
            return $this->fail('Not found.', 404);
        }
        $ok = $this->frontier->sync($account);

        return response()->json(['success' => $ok, 'message' => $ok ? 'Meters updated.' : $account->refresh()->last_error, 'data' => ['accounts' => $this->frontier->overview($owner)]], $ok ? 200 : 422);
    }

    public function disconnect(Request $request, int $id)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $account = FrontierAccount::where('owner_id', $owner)->find($id);
        if (!$account) {
            return $this->fail('Not found.', 404);
        }
        $account->delete();

        return response()->json(['success' => true, 'data' => ['accounts' => $this->frontier->overview($owner)]]);
    }

    public function mapProperty(Request $request, int $id)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $data = $request->validate(['property_id' => 'nullable|integer']);
        try {
            $done = $this->frontier->mapProperty($owner, $id, $data['property_id'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }

        return $done ? response()->json(['success' => true, 'data' => ['accounts' => $this->frontier->overview($owner)]]) : $this->fail('Not found.', 404);
    }

    public function recharge(Request $request, int $id)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $data = $request->validate(['amount' => 'required|numeric']);
        try {
            $log = $this->frontier->recharge($owner, $request->user()->id, $id, (float) $data['amount']);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }

        return response()->json(['success' => $log->status !== 'failed', 'message' => $log->message, 'data' => ['status' => $log->status, 'accounts' => $this->frontier->overview($owner)]], $log->status === 'failed' ? 422 : 200);
    }

    public function supply(Request $request, int $id)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $data = $request->validate(['action' => 'required|in:on,off']);
        try {
            $log = $this->frontier->supply($owner, $request->user()->id, $id, $data['action']);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }

        return response()->json(['success' => $log->status !== 'failed', 'message' => $log->message, 'data' => ['status' => $log->status, 'accounts' => $this->frontier->overview($owner)]], $log->status === 'failed' ? 422 : 200);
    }

    public function mapMeter(Request $request, int $id)
    {
        if (!($owner = $this->ownerId($request))) {
            return $this->deny();
        }
        $data = $request->validate(['room_id' => 'nullable|integer']);
        try {
            $done = $this->frontier->mapMeter($owner, $id, $data['room_id'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }

        return $done ? response()->json(['success' => true, 'data' => ['accounts' => $this->frontier->overview($owner)]]) : $this->fail('Not found.', 404);
    }
}
