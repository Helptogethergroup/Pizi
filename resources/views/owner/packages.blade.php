@extends('layouts.dashboard')
@section('title', 'Buy Credits to Unlock Leads')
@section('content')

@php
    // Some saved descriptions were stored with broken characters (like "ðŸ“¸"): repair them, and drop emoji that this page cannot show.
    $cleanText = function (?string $t): string {
        $t = (string) $t;
        if (preg_match('/[\x{00C2}-\x{00F4}][\x{0080}-\x{00BF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}-\x{203A}\x{20AC}\x{2122}]/u', $t)) {
            $fixed = @iconv('UTF-8', 'Windows-1252//IGNORE', $t);
            if ($fixed !== false && mb_check_encoding($fixed, 'UTF-8')) { $t = $fixed; }
        }
        $t = preg_replace('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $t);
        return trim(preg_replace('/\s{2,}/', ' ', $t));
    };
@endphp

{{-- Header --}}
<div class="rounded-3xl p-6 md:p-8 flex flex-col md:flex-row md:items-center justify-between gap-5 border border-ink-900/5" style="background: linear-gradient(135deg, #fff1ec, #fff8f5 55%, #f4f1ff)">
    <div>
        <h1 class="font-display font-black text-3xl md:text-4xl">Unlock leads. Scale fast.</h1>
        <p class="text-ink-900/60 mt-1.5">Buy credits once, use anytime. No subscription. No expiry.</p>
    </div>
    <div class="bg-white/80 rounded-2xl px-6 py-3 text-center md:text-right shrink-0 border border-ink-900/5">
        <p class="text-[11px] text-ink-900/50 uppercase tracking-wider font-bold">Your balance</p>
        <div class="font-display font-black text-4xl text-coral-600 leading-tight">{{ number_format($wallet->balance) }}</div>
        <p class="text-xs text-ink-900/60">credits</p>
    </div>
</div>

{{-- Packages --}}
@if($packages->count())
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mt-8 items-stretch">
    @foreach($packages as $pkg)
        @php
            $pop = (bool) $pkg->is_popular;
            $desc = $cleanText($pkg->description);
            $bonusPct = $pkg->bonus_credits > 0 && $pkg->total_credits > 0 ? round(($pkg->bonus_credits / max(1, $pkg->credits)) * 100) : 0;
        @endphp
        <div class="relative flex flex-col rounded-3xl border {{ $pop ? 'border-2 border-coral-400 shadow-xl shadow-coral-500/10' : 'border-ink-900/10 hover:shadow-lg' }} transition overflow-hidden bg-white">
            @if($pop)
                <div class="absolute top-3 right-3 px-3 py-1 rounded-full bg-coral-500 text-white text-[11px] font-black uppercase tracking-wide"><i class="fa-solid fa-star fa-fw"></i> Best value</div>
            @endif

            {{-- Name + price --}}
            <div class="p-6 pb-5" style="background: linear-gradient(135deg, {{ $pop ? '#fff1ec, #fff8f5' : '#f4f6fb, #fafbfd' }})">
                <h3 class="font-display font-black text-xl leading-snug {{ $pop ? 'pr-24' : '' }}">{{ $pkg->name }}</h3>
                <p class="text-sm text-ink-900/60 mt-1.5 min-h-[2.5rem]">{{ \Illuminate\Support\Str::limit($desc, 110) }}</p>
                <div class="mt-4 flex items-end gap-2 flex-wrap">
                    <span class="font-display font-black text-4xl text-ink-950 leading-none">₹{{ number_format($pkg->price_inr) }}</span>
                    <span class="text-xs text-ink-900/50 pb-1">one-time, no recurring charges</span>
                </div>
            </div>

            {{-- What you get --}}
            <div class="p-6 pt-5 flex-1 flex flex-col">
                <div class="rounded-2xl p-4 border border-coral-100" style="background: linear-gradient(135deg, #fff5f1, #ffffff)">
                    <div class="text-[11px] uppercase tracking-wider text-ink-900/50 font-bold">You get</div>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="font-display font-black text-3xl text-coral-600">{{ number_format($pkg->total_credits) }}</span>
                        <span class="text-sm text-ink-900/60">credits</span>
                    </div>
                </div>

                <ul class="mt-4 space-y-2 text-sm">
                    <li class="flex items-center justify-between"><span class="text-ink-900/60"><i class="fa-solid fa-coins fa-fw text-amber-500"></i> Base credits</span><b>{{ number_format($pkg->credits) }}</b></li>
                    @if($pkg->bonus_credits > 0)
                        <li class="flex items-center justify-between"><span class="text-emerald-700"><i class="fa-solid fa-gift fa-fw"></i> Free bonus @if($bonusPct)<span class="text-xs">({{ $bonusPct }}% extra)</span>@endif</span><b class="text-emerald-700">+ {{ number_format($pkg->bonus_credits) }}</b></li>
                    @endif
                    <li class="flex items-center justify-between"><span class="text-ink-900/60"><i class="fa-solid fa-tag fa-fw text-sky-500"></i> Per credit</span><b>₹{{ number_format($pkg->price_per_credit, 1) }}</b></li>
                    <li class="flex items-center justify-between"><span class="text-ink-900/60"><i class="fa-solid fa-piggy-bank fa-fw text-emerald-500"></i> Savings</span><b class="text-emerald-600">{{ $pkg->discount_percent ?? '0' }}%</b></li>
                </ul>

                <a href="{{ route('owner.checkout', $pkg) }}" class="mt-6 block text-center py-3.5 rounded-xl font-black transition {{ $pop ? 'bg-coral-500 hover:bg-coral-600 text-white shadow-lg shadow-coral-500/30' : 'bg-ink-900 hover:bg-ink-800 text-cream' }}" style="margin-top: auto">
                    Buy now <i class="fa-solid fa-arrow-right fa-fw"></i>
                </a>
            </div>
        </div>
    @endforeach
</div>

{{-- Info --}}
<div class="mt-10 grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="p-6 rounded-3xl border border-sky-100" style="background: linear-gradient(135deg, #eef7ff, #f8fbff)">
        <h3 class="font-display font-bold text-lg text-sky-900 mb-4"><i class="fa-solid fa-lightbulb fa-fw"></i> How credits work</h3>
        <ol class="space-y-3 text-sm text-sky-900/80">
            @foreach([
                ['Buy credits', 'choose any package above'],
                ['Unlock leads', 'see phone, email and budget from property enquiries'],
                ['Follow up', 'call, message or arrange a visit'],
                ['Credits never expire', 'use them anytime, no rush'],
            ] as $i => [$t, $d])
                <li class="flex items-start gap-3"><span class="w-6 h-6 rounded-full bg-sky-500 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">{{ $i + 1 }}</span><span><b>{{ $t }}</b>: {{ $d }}</span></li>
            @endforeach
        </ol>
    </div>

    <div class="p-6 rounded-3xl border border-emerald-100" style="background: linear-gradient(135deg, #effcf6, #f8fffb)">
        <h3 class="font-display font-bold text-lg text-emerald-900 mb-4"><i class="fa-solid fa-lock fa-fw"></i> Safe and secure</h3>
        <ul class="space-y-3 text-sm text-emerald-900/80">
            @foreach([
                ['Razorpay', "India's most trusted payment gateway"],
                ['SSL encrypted', 'your card details are safe'],
                ['Many ways to pay', 'UPI, cards, net banking'],
                ['Instant confirmation', 'credits reach your wallet at once'],
            ] as [$t, $d])
                <li class="flex items-start gap-3"><span class="w-6 h-6 rounded-full bg-emerald-500 text-white text-xs inline-flex items-center justify-center shrink-0"><i class="fa-solid fa-check"></i></span><span><b>{{ $t }}</b>: {{ $d }}</span></li>
            @endforeach
        </ul>
    </div>
</div>

@else
<div class="bg-white p-12 rounded-2xl border border-ink-900/10 text-center mt-8">
    <p class="text-xl text-ink-900/50 font-semibold">No packages available yet.</p>
    <p class="text-sm text-ink-900/40 mt-2">Admin is setting up pricing plans. Check back soon!</p>
</div>
@endif

@endsection
