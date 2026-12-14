{{-- Add Tenant: checks the form before it is sent, shows the problem under each field, moves the cursor to the first
     wrong field, and (after a server error) puts back everything the owner had typed. --}}
<style>
    .pz-err { color: #e11d48; font-size: .8rem; font-weight: 600; margin-top: .3rem; display: flex; gap: .35rem; align-items: flex-start; }
    .pz-bad { border-color: #f43f5e !important; box-shadow: 0 0 0 3px rgba(244, 63, 94, .15); }
    @keyframes pzShake { 0%, 100% { transform: translateX(0) } 25% { transform: translateX(-5px) } 75% { transform: translateX(5px) } }
    .pz-shake { animation: pzShake .25s ease-in-out 2; }
    @media (prefers-reduced-motion: reduce) { .pz-shake { animation: none; } }
</style>
<script>
(function () {
    const form = document.getElementById('tenantForm');
    if (!form) return;
    form.setAttribute('novalidate', '');

    const OLD = @json(old());
    const SERVER = @json($errors->messages());

    const banner = document.createElement('div');
    banner.id = 'formProblems';
    banner.className = 'hidden mb-5 p-4 rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 text-sm';
    banner.setAttribute('role', 'alert');
    form.parentNode.insertBefore(banner, form);

    const $ = (n) => form.elements[n] instanceof RadioNodeList ? form.elements[n][0] : form.elements[n];
    const val = (n) => ($(n)?.value ?? '').trim();
    const visible = (el) => !!el && el.offsetParent !== null;
    const num = (n) => parseFloat(val(n));

    // where the message goes for fields that are not a plain input
    function anchorFor(name, el) {
        if (name === 'tenant_photo') return document.getElementById('photoBox');
        if (name === 'police_document') return el;
        if (name === 'tenant_signature' || name === 'owner_signature') return document.getElementById('signatureBox');
        return el;
    }
    function clearOne(el) {
        if (!el) return;
        el.classList.remove('pz-bad');
        const next = el.nextElementSibling;
        if (next && next.classList.contains('pz-err')) next.remove();
    }
    function mark(name, msg) {
        const el = $(name);
        const target = anchorFor(name, el) || el;
        if (!target) return null;
        clearOne(target);
        target.classList.add('pz-bad');
        const p = document.createElement('p');
        p.className = 'pz-err';
        p.innerHTML = '<i class="fa-solid fa-circle-exclamation" style="margin-top:2px"></i><span></span>';
        p.lastElementChild.textContent = msg;
        target.insertAdjacentElement('afterend', p);
        target.dataset.pzName = name;
        return { name, el, target, msg };
    }
    function clearAll() {
        form.querySelectorAll('.pz-err').forEach(p => p.remove());
        form.querySelectorAll('.pz-bad').forEach(e => e.classList.remove('pz-bad'));
        banner.classList.add('hidden'); banner.innerHTML = '';
    }

    const labels = { property_id: 'PG', name: 'Name', phone: 'Phone', monthly_rent: 'Monthly rent', move_in_date: 'Move-in date',
        security_deposit: 'Security deposit', security_deposit_paid: 'Deposit paid', advance_rent_amount: 'Advance amount',
        advance_rent_collected: 'Advance paid', notice_days: 'Notice days', email: 'Email', dob: 'Date of birth', pincode: 'Pincode', emergency_phone: 'Emergency phone',
        police_document: 'Police document', tenant_photo: 'Photo', tenant_signature: 'Tenant signature', owner_signature: 'Owner signature' };

    function showProblems(list, extraNote) {
        if (!list.length) return;
        banner.innerHTML = '<div class="font-bold mb-1"><i class="fa-solid fa-triangle-exclamation fa-fw"></i> ' +
            (list.length === 1 ? 'One thing needs your attention' : list.length + ' things need your attention') + '</div>' +
            '<ul class="list-disc pl-5 space-y-0.5"></ul>' + (extraNote ? '<p class="mt-2 text-xs text-rose-700"></p>' : '');
        const ul = banner.querySelector('ul');
        list.forEach(function (p) {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = '#'; a.className = 'underline font-semibold';
            a.textContent = (labels[p.name] || p.name) + ': ';
            a.addEventListener('click', function (e) { e.preventDefault(); goTo(p); });
            li.appendChild(a); li.appendChild(document.createTextNode(p.msg)); ul.appendChild(li);
        });
        if (extraNote) banner.querySelector('p').textContent = extraNote;
        banner.classList.remove('hidden');
    }
    function goTo(p) {
        const t = p.target || p.el;
        if (!t) return;
        t.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const focusEl = (p.el && typeof p.el.focus === 'function') ? p.el : t.querySelector('input,select,textarea,button');
        setTimeout(function () { if (focusEl) focusEl.focus({ preventScroll: true }); t.classList.add('pz-shake'); setTimeout(() => t.classList.remove('pz-shake'), 600); }, 350);
    }

    const phoneOk = (s) => /^(?:\+?91|0)?[6-9]\d{9}$/.test(s.replace(/[\s-]/g, ''));

    function check() {
        const out = [];
        const bad = (name, msg) => { const m = mark(name, msg); if (m) out.push(m); };

        if (!val('property_id')) bad('property_id', 'Select the PG this tenant is moving into.');
        if (val('name').length < 2) bad('name', "Enter the tenant's full name.");
        if (!val('phone')) bad('phone', 'Enter the tenant\'s mobile number.');
        else if (!phoneOk(val('phone'))) bad('phone', 'Enter a valid 10-digit mobile number (it starts with 6, 7, 8 or 9).');
        if (!(num('monthly_rent') > 0)) bad('monthly_rent', 'Enter the monthly rent (more than 0).');
        if (!val('move_in_date')) bad('move_in_date', 'Pick the move-in date.');

        const withDeposit = document.querySelector('.deposit-mode:checked')?.value !== 'without';
        if (withDeposit && visible($('security_deposit'))) {
            if (!(num('security_deposit') > 0)) bad('security_deposit', 'Enter the security deposit amount, or choose "Without security".');
            else if (num('security_deposit_paid') > num('security_deposit')) bad('security_deposit_paid', 'Paid amount cannot be more than the deposit.');
        }
        if (document.querySelector('.advance-mode:checked')?.value === 'with' && visible($('advance_rent_amount'))) {
            if (!(num('advance_rent_amount') > 0)) bad('advance_rent_amount', 'Enter the advance rent amount, or choose "Without advance".');
            else if (num('advance_rent_collected') > num('advance_rent_amount')) bad('advance_rent_collected', 'Paid amount cannot be more than the advance.');
        }

        if (document.querySelector('.notice-mode:checked')?.value === 'with' && val('notice_unit') === 'days' && visible($('notice_days'))) {
            const d = num('notice_days');
            if (!(d >= 1 && d <= 365) || !Number.isInteger(d)) bad('notice_days', 'Enter the notice in whole days (1 to 365), or pick months.');
        }

        if (val('email') && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val('email'))) bad('email', 'Enter a valid email like name@example.com.');
        if (val('dob') && val('dob') > new Date().toISOString().slice(0, 10)) bad('dob', 'Date of birth cannot be in the future.');
        if (val('pincode') && !/^\d{6}$/.test(val('pincode'))) bad('pincode', 'Pincode must be 6 digits.');
        if (val('emergency_phone') && !phoneOk(val('emergency_phone'))) bad('emergency_phone', 'Enter a valid 10-digit mobile number.');

        const pf = $('police_document');
        if (document.querySelector('input[name="police_verification"]:checked')?.value === 'yes' && pf && !pf.files.length) bad('police_document', 'Upload the police verification document, or choose "No, it is still pending".');

        // keep the order of the page, so the first problem is the top-most one
        out.sort((a, b) => (a.target.compareDocumentPosition(b.target) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1);
        return out;
    }

    form.addEventListener('submit', function (e) {
        clearAll();
        const problems = check();
        if (problems.length) {
            e.preventDefault();
            showProblems(problems);
            banner.scrollIntoView({ behavior: 'smooth', block: 'start' });
            goTo(problems[0]);
            return;
        }
        const btn = form.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = 'Creating tenant…'; btn.classList.add('opacity-70'); }
    });
    window.addEventListener('pageshow', function () {
        const btn = form.querySelector('button[type="submit"]');
        if (btn && btn.dataset.label) { btn.disabled = false; btn.textContent = btn.dataset.label; btn.classList.remove('opacity-70'); }
    });
    // a problem goes away as soon as the owner fixes that field
    form.addEventListener('input', function (e) { const t = e.target; if (t.classList && t.classList.contains('pz-bad')) clearOne(t); });
    form.addEventListener('change', function (e) { const t = e.target; if (t.classList && t.classList.contains('pz-bad')) clearOne(t); });

    // ---- after a server error: put back what was typed ----
    function restore() {
        const keys = Object.keys(OLD).filter(k => k !== '_token' && k !== '_method');
        if (!keys.length) return;
        const fire = (el, t) => el.dispatchEvent(new Event(t, { bubbles: true }));
        const pick = (k) => form.elements[k];
        // radios first (they open and close parts of the form), then the rest
        keys.forEach(function (k) {
            const f = pick(k); if (!f || !(f instanceof RadioNodeList)) return;
            Array.from(f).forEach(r => { if (r.type === 'radio' && r.value === String(OLD[k])) { r.checked = true; fire(r, 'change'); } });
        });
        const manual = (OLD.room_number || OLD.bed_number) && !OLD.bed_id;
        if (manual) document.getElementById('manualEntryToggle')?.click();
        keys.forEach(function (k) {
            const f = pick(k); if (!f || f instanceof RadioNodeList) return;
            if (f.type === 'file' || k === 'bed_id' || k === 'property_id' || k === 'monthly_rent') return;
            if (f.type === 'checkbox') { f.checked = !!OLD[k] && OLD[k] !== '0'; fire(f, 'change'); return; }
            f.value = OLD[k] ?? ''; fire(f, 'input'); fire(f, 'change');
        });
        // the property loads its beds from the server, so the bed and the rent go back after that
        const prop = pick('property_id');
        if (prop && OLD.property_id) { prop.value = OLD.property_id; fire(prop, 'change'); }
        const bed = pick('bed_id');
        let tries = 0;
        const timer = setInterval(function () {
            tries++;
            const ready = !OLD.bed_id || (bed && !bed.disabled && Array.from(bed.options).some(o => o.value === String(OLD.bed_id)));
            if (ready || tries > 30) {
                clearInterval(timer);
                if (OLD.bed_id && bed) { bed.value = OLD.bed_id; fire(bed, 'change'); }
                if (OLD.monthly_rent !== undefined) { const r = pick('monthly_rent'); r.value = OLD.monthly_rent; fire(r, 'input'); }
            }
        }, 150);
        // hand-drawn signatures come back on their pads
        ['tenant', 'owner'].forEach(function (who) {
            const data = OLD[who + '_signature']; const c = document.querySelector('.sig-pad[data-for="' + who + '"]');
            if (!data || !c) return;
            const img = new Image();
            img.onload = function () { const b = c.getBoundingClientRect(); c.getContext('2d').drawImage(img, 0, 0, b.width, b.height); };
            img.src = data;
            const hint = document.querySelector('.sig-hint[data-for="' + who + '"]'); if (hint) hint.textContent = 'Signed ✓';
        });
    }

    // ---- the server said something is wrong: show it under the field and go there ----
    function showServerErrors() {
        const names = Object.keys(SERVER);
        if (!names.length) return;
        const list = [];
        names.forEach(function (n) {
            const m = mark(n, SERVER[n][0]);
            if (m) list.push(m); else list.push({ name: n, el: null, target: null, msg: SERVER[n][0] });
        });
        const placed = list.filter(p => p.target);
        placed.sort((a, b) => (a.target.compareDocumentPosition(b.target) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1);
        showProblems(placed.concat(list.filter(p => !p.target)),
            (OLD.photo_mode !== undefined || OLD.tenant_signature || OLD.owner_signature || true) ? 'Everything you typed is still here. If you had added a photo or a police document, please add it again.' : '');
        if (placed.length) setTimeout(() => goTo(placed[0]), 600);
        else banner.scrollIntoView({ block: 'start' });
    }

    restore();
    showServerErrors();
})();
</script>
