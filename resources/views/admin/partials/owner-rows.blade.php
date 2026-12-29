{{-- Owner rows for the admin dashboard and the owner report. $owners: rows from App\Services\OwnerReport; $compact: fewer columns. --}}
@php $compact = $compact ?? false; $inr = fn ($v) => \App\Services\AdminDashboardStats::inr($v); @endphp
<div class="adb-table-wrap">
    <table class="adb-table">
        <thead>
            <tr>
                <th>Owner</th>
                @unless($compact)<th>Joined</th>@endunless
                <th>PGs</th>
                <th>Packages</th>
                <th class="r">Credits left</th>
                @unless($compact)<th class="r">Leads opened</th>@endunless
                <th class="r">Tenants</th>
                @unless($compact)<th class="r">Bed plan</th>@endunless
                <th>Last login</th>
            </tr>
        </thead>
        <tbody>
        @forelse($owners as $ow)
            @php
                $login = $ow->last_login_at ? \Carbon\Carbon::parse($ow->last_login_at) : null;
                $joined = \Carbon\Carbon::parse($ow->created_at);
            @endphp
            <tr>
                <td style="min-width: 150px">
                    <a href="{{ route('admin.users.show', $ow->id) }}" class="adb-strong" style="display:block">{{ $ow->name }}</a>
                    <div class="adb-muted">{{ $ow->phone ?: $ow->email }}@if(!$compact && $ow->city) · {{ $ow->city }}@endif @if($compact) · joined {{ $joined->format('j M') }}@endif</div>
                    @if(!$ow->is_active)<span class="adb-tag">blocked</span>@endif
                    @if($ow->is_test_account)<span class="adb-tag warn">test</span>@endif
                </td>
                @unless($compact)<td class="adb-muted" style="white-space: nowrap" title="{{ $joined->format('j M Y, g:i a') }}">{{ $joined->format('j M Y') }}</td>@endunless
                <td>
                    @if($ow->pg_total > 0)
                        <a href="{{ route('admin.properties.index', ['owner' => $ow->id]) }}" class="adb-strong">{{ $ow->pg_total }}</a>
                        <span class="adb-muted">({{ $ow->pg_live }} live)</span>
                        @if($ow->pg_pending > 0)<span class="adb-tag warn">{{ $ow->pg_pending }} to verify</span>@endif
                    @else
                        <span class="adb-tag hot">no PG yet</span>
                    @endif
                </td>
                <td>
                    @if($ow->buys > 0)
                        <span class="adb-strong">{{ $inr($ow->spent) }}</span>
                        <div class="adb-muted">{{ $ow->buys }}× · {{ $ow->last_package ?: 'custom' }}</div>
                    @else
                        <span class="adb-muted">not bought</span>
                    @endif
                </td>
                <td class="r adb-strong">{{ number_format($ow->credits) }}</td>
                @unless($compact)<td class="r">{{ number_format($ow->unlocks) }}</td>@endunless
                <td class="r">{{ $ow->tenants_now > 0 ? number_format($ow->tenants_now) : '—' }}</td>
                @unless($compact)<td class="r">{{ $ow->paid_beds > 0 ? number_format($ow->paid_beds) . ' beds' : '—' }}</td>@endunless
                <td>
                    @if($login)
                        <span class="{{ $login->lt(now()->subDays(30)) ? 'adb-tag warn' : 'adb-muted' }}" style="white-space: nowrap" title="{{ $login->format('j M Y, g:i a') }}">{{ $login->diffForHumans(null, true) }} ago</span>
                    @else
                        <span class="adb-tag">never</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="adb-muted" style="padding:18px 10px">No owners match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
