{{-- Styles for the admin dashboard and the owner report (class prefix adb-). --}}
<style>
    .adb { --ink: #0f2748; --ink-2: #0a1a30; --coral: #ff6b5b; --coral-2: #ed4e3d; --line: rgba(15, 39, 72, .09);
           --muted: #64708a; --soft: #f6f7fb; font-variant-numeric: tabular-nums; }
    .adb * { box-sizing: border-box; }
    .adb a { text-decoration: none; color: inherit; }
    .adb-hero { position: relative; overflow: hidden; border-radius: 22px; padding: 26px 28px; color: #fefcf6;
                background: radial-gradient(120% 140% at 100% 0%, rgba(255, 107, 91, .35) 0%, rgba(255, 107, 91, 0) 45%),
                            linear-gradient(135deg, #0f2748 0%, #15355f 55%, #1d4a7d 100%); }
    .adb-hero::after { content: ""; position: absolute; right: -60px; bottom: -80px; width: 260px; height: 260px; border-radius: 50%;
                       border: 40px solid rgba(255, 255, 255, .05); }
    .adb-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #ffb4aa; }
    .adb-hero h1 { font-family: 'Fraunces', serif; font-weight: 900; font-size: clamp(26px, 3vw, 36px); line-height: 1.1; margin: 6px 0 4px; text-wrap: balance; }
    .adb-hero p { color: rgba(254, 252, 246, .72); font-size: 14px; margin: 0; }
    .adb-hero-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 20px; position: relative; z-index: 1; }
    .adb-hero-stat { background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .12); border-radius: 14px; padding: 12px 14px; }
    .adb-hero-stat span { display: block; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: rgba(254, 252, 246, .65); }
    .adb-hero-stat strong { font-family: 'Fraunces', serif; font-size: 24px; font-weight: 700; }

    .adb-grid { display: grid; gap: 16px; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 22px; }
    .adb-card { position: relative; display: flex; flex-direction: column; gap: 6px; padding: 18px 18px 16px; border-radius: 18px;
                border: 1px solid var(--line); background: var(--g, #fff); transition: transform .15s ease, box-shadow .15s ease; min-height: 168px; }
    .adb-card:hover { transform: translateY(-2px); box-shadow: 0 12px 28px -14px rgba(15, 39, 72, .35); }
    .adb-card:focus-visible { outline: 3px solid var(--a); outline-offset: 2px; }
    .adb-card-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .adb-icon { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; color: #fff; background: var(--a);
                box-shadow: 0 6px 14px -6px var(--a); font-size: 15px; }
    .adb-label { font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
    .adb-value { font-family: 'Fraunces', serif; font-weight: 900; font-size: 32px; line-height: 1.05; color: var(--ink); margin-top: 6px; }
    .adb-sub { font-size: 12.5px; color: #3d4a63; }
    .adb-foot { margin-top: auto; display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 12px; color: var(--muted); padding-top: 8px; border-top: 1px dashed var(--line); }
    .adb-pill { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; white-space: nowrap; }
    .adb-up { background: #dcfce7; color: #166534; } .adb-down { background: #fee2e2; color: #991b1b; } .adb-flat { background: #eef1f6; color: #475569; }
    .adb-owners  { --g: linear-gradient(160deg, #eef2ff 0%, #fbfcff 70%); --a: #4f46e5; }
    .adb-props   { --g: linear-gradient(160deg, #e7f8f0 0%, #fbfefc 70%); --a: #059669; }
    .adb-money   { --g: linear-gradient(160deg, #fff0ea 0%, #fffbf9 70%); --a: #f0583f; }
    .adb-leads   { --g: linear-gradient(160deg, #f3efff 0%, #fcfbff 70%); --a: #7c3aed; }
    .adb-credits { --g: linear-gradient(160deg, #fff6dc 0%, #fffdf6 70%); --a: #c47f0a; }
    .adb-tenants { --g: linear-gradient(160deg, #e5f4fc 0%, #fafdff 70%); --a: #0284c7; }
    .adb-rent    { --g: linear-gradient(160deg, #fdeef6 0%, #fffafd 70%); --a: #db2777; }
    .adb-team    { --g: linear-gradient(160deg, #eef1f6 0%, #fcfcfd 70%); --a: #475569; }

    .adb-row { display: grid; gap: 16px; margin-top: 16px; }
    .adb-row-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .adb-row-3 { grid-template-columns: 2fr 1fr; }
    .adb-panel { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 20px; min-width: 0; }
    .adb-panel-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
    .adb-panel h2 { font-family: 'Fraunces', serif; font-weight: 700; font-size: 19px; color: var(--ink); margin: 0; }
    .adb-panel-note { font-size: 12px; color: var(--muted); }
    .adb-link { font-size: 12.5px; font-weight: 700; color: var(--coral-2) !important; white-space: nowrap; }
    .adb-link:hover { text-decoration: underline !important; }

    .adb-funnel { display: grid; gap: 10px; }
    .adb-funnel-row { display: grid; grid-template-columns: 150px 1fr 70px; gap: 10px; align-items: center; font-size: 13px; }
    .adb-bar { height: 12px; border-radius: 999px; background: #eef1f6; overflow: hidden; }
    .adb-bar i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--coral) 0%, #ff9a7a 100%); }
    .adb-bar.ink i { background: linear-gradient(90deg, #15355f 0%, #3b6aa8 100%); }
    .adb-bar.violet i { background: linear-gradient(90deg, #7c3aed 0%, #a78bfa 100%); }
    .adb-num { text-align: right; font-weight: 700; color: var(--ink); }
    .adb-num small { font-weight: 500; color: var(--muted); margin-left: 4px; }

    .adb-split { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 18px; }
    .adb-split-tile { display: flex; flex-direction: column; gap: 2px; padding: 12px; border-radius: 14px; border: 1px solid var(--line);
                      background: linear-gradient(160deg, color-mix(in srgb, var(--sc) 9%, #fff) 0%, #fff 80%); transition: border-color .15s ease; }
    .adb-split-tile:hover { border-color: var(--sc); }
    .adb-split-tile span { font-size: 11.5px; font-weight: 700; color: var(--sc); }
    .adb-split-tile strong { font-family: 'Fraunces', serif; font-size: 24px; font-weight: 900; color: var(--ink); line-height: 1.1; }
    .adb-split-tile em { font-style: normal; font-size: 11px; color: var(--muted); }
    .adb-table-wrap { overflow-x: auto; }
    .adb-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .adb-table th { text-align: left; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--muted);
                    padding: 0 10px 10px; white-space: nowrap; }
    .adb-table td { padding: 10px; border-top: 1px solid var(--line); vertical-align: middle; }
    .adb-table tr:hover td { background: #fafbfd; }
    .adb-table .r { text-align: right; }
    .adb-strong { font-weight: 700; color: var(--ink); }
    .adb-muted { color: var(--muted); font-size: 11.5px; }
    .adb-tag { display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #eef1f6; color: #475569; white-space: nowrap; }
    .adb-tag.ok { background: #dcfce7; color: #166534; } .adb-tag.warn { background: #fef3c7; color: #92400e; } .adb-tag.hot { background: #ffe4dc; color: #b42318; }

    .adb-chart { display: flex; align-items: flex-end; gap: 14px; height: 190px; padding-top: 18px; }
    .adb-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 6px; min-width: 0; }
    .adb-col-bars { flex: 1; width: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 4px; }
    .adb-col-bar { width: 100%; max-width: 46px; border-radius: 10px 10px 4px 4px; background: linear-gradient(180deg, #ff8a74 0%, var(--coral-2) 100%); min-height: 3px; position: relative; }
    .adb-col-bar.ink { background: linear-gradient(180deg, #3b6aa8 0%, #15355f 100%); max-width: 22px; }
    .adb-col-bar.mint { background: linear-gradient(180deg, #6ee7b7 0%, #059669 100%); max-width: 22px; }
    .adb-col-val { font-size: 11px; font-weight: 700; color: var(--ink); white-space: nowrap; }
    .adb-col-label { font-size: 11.5px; color: var(--muted); }
    .adb-legend { display: flex; gap: 14px; font-size: 12px; color: var(--muted); }
    .adb-legend b { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }

    .adb-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .adb-tab { font-size: 12.5px; font-weight: 600; padding: 6px 12px; border-radius: 999px; border: 1px solid var(--line); background: var(--soft); color: #334155; }
    .adb-tab:hover { border-color: var(--coral); color: var(--coral-2); }
    .adb-tab b { margin-left: 4px; color: var(--ink); }

    .adb-strip { display: flex; align-items: center; gap: 14px; margin-top: 16px; padding: 14px 18px; border-radius: 16px; color: #fefcf6;
                 background: linear-gradient(90deg, #0a1a30 0%, #15355f 100%); font-size: 13px; }
    .adb-strip i { color: var(--coral); font-size: 18px; }
    .adb-strip span { color: rgba(254, 252, 246, .72); }

    @media (max-width: 1100px) { .adb-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .adb-row-2, .adb-row-3 { grid-template-columns: 1fr; } }
    @media (max-width: 760px) { .adb-split { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .adb-grid { grid-template-columns: 1fr; } .adb-hero-stats { grid-template-columns: 1fr; } .adb-funnel-row { grid-template-columns: 110px 1fr 60px; } }
    @media (prefers-reduced-motion: reduce) { .adb-card { transition: none; } .adb-card:hover { transform: none; } }
    /* filters, buttons and tabs shared by the report pages */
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
