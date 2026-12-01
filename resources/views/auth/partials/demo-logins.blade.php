{{--
    Sample logins (testing only). Shown when DEMO_LOGINS=true. Fills the form next to it;
    admin rows switch the form to the admin sign-in. $only limits the groups, $form is the form's id.
--}}
@if(\App\Support\DemoLogins::enabled())
@php $demoGroups = \App\Support\DemoLogins::panel($only ?? null); @endphp
<div class="mt-6 rounded-2xl border border-dashed border-amber-300 bg-amber-50/70 p-3.5 text-left" data-demo-logins data-form="{{ $form }}">
    <button type="button" class="flex w-full items-center gap-2.5 text-left" data-demo-toggle aria-expanded="false" aria-controls="demo-login-list">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-amber-200 text-amber-900">
            <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><path d="M16 4.5a3 3 0 0 1 0 6"/><path d="M18 14.2c1.6.6 2.6 2.1 2.9 4.8"/></svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-amber-950">Use a sample login</span>
            <span class="block text-xs text-amber-900/80">Testing only. Pick an account to fill the form.</span>
        </span>
        <svg viewBox="0 0 24 24" width="18" height="18" class="shrink-0 text-amber-900 transition-transform" data-demo-chev fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div id="demo-login-list" class="mt-3 space-y-3" hidden>
        @foreach($demoGroups as $g)
            <div>
                <p class="flex items-baseline justify-between gap-2 text-[.68rem] font-extrabold uppercase tracking-[.14em] text-amber-900">{{ $g['label'] }}<span class="font-semibold normal-case tracking-normal text-amber-900/70">{{ $g['hint'] }}</span></p>
                <div class="mt-1.5 grid gap-1.5 sm:grid-cols-2">
                    @foreach($g['accounts'] as $a)
                        <button type="button" class="rounded-xl border border-amber-200 bg-white px-3 py-2 text-left transition hover:border-amber-400 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 aria-pressed:border-emerald-500 aria-pressed:ring-2 aria-pressed:ring-emerald-500/40"
                            data-demo-fill aria-pressed="false"
                            data-email="{{ $a['email'] }}" data-password="{{ \App\Support\DemoLogins::PASSWORD }}" data-name="{{ $a['name'] }}"
                            data-action="{{ $g['key'] === 'admin' ? route('admin.login.submit') : route('login.submit') }}"
                            data-area="{{ $g['key'] === 'admin' ? 'admin' : 'member' }}">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $a['name'] }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $a['note'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
        <p class="text-xs text-amber-900/80">Every sample account uses the password <code class="rounded bg-amber-100 px-1">{{ \App\Support\DemoLogins::PASSWORD }}</code>. Refresh them with <code class="rounded bg-amber-100 px-1">php artisan rg:demo-accounts</code>.</p>
    </div>
</div>
<script>
(() => {
    const box = document.currentScript.previousElementSibling;
    const init = () => {
    const form = document.getElementById(box.dataset.form);
    if (!form) return;
    const email = form.querySelector('input[name=email]');
    const pass = form.querySelector('input[name=password]');
    const submit = form.querySelector('button[type=submit], button:not([type])');
    const home = { action: form.action, label: submit ? submit.textContent : '' };
    const list = box.querySelector('#demo-login-list');
    const toggle = box.querySelector('[data-demo-toggle]');
    let picked = null;

    toggle.addEventListener('click', () => {
        const open = list.hidden;
        list.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        box.querySelector('[data-demo-chev]').style.transform = open ? 'rotate(180deg)' : '';
    });
    const reset = () => {
        picked = null;
        form.action = home.action;
        if (submit) submit.textContent = home.label;
        box.querySelectorAll('[data-demo-fill]').forEach(b => b.setAttribute('aria-pressed', 'false'));
    };
    box.querySelectorAll('[data-demo-fill]').forEach(btn => btn.addEventListener('click', () => {
        reset();
        picked = btn.dataset.email;
        email.value = btn.dataset.email;
        pass.value = btn.dataset.password;
        form.action = btn.dataset.action;
        btn.setAttribute('aria-pressed', 'true');
        if (submit) submit.textContent = (btn.dataset.area === 'admin' ? 'Sign in to admin as ' : 'Sign in as ') + btn.dataset.name;
        submit?.focus({ preventScroll: true });
        submit?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }));
    // typing a different email goes back to the normal sign-in
    email.addEventListener('input', () => { if (picked && email.value !== picked) reset(); });
    };
    // the form can come after this panel, so wait for the page to finish parsing
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init) : init();
})();
</script>
@endif
