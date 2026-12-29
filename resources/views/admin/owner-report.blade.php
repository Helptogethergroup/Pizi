@extends('layouts.dashboard')
@section('title', 'Owner report')

@push('head')
    @include('admin.partials.dashboard-styles')
    <style>
        .adb-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .adb-filters input[type=search], .adb-filters select { height: 40px; border: 1px solid var(--line); border-radius: 12px; padding: 0 12px;
            font-size: 13.5px; background: #fff; color: var(--ink); min-width: 0; }
        .adb-filters input[type=search] { flex: 1 1 240px; }
        .adb-filters input:focus, .adb-filters select:focus { outline: 2px solid #ffb4aa; outline-offset: 1px; }
        .adb-btn { height: 40px; display: inline-flex; align-items: center; gap: 8px; padding: 0 16px; border-radius: 12px; font-size: 13.5px; font-weight: 700;
            border: 0; cursor: pointer; background: var(--ink); color: #fefcf6 !important; }
        .adb-btn.alt { background: linear-gradient(90deg, #ff6b5b 0%, #ff8a74 100%); }
        .adb-btn:focus-visible { outline: 3px solid #ffb4aa; outline-offset: 2px; }
        .adb-tab.on { background: var(--ink); border-color: var(--ink); color: #fefcf6; }
        .adb-tab.on b { color: #ffb4aa; }
        .adb-check { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--muted); }
        .adb-pages nav { margin-top: 14px; }
    </style>
@endpush

@section('content')
<div class="adb">
    <section class="adb-hero" style="padding: 22px 26px">
        <div class="adb-eyebrow">Pizi India Pvt Ltd · Owner report</div>
        <h1>Every PG owner, in one place</h1>
        <p>Their PGs, the packages they bought, credits left, leads opened, tenants on Pizi and when they last logged in.</p>
    </section>

    <section class="adb-panel" style="margin-top: 16px">
        <div class="adb-tabs">
            @foreach(\App\Services\OwnerReport::SEGMENTS as $seg => $segLabel)
                <a class="adb-tab {{ $filters['segment'] === $seg ? 'on' : '' }}"
                   href="{{ route('admin.owner-report', array_filter(['segment' => $seg, 'q' => $filters['q'], 'sort' => $filters['sort'], 'include_test' => $filters['include_test'] ? 1 : null])) }}">
                    {{ $segLabel }} <b>{{ number_format($counts[$seg] ?? 0) }}</b>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.owner-report') }}" class="adb-filters">
            <input type="hidden" name="segment" value="{{ $filters['segment'] }}">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by name, phone or email" aria-label="Search owners">
            <select name="sort" aria-label="Sort owners">
                @foreach(\App\Services\OwnerReport::SORTS as $key => $sortLabel)
                    <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $sortLabel }}</option>
                @endforeach
            </select>
            <label class="adb-check"><input type="checkbox" name="include_test" value="1" @checked($filters['include_test'])> Show test accounts</label>
            <button class="adb-btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Show</button>
            <a class="adb-btn alt" href="{{ route('admin.owner-report', array_filter(['segment' => $filters['segment'], 'q' => $filters['q'], 'sort' => $filters['sort'], 'include_test' => $filters['include_test'] ? 1 : null, 'export' => 'csv'])) }}">
                <i class="fa-solid fa-download"></i> Download (Excel)
            </a>
        </form>
    </section>

    <section class="adb-panel" style="margin-top: 16px">
        <div class="adb-panel-head">
            <h2>{{ \App\Services\OwnerReport::SEGMENTS[$filters['segment']] }}</h2>
            <span class="adb-panel-note">{{ number_format($owners->total()) }} owners · page {{ $owners->currentPage() }} of {{ max(1, $owners->lastPage()) }}</span>
        </div>
        @include('admin.partials.owner-rows', ['owners' => $owners, 'compact' => false])
        <div class="adb-pages">{{ $owners->links() }}</div>
    </section>
</div>
@endsection
