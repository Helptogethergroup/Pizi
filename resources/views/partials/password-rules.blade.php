{{--
    The rules for a new password, ticked off while the person types. Must match App\Support\StrongPassword.
    $input: CSS selector of the password field (default [name="password"]), looked up in the same form first.
--}}
@php
    $pwRulesId = 'pw-rules-' . \Illuminate\Support\Str::random(8);
    $pwRulesInput = $input ?? '[name="password"]';
@endphp
<ul id="{{ $pwRulesId }}" style="list-style:none;margin:6px 0 0;padding:0;font-size:12px;line-height:1.7;color:#8a8170">
    <li data-rule="len"><span aria-hidden="true">○</span> At least 8 characters</li>
    <li data-rule="upper"><span aria-hidden="true">○</span> One capital letter (A-Z)</li>
    <li data-rule="lower"><span aria-hidden="true">○</span> One small letter (a-z)</li>
    <li data-rule="num"><span aria-hidden="true">○</span> One number (0-9)</li>
    <li data-rule="sym"><span aria-hidden="true">○</span> One special character, like @ # $ ! &amp; *</li>
</ul>
<script>
(function () {
    var box = document.getElementById(@json($pwRulesId));
    var selector = @json($pwRulesInput);
    var form = box.closest('form');
    var input = (form && form.querySelector(selector)) || document.querySelector(selector);
    if (!input) return;
    var tests = {
        len: function (v) { return v.length >= 8; },
        upper: function (v) { return /[A-Z]/.test(v); },
        lower: function (v) { return /[a-z]/.test(v); },
        num: function (v) { return /[0-9]/.test(v); },
        sym: function (v) { return /[^A-Za-z0-9\s]/.test(v); }
    };
    function paint() {
        var v = input.value, all = true;
        box.querySelectorAll('li').forEach(function (li) {
            var ok = tests[li.getAttribute('data-rule')](v);
            li.style.color = ok ? '#15803d' : '#8a8170';
            li.firstElementChild.textContent = ok ? '✓' : '○';
            all = all && ok;
        });
        // the browser will not send the form until every rule is met
        input.setCustomValidity(v === '' || all ? '' : 'Please meet all the password rules shown below the field.');
    }
    input.addEventListener('input', paint);
    paint();
})();
</script>
