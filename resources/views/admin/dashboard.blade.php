@extends('layouts.dashboard')
@section('title', 'Admin Dashboard')

@php
    use App\Services\AdminDashboardStats as St;
    $inr = fn ($v) => St::inr($v);
    $o = $s['owners']; $p = $s['properties']; $m = $s['money']; $c = $s['credits'];
    $l = $s['leads']; $t = $s['tenants']; $r = $s['rent']; $tm = $s['team'];
    $hour = (int) now()->format('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

    // [key, label, icon, big value, sub line, change vs last month (%), "this month" note, link]
    $cards = [
        ['owners', 'PG owners', 'user-tie', number_format($o['total']),
            number_format($o['with_pg']) . ' with a PG · ' . number_format($o['without_pg']) . ' without',
            St::change($o['this_month'], $o['last_month']), '+' . $o['this_month'] . ' this month', route('admin.owner-report')],
        ['props', 'Properties', 'house', number_format($p['total']),
            number_format($p['live']) . ' live · ' . number_format($p['pending']) . ' waiting verification',
            St::change($p['this_month'], $p['last_month']), '+' . $p['this_month'] . ' this month', route('admin.properties.index')],
        ['money', 'Package sales', 'indian-rupee-sign', $inr($m['package_total']),
            number_format($m['purchases']) . ' purchases by ' . number_format($m['paying_owners']) . ' owners',
            St::change($m['package_month'], $m['package_last_month']), $inr($m['package_month']) . ' this month', route('admin.owner-report', ['segment' => 'paid', 'sort' => 'spent'])],
        ['leads', 'Leads', 'bullseye', number_format($l['total']),
            number_format($l['new']) . ' new · ' . number_format($l['today']) . ' today',
            St::change($l['this_month'], $l['last_month']), '+' . number_format($l['this_month']) . ' this month', route('admin.leads.index')],
        ['credits', 'Credits with owners', 'coins', number_format($c['balance']),
            number_format($c['spent']) . ' used on ' . number_format($c['unlocks']) . ' leads opened',
            null, number_format($c['unlocks_month']) . ' leads opened this month', route('admin.wallets.index')],
        ['tenants', 'Tenants on Pizi', 'users', number_format($t['active']),
            number_format($t['notice']) . ' on notice · ' . number_format($t['kyc_pending']) . ' KYC pending',
            null, 'Used by ' . number_format($t['owners_using']) . ' ' . \Illuminate\Support\Str::plural('owner', $t['owners_using']), route('admin.tenants.index')],
        ['rent', 'Rent in ' . $r['month_label'], 'receipt', $inr($r['collected']),
            'of ' . $inr($r['billed']) . ' billed · ' . $inr($r['due']) . ' still due',
            null, number_format($r['overdue']) . ' bills overdue', route('admin.rent.index', ['month' => now()->format('Y-m')])],
        ['team', 'Pizi team', 'people-group', number_format($tm['telecallers'] + $tm['field']),
            $tm['telecallers'] . ' ' . \Illuminate\Support\Str::plural('telecaller', $tm['telecallers']) . ' · ' . $tm['field'] . ' field ' . \Illuminate\Support\Str::plural('executive', $tm['field']),
            null, $tm['pg_managers'] . ' PG ' . \Illuminate\Support\Str::plural('manager', $tm['pg_managers']) . ' · ' . $tm['seo'] . ' SEO', route('admin.telecallers.index')],
    ];

    $maxMoney = max(1, max(array_column($s['months'], 'money')));
    $maxGrowth = max(1, max(array_merge(array_column($s['months'], 'owners'), array_column($s['months'], 'properties'))));
    $maxStatus = max(1, max($l['by_status'] ?: [0]));
    $maxSource = max(1, max($l['by_source'] ?: [0]));
    $sixMonthMoney = array_sum(array_column($s['months'], 'money'));
    // packages: the ones sold or on sale are listed; switched-off ones never bought are only counted
    $shownPackages = array_values(array_filter($s['packages'], fn ($pk) => $pk['buys'] > 0 || $pk['active']));
    $hiddenPackages = count($s['packages']) - count($shownPackages);
    $paidOwners = $m['paying_owners'];
@endphp

@push('head')
    @include('admin.partials.dashboard-styles')
@endpush

@section('content')
<div class="adb">

    {{-- welcome --}}
    <section class="adb-hero">
        <div class="adb-eyebrow">Pizi India Pvt Ltd · Admin</div>
        <h1>{{ $greet }}, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</h1>
        <p>{{ now()->format('l, j F Y') }} · live numbers from Pizi, test accounts left out</p>
        <div class="adb-hero-stats">
            <div class="adb-hero-stat"><span>Money in this month</span><strong>{{ $inr($m['all_month']) }}</strong></div>
            <div class="adb-hero-stat"><span>Leads this month</span><strong>{{ number_format($l['this_month']) }}</strong></div>
            <div class="adb-hero-stat"><span>Owners joined this month</span><strong>{{ number_format($o['this_month']) }}</strong></div>
        </div>
    </section>

    {{-- what needs doing today --}}
    @if($wq)
        <section class="adb-panel" style="margin-top: 16px">
            <div class="adb-panel-head">
                <h2>Needs attention</h2>
                <a class="adb-link" href="{{ route('admin.work-queue') }}">Open work queue →</a>
            </div>
            <div class="adb-split" style="margin-top: 0">
                @foreach([
                    [route('admin.work-queue', ['tab' => 'leads']), 'Leads not called, 3+ days', $wq['leads_over_3_days'], number_format($wq['leads_untouched']) . ' not called in all · ' . number_format($wq['leads_nobody']) . ' with nobody', '#b42318'],
                    [route('admin.work-queue', ['tab' => 'properties']), 'PGs waiting for verification', $wq['props_waiting'], number_format($wq['props_ready']) . ' ready to verify now', '#d97706'],
                    [route('admin.work-queue', ['tab' => 'owners', 'list' => 'unpaid']), 'Payments not finished', $wq['owners']['unpaid'], 'last ' . \App\Services\AdminWorkQueue::UNPAID_DAYS . ' days · call them to help', '#7c3aed'],
                    [route('admin.work-queue', ['tab' => 'owners', 'list' => 'low_credits']), 'Credits running out', $wq['owners']['low_credits'], number_format($wq['owners']['no_pg']) . ' new owners have no PG yet', '#059669'],
                ] as [$href, $label, $count, $hint, $color])
                    <a href="{{ $href }}" class="adb-split-tile" style="--sc: {{ $color }}">
                        <span>{{ $label }}</span>
                        <strong>{{ number_format($count) }}</strong>
                        <em>{{ $hint }}</em>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- the eight numbers --}}
    <div class="adb-grid">
        @foreach($cards as [$key, $label, $icon, $value, $sub, $change, $note, $href])
            <a href="{{ $href }}" class="adb-card adb-{{ $key }}">
                <div class="adb-card-top">
                    <span class="adb-label">{{ $label }}</span>
                    <span class="adb-icon"><i class="fa-solid fa-{{ $icon }}"></i></span>
                </div>
                <div class="adb-value">{{ $value }}</div>
                <div class="adb-sub">{{ $sub }}</div>
                <div class="adb-foot">
                    <span>{{ $note }}</span>
                    @if(!is_null($change))
                        <span class="adb-pill {{ $change > 0 ? 'adb-up' : ($change < 0 ? 'adb-down' : 'adb-flat') }}" title="Compared with last month">
                            {{ $change > 0 ? '▲' : ($change < 0 ? '▼' : '•') }} {{ abs($change) }}%
                        </span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

    {{-- owners journey + packages --}}
    <div class="adb-row adb-row-2">
        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Owner journey</h2>
                <a class="adb-link" href="{{ route('admin.owner-report') }}">Owner report →</a>
            </div>
            <div class="adb-funnel">
                @foreach($s['funnel'] as $i => $step)
                    <div class="adb-funnel-row">
                        <span>{{ $step['label'] }}</span>
                        <div class="adb-bar {{ $i === 0 ? 'ink' : '' }}"><i style="width: {{ max(2, $step['pct']) }}%"></i></div>
                        <span class="adb-num">{{ number_format($step['value']) }}<small>{{ $step['pct'] }}%</small></span>
                    </div>
                @endforeach
            </div>
            <div class="adb-split">
                @foreach([
                    ['with_pg', 'With a PG', $o['with_pg'], '#059669'],
                    ['without_pg', 'Without a PG', $o['without_pg'], '#f0583f'],
                    ['paid', 'Bought a package', $paidOwners, '#7c3aed'],
                    ['unpaid', 'Never bought', max(0, $o['total'] - $paidOwners), '#64708a'],
                ] as [$seg, $segLabel, $segCount, $segColor])
                    <a href="{{ route('admin.owner-report', ['segment' => $seg]) }}" class="adb-split-tile" style="--sc: {{ $segColor }}">
                        <span>{{ $segLabel }}</span>
                        <strong>{{ number_format($segCount) }}</strong>
                        <em>{{ $o['total'] > 0 ? round($segCount / $o['total'] * 100) : 0 }}% of owners</em>
                    </a>
                @endforeach
            </div>
            <p class="adb-panel-note" style="margin: 14px 0 0">
                {{ number_format($o['logged_in_7d']) }} {{ \Illuminate\Support\Str::plural('owner', $o['logged_in_7d']) }} opened Pizi in the last 7 days.
                {{ number_format($o['total'] - $o['active']) }} accounts are blocked.
            </p>
        </section>

        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Packages sold</h2>
                <a class="adb-link" href="{{ route('admin.packages.index') }}">Manage packages →</a>
            </div>
            <div class="adb-table-wrap">
                <table class="adb-table">
                    <thead><tr><th>Package</th><th class="r">Price</th><th class="r">Bought</th><th class="r" style="width: 30%">Money and share</th></tr></thead>
                    <tbody>
                    @forelse($shownPackages as $pk)
                        <tr>
                            <td style="min-width: 150px">
                                <div class="adb-strong">{{ $pk['name'] }}</div>
                                <div class="adb-muted">
                                    @if($pk['credits']){{ number_format($pk['credits']) }} credits @endif
                                    @if(!$pk['active'])<span class="adb-tag">off</span>@endif
                                    @if($pk['popular'])<span class="adb-tag hot">popular</span>@endif
                                    @if($pk['last_at']) · last {{ $pk['last_at']->diffForHumans() }}@endif
                                </div>
                            </td>
                            <td class="r">{{ $pk['price'] ? $inr($pk['price']) : '—' }}</td>
                            <td class="r"><span class="adb-strong">{{ number_format($pk['buys']) }}</span><div class="adb-muted" style="white-space: nowrap">{{ $pk['owners'] }} {{ \Illuminate\Support\Str::plural('owner', $pk['owners']) }}</div></td>
                            <td class="r">
                                <span class="adb-strong">{{ $inr($pk['revenue']) }}</span> <span class="adb-muted">{{ $pk['share'] }}%</span>
                                <div class="adb-bar" style="height: 6px; margin-top: 5px"><i style="width: {{ $pk['share'] }}%"></i></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="adb-muted">No packages yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <p class="adb-panel-note" style="margin: 12px 0 0">
                @if($hiddenPackages) {{ $hiddenPackages }} switched-off {{ \Illuminate\Support\Str::plural('package', $hiddenPackages) }} never sold are not listed. @endif
                Bed plan: {{ number_format($m['bed_active']) }} {{ \Illuminate\Support\Str::plural('owner', $m['bed_active']) }} on it, {{ number_format($m['bed_paid_beds']) }} paid beds,
                {{ $inr($m['bed_total']) }} collected so far ({{ $inr($m['bed_month']) }} this month).
                @if($m['failed_month']) {{ $m['failed_month'] }} package payments failed this month. @endif
            </p>
        </section>
    </div>

    {{-- money and growth by month --}}
    <div class="adb-row adb-row-2">
        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Money in, last 6 months</h2>
                <span class="adb-panel-note">{{ $inr($sixMonthMoney) }} in all · packages + bed plan</span>
            </div>
            <div class="adb-chart" role="img" aria-label="Money received in each of the last 6 months">
                @foreach($s['months'] as $mo)
                    <div class="adb-col" title="{{ $mo['label'] }} {{ $mo['year'] }}: packages {{ $inr($mo['package']) }}, bed plan {{ $inr($mo['bed']) }}">
                        <span class="adb-col-val">{{ $mo['money'] ? $inr($mo['money']) : '—' }}</span>
                        <div class="adb-col-bars"><div class="adb-col-bar" style="height: {{ round($mo['money'] / $maxMoney * 100) }}%"></div></div>
                        <span class="adb-col-label">{{ $mo['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>New owners and properties</h2>
                <div class="adb-legend"><span><b style="background:#15355f"></b>Owners</span><span><b style="background:#059669"></b>Properties</span></div>
            </div>
            <div class="adb-chart" role="img" aria-label="New owners and new properties in each of the last 6 months">
                @foreach($s['months'] as $mo)
                    <div class="adb-col" title="{{ $mo['label'] }} {{ $mo['year'] }}: {{ $mo['owners'] }} owners, {{ $mo['properties'] }} properties, {{ $mo['leads'] }} leads">
                        <span class="adb-col-val">{{ $mo['owners'] }} · {{ $mo['properties'] }}</span>
                        <div class="adb-col-bars">
                            <div class="adb-col-bar ink" style="height: {{ round($mo['owners'] / $maxGrowth * 100) }}%"></div>
                            <div class="adb-col-bar mint" style="height: {{ round($mo['properties'] / $maxGrowth * 100) }}%"></div>
                        </div>
                        <span class="adb-col-label">{{ $mo['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- owner report preview --}}
    <div class="adb-row adb-row-3">
        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Newest owners</h2>
                <span>
                    <a class="adb-link" href="{{ route('admin.owner-report', ['export' => 'csv']) }}"><i class="fa-solid fa-download"></i> Download all (Excel)</a>
                    &nbsp;·&nbsp;
                    <a class="adb-link" href="{{ route('admin.owner-report') }}">Full report →</a>
                </span>
            </div>
            <div class="adb-tabs">
                @foreach([
                    ['with_pg', 'With a PG', $o['with_pg']],
                    ['without_pg', 'Without a PG', $o['without_pg']],
                    ['paid', 'Bought a package', $m['paying_owners']],
                    ['tenants', 'Manage tenants', $t['owners_using']],
                ] as [$seg, $segLabel, $segCount])
                    <a class="adb-tab" href="{{ route('admin.owner-report', ['segment' => $seg]) }}">{{ $segLabel }} <b>{{ number_format($segCount) }}</b></a>
                @endforeach
            </div>
            @include('admin.partials.owner-rows', ['owners' => $latestOwners, 'compact' => true])
        </section>

        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Top paying owners</h2>
                <a class="adb-link" href="{{ route('admin.owner-report', ['segment' => 'paid', 'sort' => 'spent']) }}">All →</a>
            </div>
            <div class="adb-funnel">
                @php $topMax = max(1, (float) ($topOwners->max('spent') ?? 0)); @endphp
                @forelse($topOwners as $to)
                    <a href="{{ route('admin.users.show', $to->id) }}" style="display:block">
                        <div style="display:flex;justify-content:space-between;gap:8px;font-size:13px">
                            <span class="adb-strong">{{ $to->name }}</span><span class="adb-strong">{{ $inr($to->spent) }}</span>
                        </div>
                        <div class="adb-bar violet" style="margin-top:6px"><i style="width: {{ max(3, round($to->spent / $topMax * 100)) }}%"></i></div>
                        <div class="adb-muted" style="margin-top:4px">{{ $to->buys }} {{ \Illuminate\Support\Str::plural('package', $to->buys) }} · {{ $to->pg_total }} PG · {{ number_format($to->credits) }} credits left</div>
                    </a>
                @empty
                    <p class="adb-muted">No package has been bought yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- leads --}}
    <div class="adb-row adb-row-3">
        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Recent leads</h2>
                <a class="adb-link" href="{{ route('admin.leads.index') }}">All leads →</a>
            </div>
            <div class="adb-table-wrap">
                <table class="adb-table">
                    <thead><tr><th>Name</th><th>Looking in</th><th>Property</th><th>Status</th><th class="r">When</th></tr></thead>
                    <tbody>
                    @forelse($recentLeads as $lead)
                        <tr>
                            <td><div class="adb-strong">{{ $lead->name }}</div><div class="adb-muted">{{ $lead->phone }}</div></td>
                            <td>{{ $lead->preferred_locality ?: ($lead->preferred_city ?: '—') }}</td>
                            <td>{{ $lead->property?->name ?? '—' }}</td>
                            <td><span class="inline-block px-2 py-1 rounded-full text-xs font-medium {{ $lead->statusBadge() }}">{{ str_replace('_', ' ', $lead->status) }}</span></td>
                            <td class="r adb-muted" style="white-space: nowrap">{{ $lead->created_at->diffForHumans(null, true) }} ago</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="adb-muted">No leads yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="adb-panel">
            <div class="adb-panel-head">
                <h2>Leads by status</h2>
                <a class="adb-link" href="{{ route('admin.lead-insights.index', ['range' => 'today']) }}">Insights →</a>
            </div>
            <div class="adb-funnel">
                @foreach($l['by_status'] as $status => $count)
                    <div class="adb-funnel-row" style="grid-template-columns: 110px 1fr 54px">
                        <span style="text-transform: capitalize">{{ str_replace('_', ' ', $status) }}</span>
                        <div class="adb-bar violet"><i style="width: {{ max(2, round($count / $maxStatus * 100)) }}%"></i></div>
                        <span class="adb-num">{{ number_format($count) }}</span>
                    </div>
                @endforeach
            </div>
            <p class="adb-panel-note" style="margin: 14px 0 0">{{ $l['conversion'] }}% of real leads (junk left out) closed as won.</p>
            @if($l['by_source'])
                <div class="adb-panel-head" style="margin: 18px 0 10px"><h2 style="font-size:16px">Where leads came from this month</h2></div>
                <div class="adb-funnel">
                    @foreach($l['by_source'] as $src => $count)
                        <div class="adb-funnel-row" style="grid-template-columns: 110px 1fr 54px">
                            <span>{{ ucwords(str_replace('_', ' ', $src)) }}</span>
                            <div class="adb-bar"><i style="width: {{ max(2, round($count / $maxSource * 100)) }}%"></i></div>
                            <span class="adb-num">{{ number_format($count) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- leads no PG matched: where to bring in new owners --}}
    @if($unmatchedLeads->count())
        <section class="adb-panel" style="margin-top:16px; background: linear-gradient(160deg, #fff8e6 0%, #fffdf7 70%); border-color: #f5dfa6">
            <div class="adb-panel-head">
                <h2 style="color:#7a4b00"><i class="fa-solid fa-triangle-exclamation"></i> {{ $unmatchedLeads->count() }} leads found no matching PG (last 7 days)</h2>
            </div>
            <p class="adb-panel-note" style="margin: -6px 0 12px; color:#7a5a1a">Bring in new PG owners in these places.</p>
            <div class="adb-table-wrap" style="max-height: 280px; overflow-y: auto">
                <table class="adb-table">
                    <tbody>
                    @foreach($unmatchedLeads->take(10) as $lead)
                        <tr>
                            <td class="adb-strong">{{ $lead->name }}</td>
                            <td><i class="fa-solid fa-location-dot"></i> {{ $lead->preferred_locality ?? '—' }}{{ $lead->preferred_city ? ", {$lead->preferred_city}" : '' }}</td>
                            <td>₹{{ number_format($lead->budget_max ?? 0) }}</td>
                            <td>{{ ucfirst($lead->preferred_gender ?? 'any') }}</td>
                            <td class="r adb-muted" style="white-space: nowrap">{{ $lead->created_at->diffForHumans(null, true) }} ago</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="adb-strip">
        <i class="fa-solid fa-robot"></i>
        <div><strong>Smart lead matching is on.</strong> <span>Each lead is scored against owners' PGs by location (40%), budget (30%), gender (20%) and free beds (10%), and owners see the best matches first.</span></div>
    </div>
</div>
@endsection
