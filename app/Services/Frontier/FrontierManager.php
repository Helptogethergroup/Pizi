<?php

namespace App\Services\Frontier;

use App\Models\FrontierAccount;
use App\Models\FrontierAction;
use App\Models\FrontierMeter;
use App\Models\FrontierProperty;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

/**
 * Everything the website and the app do with an owner's Frontier meters: connect, sync, map a Frontier property to a
 * PG and a meter to a room. Every method takes the OWNER id and only touches that owner's rows.
 */
class FrontierManager
{
    public function client(FrontierAccount $account): FrontierClient
    {
        return new FrontierClient($account->username, $account->password, $account->base_url ?: FrontierClient::DEFAULT_BASE_URL);
    }

    /**
     * Checks the login with Frontier first; only a login that works is saved. Then reads the meters.
     *
     * @throws FrontierException
     */
    public function connect(int $ownerId, string $username, string $password, ?string $baseUrl = null): FrontierAccount
    {
        $baseUrl = $baseUrl ?: FrontierClient::DEFAULT_BASE_URL;
        (new FrontierClient($username, $password, $baseUrl))->properties(); // throws when it does not work

        $account = FrontierAccount::updateOrCreate(
            ['owner_id' => $ownerId, 'username' => $username],
            ['password' => $password, 'base_url' => $baseUrl, 'status' => 'new', 'last_error' => null]
        );
        $this->sync($account);

        return $account->refresh();
    }

    /**
     * Reads the properties and meters from Frontier and saves them. Mappings the owner made are kept.
     * An account that fails is marked with the reason (shown to the owner) instead of crashing the caller.
     */
    public function sync(FrontierAccount $account): bool
    {
        try {
            $client = $this->client($account);
            $properties = $client->properties();

            DB::transaction(function () use ($account, $client, $properties) {
                foreach ($properties as $p) {
                    $fp = FrontierProperty::updateOrCreate(
                        ['frontier_account_id' => $account->id, 'frontier_id' => (int) $p['id']],
                        ['display_name' => (string) ($p['displayname'] ?? ('Property ' . $p['id'])), 'balance' => $p['balance'] ?? null]
                    );
                    foreach ($client->meters((int) $p['id']) as $m) {
                        FrontierMeter::updateOrCreate(
                            ['frontier_account_id' => $account->id, 'frontier_id' => (int) $m['id']],
                            [
                                'frontier_property_id' => $fp->id,
                                'meter_no' => $m['meterno'] ?? null,
                                'display_name' => $m['displayname'] ?? null,
                                'kwh_eb' => $m['kwheb'] ?? null,
                                'kwh_dg' => $m['kwhdg'] ?? null,
                                'balance' => $m['balance'] ?? null,
                                'is_connected' => ($m['isconnected'] ?? 'Y') === 'Y',
                                'eb_tariff' => $m['ebtariff'] ?? null,
                                'dg_tariff' => $m['dgtariff'] ?? null,
                                'eb_load' => $m['ebload'] ?? null,
                                'dg_load' => $m['dgload'] ?? null,
                                'meter_synced_at' => !empty($m['syncat']) ? \Illuminate\Support\Carbon::parse($m['syncat']) : null,
                            ]
                        );
                    }
                }
            });

            $account->update(['status' => 'ok', 'last_error' => null, 'last_synced_at' => now()]);
            $this->autoMatchRooms($account);

            return true;
        } catch (FrontierException $e) {
            $account->update(['status' => 'error', 'last_error' => mb_substr($e->getMessage(), 0, 500)]);

            return false;
        } catch (\Throwable $e) {
            \Log::warning('Frontier sync failed', ['account' => $account->id, 'error' => get_class($e)]);
            $account->update(['status' => 'error', 'last_error' => 'Something went wrong while reading the meters.']);

            return false;
        }
    }

    /** A meter named like a room of the mapped PG ("301" in a PG that has room 301) is put in that room. */
    public function autoMatchRooms(FrontierAccount $account): int
    {
        $norm = fn ($s) => ltrim(strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $s)), '0');
        $matched = 0;

        foreach ($account->properties()->whereNotNull('property_id')->get() as $fp) {
            $rooms = Room::where('property_id', $fp->property_id)->where('owner_id', $account->owner_id)->get(['id', 'room_number'])
                ->mapWithKeys(fn ($r) => [$norm($r->room_number) => $r->id])->filter(fn ($id, $key) => $key !== '');
            $taken = FrontierMeter::whereIn('room_id', $rooms->values())->pluck('room_id')->flip();

            foreach ($fp->meters()->whereNull('room_id')->get() as $meter) {
                $roomId = $rooms[$norm($meter->display_name)] ?? null;
                if ($roomId && !$taken->has($roomId)) {
                    $meter->update(['room_id' => $roomId]);
                    $taken->put($roomId, true);
                    $matched++;
                }
            }
        }

        return $matched;
    }

    /** Maps (or, with null, unmaps) a Frontier property to one of the owner's own PGs. */
    public function mapProperty(int $ownerId, int $frontierPropertyId, ?int $propertyId): ?FrontierProperty
    {
        $fp = FrontierProperty::whereKey($frontierPropertyId)
            ->whereHas('account', fn ($q) => $q->where('owner_id', $ownerId))->first();
        if (!$fp) {
            return null;
        }
        if ($propertyId !== null && !DB::table('properties')->where('id', $propertyId)->where('owner_id', $ownerId)->whereNull('deleted_at')->exists()) {
            throw new \InvalidArgumentException('That PG is not yours.');
        }
        if ($fp->property_id !== $propertyId) {
            // the meters of this property were put in rooms of the old PG: those rooms no longer fit
            $fp->meters()->update(['room_id' => null]);
        }
        $fp->update(['property_id' => $propertyId]);
        $this->autoMatchRooms($fp->account);

        return $fp->refresh();
    }

    /** Puts a meter in one room of the PG its Frontier property is mapped to (null takes it out). */
    public function mapMeter(int $ownerId, int $meterId, ?int $roomId): ?FrontierMeter
    {
        $meter = FrontierMeter::whereKey($meterId)->whereHas('account', fn ($q) => $q->where('owner_id', $ownerId))->first();
        if (!$meter) {
            return null;
        }
        if ($roomId !== null) {
            $pgId = $meter->frontierProperty->property_id;
            $room = Room::where('id', $roomId)->where('owner_id', $ownerId)->where('property_id', $pgId ?: 0)->first();
            if (!$room) {
                throw new \InvalidArgumentException($pgId ? 'That room is not in the PG this meter belongs to.' : 'Choose the PG for this Frontier property first.');
            }
            FrontierMeter::where('room_id', $roomId)->where('id', '!=', $meter->id)->update(['room_id' => null]); // one meter per room
        }
        $meter->update(['room_id' => $roomId]);

        return $meter->refresh();
    }

    // ── recharge and power on/off (act on a real meter; switched on in config/frontier.php) ──

    public function actionsEnabled(): bool
    {
        return (bool) config('frontier.actions_enabled');
    }

    /**
     * Puts money on a meter. The owner has collected it from the tenant: Pizi never holds the money.
     *
     * @throws \InvalidArgumentException when it must not be tried (switched off, bad amount, not the owner's meter)
     */
    public function recharge(int $ownerId, ?int $userId, int $meterId, float $amount): FrontierAction
    {
        $min = (float) config('frontier.recharge_min', 50);
        $max = (float) config('frontier.recharge_max', 20000);
        if ($amount < $min || $amount > $max) {
            throw new \InvalidArgumentException('The amount must be between ₹' . number_format($min) . ' and ₹' . number_format($max) . '.');
        }

        return $this->act($ownerId, $userId, $meterId, 'recharge', $amount);
    }

    /** @param string $onOrOff 'on' or 'off' @throws \InvalidArgumentException */
    public function supply(int $ownerId, ?int $userId, int $meterId, string $onOrOff): FrontierAction
    {
        if (!in_array($onOrOff, ['on', 'off'], true)) {
            throw new \InvalidArgumentException('Choose on or off.');
        }

        return $this->act($ownerId, $userId, $meterId, 'supply_' . $onOrOff, null);
    }

    private function act(int $ownerId, ?int $userId, int $meterId, string $type, ?float $amount): FrontierAction
    {
        if (!$this->actionsEnabled()) {
            throw new \InvalidArgumentException('Recharge and power on/off are not switched on yet.');
        }
        $meter = FrontierMeter::whereKey($meterId)->whereHas('account', fn ($q) => $q->where('owner_id', $ownerId))
            ->with(['account', 'frontierProperty'])->first();
        if (!$meter) {
            throw new \InvalidArgumentException('This meter was not found.');
        }
        // a double tap must not send the same thing twice
        if (FrontierAction::where('frontier_meter_id', $meter->id)->where('created_at', '>=', now()->subSeconds(20))->exists()) {
            throw new \InvalidArgumentException('Please wait a few seconds: something was just sent to this meter.');
        }

        $requestId = 'PZ' . strtoupper(base_convert((string) now()->getTimestamp(), 10, 36)) . strtoupper(bin2hex(random_bytes(4)));
        $log = FrontierAction::create([
            'frontier_account_id' => $meter->frontier_account_id, 'frontier_meter_id' => $meter->id, 'user_id' => $userId,
            'type' => $type, 'amount' => $amount, 'request_id' => $requestId, 'status' => 'pending',
        ]);

        try {
            $client = $this->client($meter->account);
            $answer = $type === 'recharge'
                ? $client->recharge($meter->frontierProperty->frontier_id, $meter->frontier_id, $requestId, (float) $amount)
                : $client->supply(substr($type, 7), $meter->frontierProperty->frontier_id, $meter->frontier_id, $requestId);
            $log->update([
                'status' => $answer['ok'] ? 'success' : ($answer['pending'] ? 'initiated' : 'failed'),
                'reply_code' => $answer['code'], 'message' => $answer['message'],
            ]);
            if ($answer['ok'] || $answer['pending']) {
                $this->sync($meter->account); // the balance and the power state have changed
            }
        } catch (FrontierException $e) {
            $log->update(['status' => 'failed', 'message' => mb_substr($e->getMessage(), 0, 250)]);
        }

        return $log->refresh();
    }

    /** What the screens show: the owner's accounts, their properties and meters. */
    public function overview(int $ownerId): array
    {
        return FrontierAccount::where('owner_id', $ownerId)
            ->with(['properties.pg:id,name', 'properties.meters.room:id,room_number'])->get()
            ->map(fn (FrontierAccount $a) => [
                'id' => $a->id,
                'username' => $a->username,
                'status' => $a->status,
                'last_error' => $a->last_error,
                'last_synced_at' => $a->last_synced_at?->toIso8601String(),
                'recent_actions' => FrontierAction::where('frontier_account_id', $a->id)->with(['meter:id,display_name', 'user:id,name'])->latest()->limit(10)->get()->map(fn ($x) => [
                    'id' => $x->id, 'type' => $x->type, 'amount' => $x->amount, 'status' => $x->status, 'message' => $x->message,
                    'meter' => $x->meter?->display_name, 'by' => $x->user?->name, 'at' => $x->created_at->toIso8601String(),
                ])->all(),
                'properties' => $a->properties->map(fn (FrontierProperty $p) => [
                    'id' => $p->id,
                    'name' => $p->display_name,
                    'balance' => $p->balance,
                    'pg_id' => $p->property_id,
                    'pg_name' => $p->pg?->name,
                    'meters' => $p->meters->sortBy(fn ($m) => [strlen((string) $m->display_name), $m->display_name])->values()->map(fn (FrontierMeter $m) => [
                        'id' => $m->id,
                        'name' => $m->display_name,
                        'meter_no' => $m->meter_no,
                        'balance' => $m->balance,
                        'kwh_eb' => $m->kwh_eb,
                        'kwh_dg' => $m->kwh_dg,
                        'eb_tariff' => $m->eb_tariff,
                        'is_connected' => $m->is_connected,
                        'last_seen' => $m->meter_synced_at?->toIso8601String(),
                        'room_id' => $m->room_id,
                        'room_number' => $m->room?->room_number,
                    ])->all(),
                ])->all(),
            ])->all();
    }
}
