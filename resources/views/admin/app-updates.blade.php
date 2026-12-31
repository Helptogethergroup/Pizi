@extends('layouts.dashboard')
@section('title', 'App Messages')
@section('content')

<h1 class="font-display font-black text-3xl mb-1">App Messages</h1>
<p class="text-ink-900/60 text-sm">WhatsApp messages that ask people to download the Pizi apps. App updates need nothing here: the app shows its own update popup.</p>

@if(session('error'))
    <div class="mt-4 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl text-sm">{{ session('error') }}</div>
@endif

@include('admin.partials.whatsapp-delivery', ['d' => $waDelivery, 'catalog' => $waCatalog])

<h2 class="font-display font-black text-2xl mt-10 mb-1">All WhatsApp messages: on or off</h2>
<p class="text-ink-900/60 text-sm">Only the ticked messages are sent. A message that is <strong>off</strong> is never sent, from anywhere in the website or the apps. Whatever is on goes to a person <strong>at most once a day</strong>: a reminder or nudge once a day whatever it says, any other message never twice if it says the same thing.</p>

<form method="POST" action="{{ route('admin.app-updates.save-messages') }}" class="mt-6 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
    @csrf
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-ink-900/5 text-left text-ink-900/60 text-xs uppercase">
            <tr><th class="px-5 py-3 w-16">Send</th><th>Message</th><th>Goes to</th><th>Kind</th><th class="text-right">Today</th><th class="text-right">7 days</th><th class="text-right">Reached</th><th class="text-right pr-5">Failed</th></tr>
        </thead>
        <tbody>
        @foreach($waCatalog as $key => [$label, $who, $kind])
            @php $kindStyle = ['utility' => 'bg-emerald-100 text-emerald-800', 'reminder' => 'bg-sky-100 text-sky-800', 'internal' => 'bg-ink-900/10 text-ink-900', 'promo' => 'bg-amber-100 text-amber-900'][$kind] ?? 'bg-ink-900/10'; @endphp
            <tr class="border-t border-ink-900/5">
                <td class="px-5 py-3"><input type="checkbox" name="on[]" value="{{ $key }}" @checked(!in_array($key, $waOff, true)) class="w-5 h-5 rounded"></td>
                <td><div class="font-semibold">{{ $label }}</div><div class="text-xs text-ink-900/40">{{ $key }}</div></td>
                <td>{{ $who }}</td>
                <td><span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $kindStyle }}">{{ $kind === 'promo' ? 'promotion' : $kind }}</span></td>
                <td class="text-right">{{ $waToday[$key] ?? 0 }}</td>
                <td class="text-right">{{ $waWeek[$key] ?? 0 }}</td>
                @php $dt = $waDelivery['by_template'][$key] ?? null; @endphp
                <td class="text-right tabular-nums">{{ $dt ? $dt['delivered'] : '–' }}</td>
                <td class="text-right pr-5 tabular-nums {{ $dt && $dt['failed'] ? 'text-rose-700 font-bold' : '' }}">{{ $dt ? $dt['failed'] : '–' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <div class="p-5 border-t border-ink-900/10 flex flex-wrap items-center gap-4">
        <button class="px-5 py-2.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold text-sm">Save</button>
        <span class="text-xs text-ink-900/50">The counts are messages sent since this list was added. <em>Reached</em> and <em>Failed</em> are Meta's delivery reports for the last 7 days. A <em>promotion</em> asks someone to do something for us; Meta charges these as costly marketing messages, so they start switched off.</span>
    </div>
</form>

<h2 class="font-display font-black text-2xl mt-12 mb-1">Owners who have not installed the app</h2>
<p class="text-ink-900/60 text-sm">Every day, owners who have never signed in to the Pizi Owner app get a WhatsApp message with the Play Store download link. It stops by itself for an owner the moment they install and sign in. Owners who sign up later are added automatically.</p>

<div class="grid grid-cols-2 md:grid-cols-3 gap-3 mt-6">
    @foreach([
        ['Owners without the app (get messages)', $counts['no_app'], 'text-rose-700'],
        ['Messages sent today', $counts['install_sent_today'], 'text-ink-900'],
        ['Messages sent in total', $counts['install_sent_total'], 'text-ink-900'],
    ] as [$label, $value, $color])
        <div class="p-4 rounded-xl bg-white border border-ink-900/10">
            <div class="text-xs text-ink-900/50">{{ $label }}</div>
            <div class="font-display font-black text-2xl mt-1 {{ $color }}">{{ $value }}</div>
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.app-updates.save-install') }}" class="mt-6 bg-white rounded-2xl border border-ink-900/10 p-6 space-y-4">
    @csrf
    <label class="flex items-center gap-3">
        <input type="checkbox" name="install_enabled" value="1" @checked(old('install_enabled', $installOn)) class="w-5 h-5 rounded">
        <span><span class="font-bold">Send the daily download reminders</span><br><span class="text-xs text-ink-900/50">Off means nobody is messaged. Uses the WhatsApp template <strong>owner_app_install</strong>, which must be approved on Meta first.</span></span>
    </label>
    <label class="block text-sm">
        <span class="font-bold">Most messages one owner can ever get</span>
        <span class="block text-xs text-ink-900/50 mb-1">One message a day at most. After this many, the owner is left alone.</span>
        <input name="install_max" type="number" min="1" max="365" value="{{ old('install_max', $installMax) }}" class="w-32 px-3 py-2 rounded-lg border border-ink-200">
    </label>
    <button class="px-5 py-2.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold text-sm">Save</button>
</form>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-8">
    <div class="bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
        <div class="p-5 border-b border-ink-900/10"><h2 class="font-display font-bold text-lg">Without the app (first 25)</h2></div>
        <table class="w-full text-sm"><tbody>
        @forelse($noApp as $o)
            <tr class="border-t border-ink-900/5"><td class="px-5 py-3"><div class="font-semibold">{{ $o->name }}</div><div class="text-xs text-ink-900/50">{{ $o->phone }}</div></td></tr>
        @empty
            <tr><td class="px-5 py-8 text-center text-ink-900/50">Every owner has the app.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
        <div class="p-5 border-b border-ink-900/10"><h2 class="font-display font-bold text-lg">Last download messages sent</h2></div>
        <table class="w-full text-sm"><tbody>
        @forelse($installRecent as $r)
            <tr class="border-t border-ink-900/5"><td class="px-5 py-3"><div class="font-semibold">{{ $r->name }}</div><div class="text-xs text-ink-900/50">{{ $r->phone }}</div></td><td class="text-xs">{{ \Illuminate\Support\Carbon::parse($r->sent_at)->format('d M, h:i A') }}</td></tr>
        @empty
            <tr><td class="px-5 py-8 text-center text-ink-900/50">Nothing sent yet.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>

<h2 class="font-display font-black text-2xl mt-12 mb-1">Tenant app invite for new tenants</h2>
<p class="text-ink-900/60 text-sm">The moment an owner adds a tenant (website or owner app), the tenant gets one WhatsApp message with the Play Store link of the Pizi tenant app. One message per phone number, ever. Tenants who already use the app on Android are skipped.</p>

<form method="POST" action="{{ route('admin.app-updates.save-tenant-invite') }}" class="mt-6 bg-white rounded-2xl border border-ink-900/10 p-6 space-y-4">
    @csrf
    <div class="flex flex-wrap gap-6 text-sm">
        <div><span class="text-xs text-ink-900/50">Invites sent today</span><div class="font-display font-black text-2xl">{{ $tenantInvitesToday }}</div></div>
        <div><span class="text-xs text-ink-900/50">Invites sent in total</span><div class="font-display font-black text-2xl">{{ $tenantInvitesSent }}</div></div>
        <div><span class="text-xs text-ink-900/50">Earlier tenants still to message</span><div class="font-display font-black text-2xl text-rose-700">{{ $tenantsPending }}</div></div>
    </div>
    <label class="flex items-center gap-3">
        <input type="checkbox" name="tenant_invite_enabled" value="1" @checked(old('tenant_invite_enabled', $tenantInviteOn)) class="w-5 h-5 rounded">
        <span><span class="font-bold">Message new tenants</span><br><span class="text-xs text-ink-900/50">Off means nobody is messaged. Uses the WhatsApp template <strong>tenant_app_invite</strong>, which must be approved on Meta first.</span></span>
    </label>
    <label class="flex items-center gap-3">
        <input type="checkbox" name="tenant_invite_backfill" value="1" @checked(old('tenant_invite_backfill', $tenantBackfillOn)) class="w-5 h-5 rounded">
        <span><span class="font-bold">Also message tenants added earlier</span><br><span class="text-xs text-ink-900/50">Every day at 1:15 PM a batch of tenants who are living in a PG now (active or on notice) get the message, until all have had it. Needs "Message new tenants" ticked too.</span></span>
    </label>
    <label class="block text-sm">
        <span class="font-bold">Tenants per day</span>
        <span class="block text-xs text-ink-900/50 mb-1">Keeps WhatsApp happy. With {{ $tenantsPending }} still to go, this takes about {{ $tenantBatch > 0 ? ceil($tenantsPending / $tenantBatch) : 0 }} day(s).</span>
        <input name="tenant_batch" type="number" min="1" max="2000" value="{{ old('tenant_batch', $tenantBatch) }}" class="w-32 px-3 py-2 rounded-lg border border-ink-200">
    </label>
    <button class="px-5 py-2.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold text-sm">Save</button>
</form>

@endsection
