{{-- Admin top strip: the company name, and today's numbers moving slowly beside it (they stop on hover). --}}
@php
    try {
        $pzTicker = \App\Services\AdminDashboardStats::ticker();
    } catch (\Throwable $e) {
        $pzTicker = [];
    }
@endphp
<style>
    .pz-strip { flex: 1; min-width: 0; display: flex; align-items: center; gap: 18px; margin-right: auto; }
    .pz-strip-brand { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
    .pz-strip-mark { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; color: #fff; font-family: 'Fraunces', serif;
        font-weight: 900; font-size: 17px; background: linear-gradient(135deg, #0f2748 0%, #ff6b5b 100%); box-shadow: 0 6px 14px -8px #ff6b5b; }
    .pz-strip-name { font-family: 'Fraunces', serif; font-weight: 900; font-size: 18px; line-height: 1; letter-spacing: -.01em;
        background: linear-gradient(90deg, #0f2748 0%, #2c5a94 55%, #ff6b5b 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .pz-strip-tag { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #8a93a8; margin-top: 3px; }
    .pz-ticker { position: relative; flex: 1; min-width: 0; overflow: hidden; height: 32px; border-radius: 999px;
        background: linear-gradient(90deg, #f3f5fa 0%, #fff4f1 100%); border: 1px solid rgba(15, 39, 72, .07);
        -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 28px, #000 calc(100% - 28px), transparent 100%);
                mask-image: linear-gradient(90deg, transparent 0, #000 28px, #000 calc(100% - 28px), transparent 100%); }
    .pz-ticker-track { display: inline-flex; align-items: center; height: 100%; white-space: nowrap; animation: pz-ticker 48s linear infinite; }
    .pz-ticker:hover .pz-ticker-track { animation-play-state: paused; }
    .pz-ticker-item { font-size: 12.5px; color: #33405a; padding: 0 22px; display: inline-flex; align-items: center; gap: 8px; }
    .pz-ticker-item::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #ff6b5b; }
    @keyframes pz-ticker { from { transform: translateX(0); } to { transform: translateX(-50%); } }
    @media (prefers-reduced-motion: reduce) { .pz-ticker-track { animation: none; } }
    @media (max-width: 1100px) { .pz-ticker { display: none; } }
</style>
<div class="pz-strip">
    <a href="{{ route('admin.dashboard') }}" class="pz-strip-brand" aria-label="Pizi India Pvt Ltd, admin dashboard">
        <span class="pz-strip-mark" aria-hidden="true">P</span>
        <span><span class="pz-strip-name">Pizi India Pvt Ltd</span><span class="pz-strip-tag">Admin panel</span></span>
    </a>
    @if($pzTicker)
        <div class="pz-ticker" role="marquee" aria-label="Today at Pizi">
            <div class="pz-ticker-track">
                @foreach(array_merge($pzTicker, $pzTicker) as $i => $line)
                    <span class="pz-ticker-item" @if($i >= count($pzTicker)) aria-hidden="true" @endif>{{ $line }}</span>
                @endforeach
            </div>
        </div>
    @endif
</div>
