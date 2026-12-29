<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerProspect;
use App\Models\Property;
use App\Models\User;
use App\Services\AdminWorkQueue as WQ;
use App\Support\PropertyVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkQueueController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->get('tab'), ['leads', 'properties', 'owners'], true) ? $request->get('tab') : 'leads';

        $ages = WQ::leadAges();
        $propCounts = WQ::propertyCounts();
        $ownerCounts = WQ::ownerCounts();
        $telecallers = WQ::activeTelecallers();

        $data = compact('tab', 'ages', 'propCounts', 'ownerCounts', 'telecallers');

        if ($tab === 'leads') {
            $age = array_key_exists($request->get('age'), WQ::AGES) ? $request->get('age') : 'all';
            $who = (string) $request->get('who', 'all');
            if ($who !== 'nobody' && !($who !== '' && ctype_digit($who))) {
                $who = 'all';
            }
            $sort = $request->get('sort') === 'newest' ? 'newest' : 'oldest';

            $q = WQ::filterLeads(WQ::untouched(), $age, $who)
                ->with(['property:id,name', 'telecaller:id,name']);
            $q->orderBy('leads.created_at', $sort === 'newest' ? 'desc' : 'asc')->orderBy('leads.id');

            $data += [
                'age' => $age, 'who' => $who, 'sort' => $sort,
                'leads' => $q->paginate(30)->withQueryString(),
                'tcRows' => WQ::telecallerRows($telecallers),
                'followUpsOverdue' => WQ::overdueFollowUps(),
            ];
        } elseif ($tab === 'properties') {
            $filter = array_key_exists($request->get('filter'), WQ::PROPERTY_FILTERS) ? $request->get('filter') : 'all';
            $data += [
                'filter' => $filter,
                'properties' => WQ::waitingProperties($filter)->paginate(25)->withQueryString(),
            ];
        } else {
            $list = array_key_exists($request->get('list'), WQ::OWNER_LISTS) ? $request->get('list') : 'no_pg';
            $owners = WQ::ownerList($list)->paginate(25)->withQueryString();
            $data += [
                'list' => $list,
                'owners' => $owners,
                'extras' => WQ::ownerExtras($owners->getCollection()->pluck('id')->all()),
                'perLead' => WQ::creditsPerLead(),
                'lowLine' => WQ::lowCreditLine(),
            ];
        }

        return view('admin.work-queue', $data);
    }

    /**
     * Shares not-called leads among the chosen telecallers, a few each, so
     * nobody gets all of them. Leads an owner has claimed are skipped, and a
     * telecaller only gets the kind of lead (tenant / owner) they handle.
     */
    public function shareLeads(Request $request)
    {
        $data = $request->validate([
            'telecaller_ids' => 'required|array|min:1',
            'telecaller_ids.*' => 'integer',
            'scope' => 'required|in:selected,filtered',
            'lead_ids' => 'required_if:scope,selected|array',
            'lead_ids.*' => 'integer',
            'move' => 'nullable|boolean',
            'age' => 'nullable|string',
            'who' => 'nullable|string',
        ], [
            'telecaller_ids.required' => 'Pick at least one telecaller to share the leads with.',
            'lead_ids.required_if' => 'Tick the leads you want to share, or choose "all leads in this list".',
        ]);

        $telecallers = User::where('role', 'telecaller')->where('is_active', 1)
            ->whereIn('id', $data['telecaller_ids'])->orderBy('name')->get();
        if ($telecallers->isEmpty()) {
            return back()->with('error', 'Those telecallers are not active any more. Pick again.');
        }

        $q = WQ::untouched()->with('lockedBy:id,role');
        if ($data['scope'] === 'selected') {
            $q->whereIn('leads.id', $data['lead_ids']);
        } else {
            $age = array_key_exists($data['age'] ?? '', WQ::AGES) ? $data['age'] : 'all';
            $who = (string) ($data['who'] ?? 'all');
            WQ::filterLeads($q, $age, ($who === 'nobody' || ctype_digit($who)) ? $who : 'all');
        }
        $move = (bool) ($data['move'] ?? false);
        if (!$move) {
            $q->whereNull('leads.assigned_telecaller_id');
        }
        $leads = $q->orderBy('leads.created_at')->orderBy('leads.id')->limit(2000)->get();

        $load = $telecallers->mapWithKeys(fn ($t) => [(int) $t->id => 0])->all();
        $skipClaimed = $skipNoMatch = $skipSame = 0;

        DB::transaction(function () use ($leads, $telecallers, &$load, &$skipClaimed, &$skipNoMatch, &$skipSame) {
            foreach ($leads as $lead) {
                if ($lead->is_locked && $lead->locked_by_user_id && optional($lead->lockedBy)->role === 'owner') {
                    $skipClaimed++;
                    continue;
                }
                $type = $lead->inquiry_type ?: 'tenant';
                $fits = $telecallers->filter(fn ($t) => in_array($t->lead_specialization ?: 'both', ['both', $type], true));
                if ($fits->isEmpty()) {
                    $skipNoMatch++;
                    continue;
                }
                // moving a lead: never hand it back to the one who already has it
                $fits = $fits->filter(fn ($t) => (int) $t->id !== (int) $lead->assigned_telecaller_id);
                if ($fits->isEmpty()) {
                    $skipSame++;
                    continue;
                }
                // the one with the fewest leads from this share gets the next
                $pick = $fits->sortBy(fn ($t) => [$load[(int) $t->id], $t->name])->first();
                $lead->update(['assigned_telecaller_id' => $pick->id]);
                $load[(int) $pick->id]++;
            }
        });

        WQ::forgetSummary();

        $shared = array_sum($load);
        if ($shared === 0) {
            $why = $leads->isEmpty() ? 'No leads matched (they may have been called or shared already).' : 'None of them could go to the telecallers you picked.';
            $hint = $move ? '' : ' Leads that already have a telecaller move only when you tick "Also move leads a telecaller has not called yet".';
            return back()->with('error', 'No leads were shared. ' . $why . $this->skipText($skipClaimed, $skipNoMatch, $skipSame) . $hint);
        }

        $split = $telecallers->filter(fn ($t) => $load[(int) $t->id] > 0)->map(fn ($t) => $t->name . ' ' . $load[(int) $t->id])->implode(', ');

        return back()->with('success', "Shared {$shared} " . \Illuminate\Support\Str::plural('lead', $shared) . ": {$split}." . $this->skipText($skipClaimed, $skipNoMatch, $skipSame));
    }

    private function skipText(int $claimed, int $noMatch, int $same = 0): string
    {
        $parts = [];
        if ($same) {
            $parts[] = "{$same} already with that telecaller";
        }
        if ($claimed) {
            $parts[] = "{$claimed} claimed by an owner";
        }
        if ($noMatch) {
            $parts[] = "{$noMatch} with no telecaller for that kind of lead";
        }

        return $parts ? ' Skipped: ' . implode(', ', $parts) . '.' : '';
    }

    public function verifyProperty(Property $property)
    {
        $name = $property->name;
        if (!PropertyVerification::approve($property)) {
            return back()->with('success', "{$name} was already verified.");
        }
        WQ::forgetSummary();

        return back()->with('success', "{$name} is verified. The owner gets a message on the app and on WhatsApp.");
    }

    public function verifyProperties(Request $request)
    {
        $ids = $request->validate([
            'property_ids' => 'required|array|min:1|max:100',
            'property_ids.*' => 'integer',
        ], ['property_ids.required' => 'Tick the PGs you want to verify.'])['property_ids'];

        $done = 0;
        Property::whereIn('id', $ids)->where('is_verified', 0)->with('owner')->get()
            ->each(function (Property $p) use (&$done) {
                if (PropertyVerification::approve($p)) {
                    $done++;
                }
            });
        WQ::forgetSummary();

        return back()->with('success', "Verified {$done} " . ($done === 1 ? 'PG' : 'PGs') . '. Each owner gets a message on the app and on WhatsApp.');
    }

    /** Puts the ticked owners on a telecaller's owner call list (Owner prospects). */
    public function ownersToTelecaller(Request $request)
    {
        $data = $request->validate([
            'owner_ids' => 'required|array|min:1|max:200',
            'owner_ids.*' => 'integer',
            'telecaller_id' => 'required|integer',
            'list' => 'nullable|string',
        ], [
            'owner_ids.required' => 'Tick the owners you want called.',
            'telecaller_id.required' => 'Pick the telecaller who should call them.',
        ]);

        $tc = User::where('role', 'telecaller')->where('is_active', 1)->find($data['telecaller_id']);
        if (!$tc) {
            return back()->with('error', 'That telecaller is not active. Pick another one.');
        }

        $reason = [
            'no_pg' => 'Joined Pizi but has not added a PG yet',
            'low_credits' => 'Credits are almost finished',
            'unpaid' => 'Started buying a package but the payment did not finish',
            'quiet' => 'Paid before but has not opened Pizi for ' . WQ::QUIET_DAYS . ' days',
        ][$data['list'] ?? ''] ?? 'Follow-up from the admin work queue';

        $owners = User::where('role', 'owner')->whereIn('id', $data['owner_ids'])->get();
        $added = $already = $noPhone = 0;

        foreach ($owners as $o) {
            if (!trim((string) $o->phone)) {
                $noPhone++;
                continue;
            }
            $open = OwnerProspect::where('linked_owner_user_id', $o->id)->whereNull('call_status')->exists();
            if ($open) {
                $already++;
                continue;
            }
            $firstPg = Property::where('owner_id', $o->id)->min('created_at');
            $firstPaid = DB::table('payments')->where('user_id', $o->id)->where('status', 'paid')->min('created_at');

            OwnerProspect::create([
                'telecaller_id' => $tc->id,
                'name' => $o->name,
                'phone' => $o->phone,
                'source' => 'other',
                'notes' => $reason . ' (added from the admin work queue on ' . now()->format('j M Y') . ').',
                'registered_at' => $o->created_at,
                'property_listed_at' => $firstPg,
                'paid_plan_at' => $firstPaid,
                'linked_owner_user_id' => $o->id,
            ]);
            $added++;
        }

        $msg = "Added {$added} " . \Illuminate\Support\Str::plural('owner', $added) . " to {$tc->name}'s call list.";
        if ($already) {
            $msg .= " {$already} already waiting for a call.";
        }
        if ($noPhone) {
            $msg .= " {$noPhone} without a phone number.";
        }

        return back()->with($added ? 'success' : 'error', $msg);
    }
}
