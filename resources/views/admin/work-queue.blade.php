@extends('layouts.dashboard')
@section('title', 'Work queue')

@push('head')
    @include('admin.partials.dashboard-styles')
    <style>
        .wq-hero-link { display: block; transition: background .15s ease, border-color .15s ease; }
        .wq-hero-link:hover { background: rgba(255, 255, 255, .14); }
        .wq-hero-link.on { border-color: #ff8a74; background: rgba(255, 107, 91, .16); }
        .wq-hero-link em { display: block; font-style: normal; font-size: 12px; color: rgba(254, 252, 246, .7); margin-top: 2px; }
        .wq-hero-link:focus-visible { outline: 3px solid #ffb4aa; outline-offset: 2px; }
        .wq-split5 { grid-template-columns: repeat(5, minmax(0, 1fr)); margin-top: 0; }
        .adb-split-tile.on { border-color: var(--sc); box-shadow: 0 0 0 1px var(--sc) inset; }
        .wq-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; padding: 14px; border-radius: 14px;
                  background: linear-gradient(120deg, #fff4f1 0%, #f5f7ff 100%); border: 1px solid var(--line); margin-bottom: 14px; }
        .wq-bar select { height: 38px; border: 1px solid var(--line); border-radius: 10px; padding: 0 10px; font-size: 13px; background: #fff; color: var(--ink); }
        .wq-bar .wq-label { font-size: 13px; font-weight: 700; color: var(--ink); }
        .wq-people { display: flex; flex-wrap: wrap; gap: 6px; }
        .wq-person { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 999px; background: #fff; border: 1px solid var(--line);
                     font-size: 12.5px; font-weight: 600; color: var(--ink); cursor: pointer; }
        .wq-person small { color: var(--muted); font-weight: 500; }
        .wq-person:has(input:checked) { border-color: var(--coral); background: #fff4f1; }
        .wq-bar .adb-btn { margin-left: auto; }
        .wq-photo { width: 64px; height: 48px; border-radius: 10px; object-fit: cover; background: var(--soft); display: flex; align-items: center; justify-content: center; color: #b6bfcf; }
        .wq-checks { display: flex; flex-wrap: wrap; gap: 4px; max-width: 260px; }
        .wq-actions { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
        .wq-act { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 11px; border-radius: 9px; font-size: 12.5px; font-weight: 700;
                  border: 1px solid var(--line); background: #fff; color: var(--ink) !important; cursor: pointer; white-space: nowrap; }
        .wq-act:hover { border-color: var(--ink); }
        .wq-act.go { background: var(--ink); border-color: var(--ink); color: #fefcf6 !important; }
        .wq-act.wa { color: #128c4a !important; }
        .wq-act:focus-visible { outline: 3px solid #ffb4aa; outline-offset: 1px; }
        .wq-old { color: #b42318; font-weight: 700; }
        .wq-note { font-size: 12.5px; color: var(--muted); margin: 0 0 12px; line-height: 1.5; }
        .wq-note strong { color: var(--ink); }
        .wq-empty { padding: 28px 10px; text-align: center; color: var(--muted); font-size: 13.5px; }
        .wq-empty i { display: block; font-size: 26px; color: #22a06b; margin-bottom: 8px; }
        .adb-table input[type=checkbox], .wq-bar input[type=checkbox] { width: 16px; height: 16px; accent-color: #ed4e3d; }
        @media (max-width: 900px) { .wq-split5 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .wq-bar .adb-btn { margin-left: 0; } }
    </style>
@endpush

@php
    $appUrl = rtrim(config('app.url'), '/');
    $since = fn ($d) => $d ? \Carbon\Carbon::parse($d)->diffForHumans(null, true) : '—';
    $inr = fn ($v) => \App\Services\AdminDashboardStats::inr((float) $v);
    $tabLink = fn ($t, $extra = []) => route('admin.work-queue', array_merge(['tab' => $t], $extra));
@endphp

@section('content')
<div class="adb">
    <section class="adb-hero" style="padding: 22px 26px">
        <div class="adb-eyebrow">Pizi India Pvt Ltd · Work queue</div>
        <h1>Today's work</h1>
        <p>Leads nobody has called yet, PGs waiting for verification, and owners worth a call. Clear these and more owners pay.</p>
        <div class="adb-hero-stats">
            <a href="{{ $tabLink('leads') }}" class="adb-hero-stat wq-hero-link {{ $tab === 'leads' ? 'on' : '' }}">
                <span>Leads not called yet</span><strong>{{ number_format($ages['total']) }}</strong>
                <em>{{ number_format($ages['over_3_days']) }} waiting over 3 days · {{ number_format($ages['nobody']) }} with nobody</em>
            </a>
            <a href="{{ $tabLink('properties') }}" class="adb-hero-stat wq-hero-link {{ $tab === 'properties' ? 'on' : '' }}">
                <span>PGs waiting for verification</span><strong>{{ number_format($propCounts['all']) }}</strong>
                <em>{{ number_format($propCounts['ready']) }} ready to verify now</em>
            </a>
            <a href="{{ $tabLink('owners') }}" class="adb-hero-stat wq-hero-link {{ $tab === 'owners' ? 'on' : '' }}">
                <span>Owners to call</span><strong>{{ number_format($ownerCounts['total']) }}</strong>
                <em>{{ number_format($ownerCounts['unpaid']) }} payment not finished · {{ number_format($ownerCounts['low_credits']) }} low on credits</em>
            </a>
        </div>
    </section>

    {{-- ============================== LEADS ============================== --}}
    @if($tab === 'leads')
        <div class="adb-split wq-split5" style="margin-top: 16px">
            @foreach([
                ['today', 'Under 1 day', $ages['today'], '#059669'],
                ['1_3', '1 to 3 days', $ages['1_3'], '#d97706'],
                ['3_7', '3 to 7 days', $ages['3_7'], '#f0583f'],
                ['7plus', 'Over 7 days', $ages['7plus'], '#b42318'],
            ] as [$key, $label, $count, $color])
                <a href="{{ $tabLink('leads', ['age' => $age === $key ? null : $key, 'who' => $who !== 'all' ? $who : null]) }}" class="adb-split-tile {{ $age === $key ? 'on' : '' }}" style="--sc: {{ $color }}">
                    <span>{{ $label }}</span><strong>{{ number_format($count) }}</strong><em>not called yet</em>
                </a>
            @endforeach
            <a href="{{ $tabLink('leads', ['who' => $who === 'nobody' ? null : 'nobody', 'age' => $age !== 'all' ? $age : null]) }}" class="adb-split-tile {{ $who === 'nobody' ? 'on' : '' }}" style="--sc: #7c3aed">
                <span>With nobody</span><strong>{{ number_format($ages['nobody']) }}</strong><em>no telecaller yet</em>
            </a>
        </div>

        <section class="adb-panel" style="margin-top: 16px">
            <div class="adb-panel-head">
                <h2>Telecallers today</h2>
                <a class="adb-link" href="{{ route('admin.telecallers.index') }}">Full telecaller report →</a>
            </div>
            @if(count($tcRows))
                <div class="adb-table-wrap">
                    <table class="adb-table">
                        <thead><tr><th>Telecaller</th><th class="r">Not called yet</th><th>Oldest waiting</th><th class="r">Calls today</th><th class="r">Leads updated today</th><th class="r">Follow-ups late</th><th class="r">Won this month</th></tr></thead>
                        <tbody>
                        @foreach($tcRows as $row)
                            <tr>
                                <td><span class="adb-strong">{{ $row['user']->name }}</span><div class="adb-muted">{{ $row['handles'] }}</div></td>
                                <td class="r"><a class="adb-strong" href="{{ $tabLink('leads', ['who' => $row['user']->id]) }}">{{ number_format($row['waiting']) }}</a></td>
                                <td class="{{ $row['oldest'] && $row['oldest']->lt(now()->subDays(3)) ? 'wq-old' : 'adb-muted' }}" style="white-space: nowrap">{{ $row['oldest'] ? $row['oldest']->diffForHumans(null, true) : '—' }}</td>
                                <td class="r" style="white-space: nowrap">
                                    <span class="adb-strong">{{ $row['calls_today'] }}</span> <span class="adb-muted">of {{ $row['target'] }}</span>
                                    <div class="adb-bar" style="height: 5px; margin-top: 4px"><i style="width: {{ $row['target'] > 0 ? min(100, round($row['calls_today'] / $row['target'] * 100)) : 0 }}%"></i></div>
                                </td>
                                <td class="r">{{ $row['updated_today'] }}</td>
                                <td class="r">@if($row['follow_ups'] > 0)<span class="adb-tag hot">{{ $row['follow_ups'] }}</span>@else<span class="adb-muted">0</span>@endif</td>
                                <td class="r adb-strong">{{ $row['won_month'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="adb-panel-note" style="margin: 12px 0 0">
                    @if(count($tcRows) === 1)
                        Only {{ $tcRows[0]['user']->name }} is an active telecaller, so every lead waits for one person. Add another telecaller in
                        <a class="adb-link" href="{{ route('admin.users.index') }}">Users</a> to share the load.
                    @endif
                    {{ number_format($followUpsOverdue) }} follow-up {{ \Illuminate\Support\Str::plural('call', $followUpsOverdue) }} are past their time across all leads.
                    "Won" counts leads a telecaller marked Closed (won).
                </p>
            @else
                <div class="wq-empty"><i class="fa-solid fa-user-plus" style="color: var(--coral)"></i>No active telecallers. Add one in <a class="adb-link" href="{{ route('admin.users.index') }}">Users</a> so leads get called.</div>
            @endif
        </section>

        <section class="adb-panel" style="margin-top: 16px">
            <div class="adb-panel-head">
                <h2>Leads nobody has called</h2>
                <span class="adb-panel-note">{{ number_format($leads->total()) }} in this list · {{ \App\Services\AdminWorkQueue::AGES[$age] }}</span>
            </div>

            <form method="GET" action="{{ route('admin.work-queue') }}" class="adb-filters" style="margin-bottom: 14px">
                <input type="hidden" name="tab" value="leads">
                @if($age !== 'all')<input type="hidden" name="age" value="{{ $age }}">@endif
                <select name="who" aria-label="Whose leads">
                    <option value="all" @selected($who === 'all')>Everyone's leads</option>
                    <option value="nobody" @selected($who === 'nobody')>With nobody</option>
                    @foreach($telecallers as $tc)
                        <option value="{{ $tc->id }}" @selected($who === (string) $tc->id)>With {{ $tc->name }}</option>
                    @endforeach
                </select>
                <select name="sort" aria-label="Order">
                    <option value="oldest" @selected($sort === 'oldest')>Oldest first</option>
                    <option value="newest" @selected($sort === 'newest')>Newest first</option>
                </select>
                <button class="adb-btn" type="submit"><i class="fa-solid fa-filter"></i> Show</button>
                @if($age !== 'all' || $who !== 'all')<a class="adb-link" href="{{ $tabLink('leads') }}">Clear filters</a>@endif
            </form>

            @if($leads->total() > 0)
                <form method="POST" action="{{ route('admin.work-queue.share-leads') }}" id="wq-share">
                    @csrf
                    <input type="hidden" name="age" value="{{ $age }}">
                    <input type="hidden" name="who" value="{{ $who }}">
                    @if($telecallers->count())
                        <div class="wq-bar">
                            <span class="wq-label">Share</span>
                            <select name="scope" id="wq-scope" aria-label="Which leads">
                                <option value="filtered">all {{ number_format($leads->total()) }} leads in this list</option>
                                <option value="selected">only the ticked leads (0)</option>
                            </select>
                            <span class="wq-label">among</span>
                            <div class="wq-people">
                                @foreach($telecallers as $tc)
                                    <label class="wq-person"><input type="checkbox" name="telecaller_ids[]" value="{{ $tc->id }}" checked> {{ $tc->name }}
                                        <small>{{ match($tc->lead_specialization) { 'tenant' => 'tenant leads', 'owner' => 'owner leads', default => 'all leads' } }}</small></label>
                                @endforeach
                            </div>
                            <label class="adb-check"><input type="checkbox" name="move" value="1"> Also move leads a telecaller has not called yet</label>
                            <button type="submit" class="adb-btn alt"><i class="fa-solid fa-shuffle"></i> Share leads</button>
                        </div>
                        <p class="wq-note">Each telecaller gets an equal share, oldest leads first, and only the kind of lead they handle. Leads an owner has claimed stay where they are.
                            Without the tick, only leads with <strong>nobody</strong> are shared.</p>
                    @endif

                    <div class="adb-table-wrap">
                        <table class="adb-table">
                            <thead><tr>
                                <th style="width: 28px"><input type="checkbox" data-all="lead_ids[]" aria-label="Tick all leads on this page"></th>
                                <th>Lead</th><th>Looking for</th><th>Came from</th><th>With</th><th class="r">Waiting</th>
                            </tr></thead>
                            <tbody>
                            @foreach($leads as $lead)
                                @php $old = $lead->created_at->lt(now()->subDays(3)); @endphp
                                <tr>
                                    <td><input type="checkbox" name="lead_ids[]" value="{{ $lead->id }}" aria-label="Tick {{ $lead->name }}"></td>
                                    <td style="min-width: 150px">
                                        <span class="adb-strong">{{ $lead->name ?: 'No name' }}</span>
                                        <div class="adb-muted">@if($lead->phone)<a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a>@else no phone @endif</div>
                                    </td>
                                    <td>
                                        <span class="adb-tag {{ $lead->inquiry_type === 'owner' ? 'warn' : '' }}">{{ $lead->inquiry_type === 'owner' ? 'Owner' : 'Tenant' }}</span>
                                        <div class="adb-muted" style="margin-top: 3px">{{ $lead->property->name ?? collect([$lead->preferred_locality, $lead->preferred_city])->filter()->implode(', ') ?: '—' }}</div>
                                    </td>
                                    <td class="adb-muted">{{ $lead->source ? ucwords(str_replace(['_', '-'], ' ', $lead->source)) : '—' }}</td>
                                    <td>@if($lead->telecaller)<span class="adb-strong">{{ $lead->telecaller->name }}</span>@else<span class="adb-tag hot">nobody</span>@endif</td>
                                    <td class="r {{ $old ? 'wq-old' : 'adb-muted' }}" style="white-space: nowrap" title="{{ $lead->created_at->format('j M Y, g:i a') }}">{{ $lead->created_at->diffForHumans(null, true) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
                <div class="adb-pages">{{ $leads->links() }}</div>
            @else
                <div class="wq-empty"><i class="fa-solid fa-circle-check"></i>Every lead in this list has been called. Nice work.</div>
            @endif
        </section>
    @endif

    {{-- =========================== PROPERTIES =========================== --}}
    @if($tab === 'properties')
        <section class="adb-panel" style="margin-top: 16px">
            <div class="adb-tabs">
                @foreach(\App\Services\AdminWorkQueue::PROPERTY_FILTERS as $key => $label)
                    <a class="adb-tab {{ $filter === $key ? 'on' : '' }}" href="{{ $tabLink('properties', ['filter' => $key]) }}">{{ $label }} <b>{{ number_format($propCounts[$key]) }}</b></a>
                @endforeach
            </div>
            <p class="wq-note">A verified PG gets the <strong>Verified</strong> badge and shows higher in search and in the Pizi chat. A PG is <strong>ready</strong> when it has
                {{ \App\Services\AdminWorkQueue::MIN_PHOTOS }}+ photos, rent, an address and a map pin. For the rest, ask the owner on WhatsApp what is missing.
                @if($propCounts['oldest']) The oldest one has waited {{ $propCounts['oldest']->diffForHumans(null, true) }}. @endif</p>

            @if($properties->total() > 0)
                <form method="POST" action="{{ route('admin.work-queue.verify-many') }}" id="wq-verify">
                    @csrf
                    <div class="wq-bar">
                        <span class="wq-label"><span data-count="property_ids[]">0</span> ticked</span>
                        <span class="adb-muted">Each owner gets a message on the app and on WhatsApp.</span>
                        <button type="submit" class="adb-btn alt" data-confirm="Verify the ticked PGs? Each owner will get a message."><i class="fa-solid fa-circle-check"></i> Verify ticked PGs</button>
                    </div>
                    <div class="adb-table-wrap">
                        <table class="adb-table">
                            <thead><tr>
                                <th style="width: 28px"><input type="checkbox" data-all="property_ids[]" aria-label="Tick all PGs on this page"></th>
                                <th>PG</th><th>Owner</th><th>Waiting</th><th>Details</th><th class="r">Do</th>
                            </tr></thead>
                            <tbody>
                            @foreach($properties as $p)
                                @php
                                    $checks = \App\Services\AdminWorkQueue::propertyChecks($p);
                                    $missing = collect($checks)->reject(fn ($c) => $c['ok'])->pluck('ask')->values();
                                    $ownerName = $p->owner->name ?? null;
                                    $ask = $p->owner ? \App\Services\AdminWorkQueue::waLink($p->owner->phone,
                                        'Hi ' . $ownerName . ', this is the Pizi team. To verify your PG "' . $p->name . '" on Pizi, please add '
                                        . ($missing->count() ? $missing->implode(', ') : 'anything that is still missing')
                                        . ' in the Pizi app. Verified PGs get a badge and show higher in search. Reply here if you need help.') : null;
                                @endphp
                                <tr>
                                    <td><input type="checkbox" name="property_ids[]" value="{{ $p->id }}" aria-label="Tick {{ $p->name }}"></td>
                                    <td style="min-width: 220px">
                                        <div style="display: flex; gap: 10px; align-items: center">
                                            @if($p->cover_image)
                                                <img class="wq-photo" src="{{ $p->cover_url }}" alt="" loading="lazy">
                                            @else
                                                <span class="wq-photo"><i class="fa-solid fa-image"></i></span>
                                            @endif
                                            <div>
                                                <span class="adb-strong">{{ $p->name }}</span>
                                                <div class="adb-muted">{{ collect([$p->locality->name ?? null, $p->city->name ?? null])->filter()->implode(', ') ?: 'No area' }}</div>
                                                @if(!$p->is_active)<span class="adb-tag">hidden from site</span>@endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($p->owner)
                                            <a class="adb-strong" href="{{ route('admin.users.show', $p->owner->id) }}">{{ $ownerName }}</a>
                                            <div class="adb-muted">{{ $p->owner->phone ?: $p->owner->email }}</div>
                                        @else
                                            <span class="adb-tag warn">no owner</span>
                                        @endif
                                    </td>
                                    <td class="{{ $p->created_at->lt(now()->subDays(7)) ? 'wq-old' : 'adb-muted' }}" style="white-space: nowrap" title="Added {{ $p->created_at->format('j M Y') }}">{{ $p->created_at->diffForHumans(null, true) }}</td>
                                    <td>
                                        <div class="wq-checks">
                                            @foreach($checks as $c)
                                                <span class="adb-tag {{ $c['ok'] ? 'ok' : (!empty($c['soft']) ? 'warn' : 'hot') }}">{{ $c['ok'] ? '✓' : '✗' }} {{ $c['label'] }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        <div class="wq-actions">
                                            <button type="submit" class="wq-act go" formaction="{{ route('admin.work-queue.verify', $p->id) }}"><i class="fa-solid fa-check"></i> Verify</button>
                                            @if($p->is_active)<a class="wq-act" href="{{ url('/pg/' . $p->slug) }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Open</a>@endif
                                            @if($ask)<a class="wq-act wa" href="{{ $ask }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Ask owner</a>@endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
                <div class="adb-pages">{{ $properties->links() }}</div>
            @else
                <div class="wq-empty"><i class="fa-solid fa-circle-check"></i>No PGs in this list. Everything here is verified.</div>
            @endif
        </section>
    @endif

    {{-- ============================== OWNERS ============================== --}}
    @if($tab === 'owners')
        @php
            $listNotes = [
                'no_pg' => 'Owners who signed up in the last ' . \App\Services\AdminWorkQueue::NO_PG_DAYS . ' days but never added a PG. A call to help them list it is the first step to a sale.',
                'low_credits' => 'Owners who have bought or used credits and now have fewer than ' . $lowLine . ' left, about two leads. They are the most likely to buy again.',
                'unpaid' => 'Owners who opened the payment page in the last ' . \App\Services\AdminWorkQueue::UNPAID_DAYS . ' days but did not finish paying. Often it is a card or UPI problem.',
                'quiet' => 'Owners who paid before but have not opened Pizi for ' . \App\Services\AdminWorkQueue::QUIET_DAYS . ' days. Check that they are getting value.',
            ];
        @endphp
        <section class="adb-panel" style="margin-top: 16px">
            <div class="adb-tabs">
                @foreach(\App\Services\AdminWorkQueue::OWNER_LISTS as $key => $label)
                    <a class="adb-tab {{ $list === $key ? 'on' : '' }}" href="{{ $tabLink('owners', ['list' => $key]) }}">{{ $label }} <b>{{ number_format($ownerCounts[$key]) }}</b></a>
                @endforeach
            </div>
            <p class="wq-note">{{ $listNotes[$list] }}</p>

            @if($owners->total() > 0)
                <form method="POST" action="{{ route('admin.work-queue.owners-to-telecaller') }}" id="wq-owners">
                    @csrf
                    <input type="hidden" name="list" value="{{ $list }}">
                    @if($telecallers->count())
                        <div class="wq-bar">
                            <span class="wq-label">Add <span data-count="owner_ids[]">0</span> ticked owners to</span>
                            <select name="telecaller_id" aria-label="Telecaller">
                                @foreach($telecallers as $tc)<option value="{{ $tc->id }}">{{ $tc->name }}'s call list</option>@endforeach
                            </select>
                            <span class="adb-muted">They show up in the telecaller's Owner prospects with the reason.</span>
                            <button type="submit" class="adb-btn alt"><i class="fa-solid fa-phone"></i> Add to call list</button>
                        </div>
                    @endif
                    <div class="adb-table-wrap">
                        <table class="adb-table">
                            <thead><tr>
                                <th style="width: 28px"><input type="checkbox" data-all="owner_ids[]" aria-label="Tick all owners on this page"></th>
                                <th>Owner</th><th class="r">PGs</th><th class="r">Credits</th>
                                <th>{{ ['no_pg' => 'Joined', 'low_credits' => 'Spent so far', 'unpaid' => 'Payment not finished', 'quiet' => 'Spent · last login'][$list] }}</th>
                                <th>Call list</th><th class="r">Do</th>
                            </tr></thead>
                            <tbody>
                            @foreach($owners as $ow)
                                @php
                                    $order = $extras['orders'][$ow->id] ?? null;
                                    $prospect = $extras['prospects'][$ow->id] ?? null;
                                    $first = \Illuminate\Support\Str::of($ow->name)->before(' ');
                                    $msg = [
                                        'no_pg' => "Hi {$first}, this is the Pizi team. You signed up on Pizi but have not added your PG yet. Add it free in a few minutes at {$appUrl}/owner/properties/create and start getting tenant leads. Reply here if you want help.",
                                        'low_credits' => "Hi {$first}, this is the Pizi team. Your Pizi credits are almost finished (" . (int) $ow->balance . " left). Top up at {$appUrl}/owner/packages so you do not miss new tenant leads.",
                                        'unpaid' => "Hi {$first}, this is the Pizi team. We saw that your payment" . ($order && $order->package ? ' for ' . $order->package->name : '') . " did not finish. If something went wrong, reply here and we will help you complete it.",
                                        'quiet' => "Hi {$first}, this is the Pizi team. It has been a while since you opened Pizi. New tenant leads are coming in, open the Pizi app to see them. Reply here if you need any help.",
                                    ][$list];
                                    $wa = \App\Services\AdminWorkQueue::waLink($ow->phone, $msg);
                                    $leadsLeft = $perLead > 0 ? (int) floor($ow->balance / $perLead) : 0;
                                @endphp
                                <tr>
                                    <td><input type="checkbox" name="owner_ids[]" value="{{ $ow->id }}" aria-label="Tick {{ $ow->name }}"></td>
                                    <td style="min-width: 160px">
                                        <a class="adb-strong" href="{{ route('admin.users.show', $ow->id) }}">{{ $ow->name }}</a>
                                        <div class="adb-muted">{{ $ow->phone ?: $ow->email }}</div>
                                    </td>
                                    <td class="r">{{ $ow->pg_count ?: '—' }}</td>
                                    <td class="r" style="white-space: nowrap">
                                        <span class="adb-strong">{{ number_format((int) $ow->balance) }}</span>
                                        <div class="adb-muted">{{ $leadsLeft }} {{ \Illuminate\Support\Str::plural('lead', $leadsLeft) }}</div>
                                    </td>
                                    <td class="adb-muted" style="white-space: nowrap">
                                        @switch($list)
                                            @case('no_pg') {{ $since($ow->created_at) }} ago @break
                                            @case('low_credits') <span class="adb-strong">{{ $inr($ow->paid_total) }}</span>@if($ow->last_paid_at) · paid {{ $since($ow->last_paid_at) }} ago @endif @break
                                            @case('unpaid')
                                                @if($order)<span class="adb-strong">{{ $order->package->name ?? 'Custom' }} · {{ $inr($order->amount_inr) }}</span><div>{{ $since($order->created_at) }} ago</div>@else — @endif
                                                @break
                                            @default <span class="adb-strong">{{ $inr($ow->paid_total) }}</span> · {{ $ow->last_login_at ? $since($ow->last_login_at) . ' ago' : 'never logged in' }}
                                        @endswitch
                                    </td>
                                    <td>
                                        @if($prospect)
                                            <span class="adb-tag {{ $prospect->call_status ? 'ok' : 'warn' }}">{{ $prospect->call_status ? 'called' : 'waiting' }}</span>
                                            <div class="adb-muted">{{ $prospect->telecaller->name ?? 'telecaller' }}</div>
                                        @else
                                            <span class="adb-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="wq-actions">
                                            @if($ow->phone)<a class="wq-act" href="tel:{{ $ow->phone }}"><i class="fa-solid fa-phone"></i> Call</a>@endif
                                            @if($wa)<a class="wq-act wa" href="{{ $wa }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>@endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
                <div class="adb-pages">{{ $owners->links() }}</div>
            @else
                <div class="wq-empty"><i class="fa-solid fa-circle-check"></i>Nobody in this list right now.</div>
            @endif
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    // tick-all boxes, ticked counters, and "share only the ticked leads"
    function boxes(name) { return Array.prototype.slice.call(document.querySelectorAll('input[type=checkbox][name="' + name + '"]')); }
    function refresh(name) {
        var n = boxes(name).filter(function (b) { return b.checked; }).length;
        document.querySelectorAll('[data-count="' + name + '"]').forEach(function (el) { el.textContent = n; });
        if (name === 'lead_ids[]') {
            var scope = document.getElementById('wq-scope');
            if (scope) {
                scope.options[1].textContent = 'only the ticked leads (' + n + ')';
                scope.value = n > 0 ? 'selected' : 'filtered';
            }
        }
    }
    document.querySelectorAll('input[data-all]').forEach(function (all) {
        var name = all.getAttribute('data-all');
        all.addEventListener('change', function () { boxes(name).forEach(function (b) { b.checked = all.checked; }); refresh(name); });
        boxes(name).forEach(function (b) { b.addEventListener('change', function () { refresh(name); }); });
        refresh(name);
    });
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) { if (!window.confirm(btn.getAttribute('data-confirm'))) { e.preventDefault(); } });
    });
})();
</script>
@endpush
