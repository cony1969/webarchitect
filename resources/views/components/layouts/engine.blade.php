@php
    $baseDir = config_path('ui');
    
    $uiApp = file_exists("{$baseDir}/app.json") ? json_decode(file_get_contents("{$baseDir}/app.json"), true) : [];
    $layoutName = $uiApp['layout'] ?? 'sidebar';
    $uiLayout = file_exists("{$baseDir}/layouts/{$layoutName}.json") ? json_decode(file_get_contents("{$baseDir}/layouts/{$layoutName}.json"), true) : [];
    
    $menuPath = "{$baseDir}/menu.json";
    $uiTopMenu = file_exists($menuPath) ? json_decode(file_get_contents($menuPath), true) : [];

    // Načítanie užívateľských nastavení z DB pre prípadný fallback alebo kontrolu na ploche
    $userSettings = [];
    if (auth()->check()) {
        $userSettings = \DB::table('user_settings')
            ->where('user_id', auth()->id())
            ->pluck('value', 'name')
            ->toArray();
    }

    view()->share('app', $uiApp);
    view()->share('layout', $uiLayout);
    view()->share('topMenu', $uiTopMenu['menu_items'] ?? []);
@endphp
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $uiApp['appName'] ?? 'Web Architect' }} - Engine</title>
    <x-ui.favicon />
    <link rel="stylesheet" href="{{ asset('assets/libs/fontawesome/css/all.min.css') }}">

    <script>window.waSessionTabsConfig = @js(['tabs' => session('wa.tabs.'.auth()->id(), []), 'csrf' => csrf_token()]);</script>
    <script defer src="{{ asset('js/session-tabs.js') }}?v=20261029-session1"></script>
    <script>window.waCssPseudos = @js(json_decode(file_get_contents(resource_path('data/css-pseudos.json')), true));</script>
    <script>window.waComponentPropertyConfig = @js(app(\App\Services\Cms\ComponentPropertyCatalog::class)->data());</script>
    <script>window.waProjectEditorConfig = @js(array_merge(config('domain-editor'), ['csrf' => csrf_token()]));</script>
    <link rel="stylesheet" href="{{ asset('assets/libs/select2/css/select2.min.css') }}">
    <script defer src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script defer src="{{ asset('assets/libs/select2/js/select2.full.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/libs/spectrum-colorpicker2/spectrum.min.css') }}">
    <script defer src="{{ asset('assets/libs/spectrum-colorpicker2/spectrum.min.js') }}"></script>
    <script defer src="{{ asset('js/color-picker.js') }}?v=20261114-color-anchor1"></script>
    <script defer src="{{ asset('js/project-editor.js') }}?v=20261114-builder1"></script>
    <script defer src="{{ asset('js/site-import.js') }}?v=20261028-css-select2"></script>
    <script defer src="{{ asset('assets/libs/ace/ace.js') }}"></script>
    <script defer src="{{ asset('assets/libs/ace/mode-json.js') }}"></script>
    <script defer src="{{ asset('assets/libs/ace/theme-tomorrow_night.js') }}"></script>
    <script defer src="{{ asset('js/pseudo-styles.js') }}?v=20261028-pseudo2"></script>
    <script defer src="{{ asset('js/designer-select.js') }}?v=20261031-selection-clone1"></script>
    <script defer src="{{ asset('js/designer-tools.js') }}?v=20261114-object-properties1"></script>
    <link rel="stylesheet" href="{{ asset('css/designer.css') }}?v=20261101-full-height1">
    <script defer src="{{ asset('js/component-controls.js') }}?v=20261114-sidebar2"></script>
    <script defer src="{{ asset('js/box-model.js') }}?v=20261114-object-properties1"></script>
    <script defer src="{{ asset('js/alignment-controls.js') }}?v=20261028-pseudo2"></script>
    <script defer src="{{ asset('js/component-selection.js') }}?v=20261031-selection-clone1"></script>
    <script defer src="{{ asset('js/component-bulk.js') }}?v=20261031-selection-clone1"></script>
    <script defer src="{{ asset('js/component-menu.js') }}?v=20261031-selection-clone1"></script>
    <script defer src="{{ asset('js/component-editor.js') }}?v=20261114-color-swatches1"></script>
    <script defer src="{{ asset('js/layout-editor.js') }}?v=20261114-layout-variants1"></script>
    <script defer src="{{ asset('js/page-preview.js') }}?v=20261114-page-layout-selection2"></script>
    <!-- Stabilné, oficiálne načítanie AlpineJS a HTMX -->
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script src="{{ asset('js/htmx.min.js') }}"></script>    
    <!-- Bootstrap 5 CSS & JS -->
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>

    <x-ui.styles />
    <x-ui.theme />
    <x-account-form-assets />
    <link rel="stylesheet" href="{{ asset('css/project-editor.css') }}?v=20261029-starters3">
    <link rel="stylesheet" href="{{ asset('css/page-builder.css') }}?v=20261114-sidebar1">
    <x-cookies.assets />
<script defer src="{{ asset('js/filter-navigation.js') }}?v={{ filemtime(public_path('js/filter-navigation.js')) }}"></script>
</head>
<body>
    <div class="wa-project-message is-error m-2" role="alert" x-data="{ message: '' }" @wa-session-tabs-status.window="message = $event.detail.message" x-show="message" x-cloak>
        <span x-text="message"></span> <button type="button" @click="window.waSessionTabs.retry()">Skúsiť znova</button>
    </div>

    {{-- Globálna príprava dát pre asynchrónny Blade / HTMX komponent profilu --}}
    @if(auth()->check())
        <template id="html-profile-tab-template">
            <div style="background: var(--wa-surface-base); padding: 30px; border-radius: 8px; border: 1px solid var(--wa-border); max-width: 500px; width: 100%; box-sizing: border-box; margin: 20px auto; font-family: 'Figtree', sans-serif;">
                <x-form-header title="Nastavenia profilu" subtitle="Aktualizuj svoje osobné údaje v CMS" />
                <x-profile-form :user="auth()->user()" />
                <x-ui.sidebar-reset />
            </div>
        </template>
    @endif

    <x-dynamic-component :component="'layouts.themes.' . ($uiApp['layout'] ?? 'sidebar')">
        {{ $slot }}
    </x-dynamic-component>
    
    <!-- GLOBÁLNY BOOTSTRAP MODAL CEZ EXISTUJÚCI KOMPONENT (NA KONCI BODY) -->
    <div id="engine-global-modal-wrapper" x-data="{
        show: false,
        title: '',
        value: '',
        callbackEvent: '',

        init() {
            window.addEventListener('open-engine-modal', (e) => {
                this.title = e.detail.title;
                this.callbackEvent = e.detail.callback;
                this.value = '';
                this.show = true;
                setTimeout(() => this.$refs.modalInput.focus(), 100);
            });
        },
        submit() {
            if (!this.value.trim()) return;
            window.dispatchEvent(new CustomEvent(this.callbackEvent, { detail: { value: this.value } }));
            this.show = false;
        }
    }">
        <x-ui.modal ::title="title" ::show="show" submit="submit()">
            <div class="form-group">
                <label style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #8a94ad; margin-bottom: 8px; display: inline-block; font-weight: 600;">Názov položky</label>
                <input type="text" class="form-control" style="background: var(--wa-surface-raised); border: 1px solid var(--wa-border-strong); color: #fff; font-size: 13px; padding: 8px 12px; border-radius: 4px;" x-model="value" @keydown.enter="submit()" x-ref="modalInput">
            </div>
        </x-ui.modal>
    </div>

    <x-cookies.footer />
    <x-cookies.notice />
</body>
</html>
