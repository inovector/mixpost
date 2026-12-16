@php
    $savedAppearance = \Illuminate\Support\Facades\Auth::guard(config('mixpost.auth_guard'))->check()
        ? \Inovector\Mixpost\Facades\Settings::get('appearance')
        : null;
@endphp
{{-- Runs before the stylesheets so the first paint is already in the right appearance. Once signed
     in, the appearance comes from the settings. The sign-in pages use the one this browser last
     saw. `system` follows the device and keeps following it while the page is open. --}}
<script>
    (function () {
        var root = document.documentElement;
        var storageKey = 'mixpost-appearance';
        var appearances = ['light', 'dark', 'system'];
        var preference = @json($savedAppearance);

        try {
            if (preference) {
                localStorage.setItem(storageKey, preference);
            } else {
                preference = localStorage.getItem(storageKey);
            }
        } catch (error) {}

        if (appearances.indexOf(preference) === -1) {
            preference = 'light';
        }

        var systemDark = window.matchMedia('(prefers-color-scheme: dark)');

        var apply = function () {
            var current = root.getAttribute('data-appearance-preference');

            if (current !== 'system') {
                root.setAttribute('data-appearance', current);
                return;
            }

            root.setAttribute('data-appearance', systemDark.matches ? 'dark' : 'light');
        };

        root.setAttribute('data-appearance-preference', preference);
        apply();

        systemDark.addEventListener('change', apply);
    })();
</script>
