{{-- Meta's delivery reports for the last 7 days: did the WhatsApp messages reach people, and if not, why. --}}
@php
    $s = $d['by_status'] ?? [];
    $total = (int) ($d['total'] ?? 0);
    $reached = ($s['delivered'] ?? 0) + ($s['read'] ?? 0);
    $failed = $s['failed'] ?? 0;
    $waiting = ($s['accepted'] ?? 0) + ($s['sent'] ?? 0);
    $pct = fn ($n) => $total ? round($n * 100 / $total) . '%' : '–';
    $lastReport = !empty($d['last_report']) ? \Illuminate\Support\Carbon::parse($d['last_report']) : null;
    $label = fn ($key) => $key ? ($catalog[$key][0] ?? $key) : 'Not logged';
@endphp

<h2 class="font-display font-black text-2xl mt-10 mb-1">Did the messages arrive?</h2>
<p class="text-ink-900/60 text-sm">Meta accepting a message does not mean it reached the phone. These are Meta's own reports for the last 7 days. Meta charges only for messages that arrive.</p>

@if(!($d['ready'] ?? false) || $total === 0)
    <div class="mt-4 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-sm">
        No delivery reports yet. They start once the WhatsApp webhook is switched on in Meta (app "Pizi" → WhatsApp → Configuration, field "messages"), and count only messages sent after that.
    </div>
@else
    <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
            <div class="text-xs uppercase tracking-wide text-ink-900/50">Accepted by Meta</div>
            <div class="font-display font-black text-3xl tabular-nums">{{ number_format($total) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
            <div class="text-xs uppercase tracking-wide text-ink-900/50">Reached the phone</div>
            <div class="font-display font-black text-3xl tabular-nums text-emerald-700">{{ number_format($reached) }}</div>
            <div class="text-xs text-ink-900/50">{{ $pct($reached) }} · read {{ number_format($s['read'] ?? 0) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
            <div class="text-xs uppercase tracking-wide text-ink-900/50">Failed</div>
            <div class="font-display font-black text-3xl tabular-nums {{ $failed ? 'text-rose-700' : '' }}">{{ number_format($failed) }}</div>
            <div class="text-xs text-ink-900/50">{{ $pct($failed) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
            <div class="text-xs uppercase tracking-wide text-ink-900/50">No answer yet</div>
            <div class="font-display font-black text-3xl tabular-nums">{{ number_format($waiting) }}</div>
            <div class="text-xs text-ink-900/50">phone off, or the report is on its way</div>
        </div>
    </div>

    <p class="mt-3 text-xs {{ $lastReport && $lastReport->lt(now()->subDays(2)) ? 'text-rose-700 font-bold' : 'text-ink-900/50' }}">
        Last report from Meta: {{ $lastReport ? $lastReport->diffForHumans() : 'none yet' }}@if($lastReport && $lastReport->lt(now()->subDays(2))). Nothing for 2 days: the webhook may be switched off in Meta.@endif
    </p>

    @if(!empty($d['reasons']))
        <div class="mt-4 grid lg:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
                <div class="p-4 border-b border-ink-900/10 font-display font-bold">Why messages failed</div>
                <table class="w-full text-sm"><tbody>
                @foreach($d['reasons'] as $r)
                    <tr class="border-t border-ink-900/5">
                        <td class="px-4 py-3 text-right font-bold tabular-nums text-rose-700 whitespace-nowrap">{{ number_format($r['n']) }}</td>
                        <td class="py-3 pr-4">{{ $r['text'] }} <span class="text-xs text-ink-900/40">({{ $r['code'] ?? 'no code' }})</span></td>
                    </tr>
                @endforeach
                </tbody></table>
            </div>
            <div class="bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
                <div class="p-4 border-b border-ink-900/10 font-display font-bold">Latest failures</div>
                <div class="overflow-x-auto">
                <table class="w-full text-sm"><tbody>
                @foreach($d['recent'] as $f)
                    <tr class="border-t border-ink-900/5">
                        <td class="px-4 py-2 whitespace-nowrap text-xs text-ink-900/50">{{ $f->failed_at ? \Illuminate\Support\Carbon::parse($f->failed_at)->format('d M, H:i') : '' }}</td>
                        <td class="py-2 pr-3 whitespace-nowrap font-mono text-xs">{{ $f->phone }}</td>
                        <td class="py-2 pr-4">{{ $label($f->template) }}<div class="text-xs text-ink-900/40">{{ $f->error_title ?: 'no reason given' }}</div></td>
                    </tr>
                @endforeach
                </tbody></table>
                </div>
            </div>
        </div>
    @endif
@endif
