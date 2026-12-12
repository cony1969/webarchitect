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
    
    <!-- Transparentná sivá ikona nanútená priamo cez kód (obchádza cache aj SFTP nahrávanie) -->
    <link rel="icon" type="image/png" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAMAAABEpIrGAAAABGdBTUEAALGPC/xhBQAAAAFzUkdCAK7OHOkAAAAnUExURf///8HBwcXFxcbGxsfHx8jIyMnJycrKysvLy8zMzM3Nzc7Ozs/Pz0wS0pIAAAAMdFJOUwA3gInC09Xi6u3v9v3gXgMAAAHYSURBVDjLpZPZkoMgEEXHzbAWh0RAn///wwVbY6YyZSpXreSh6HPh9gGo1v6PAnB9AL6P8w6glA5gXGv9D8bBWhjAOOZgHMo4WA1HMI7t6ZqmXf07A1wD9mC1e8g9wD2A+WDuPWeBfWwD3AKeC+w9pM65gOfCfWDvIXWuOecC9pT7V9g9wDlM6gGeC96/ZPcAt3NuN8Z19SfZPcDn8vU9B9g7nDuMcV0uYPdA97Vd/Y17wDvgvFwNxtXf7h5yV3/fFex7wPu6fXmBfQ90T3tWwN6B7p9X7XvInWvgfV3N7XvIO9W8Z8w71bwnWb9jL+v3Sda36+bYp9m7Nfbe1X8x79vs7dr2v2b3SdawY9fullbdfzf7H7T7HmrPtnvNme6+adfeaddfed6f5b9b/Zu950Z67vWfeOePOnPeOdOeceeecee+Z9eeesfefe++f3vPne++Me+/Meceddfeedee+eedeee++eedecffeee9f3vPne++Me+/M+886be+Z86bcedecdfeedee+f+88be+cffeedecffeddeeeee3vPnfWfZP1J1veTdXPeS9Y9WfeSdc+Y86f3jHnPmHPOnHfO6XPe96Z9zp6T96Y579v6tG6OOWvO+7Y6b86eN+3Zem/OOXPeOadPed/W617W/6R57+3T9WkdczrnfU7m/K9vWp9v68fV+vG+VutzNfP6/gEXvA65e8+X9QAAAABJRU5ErkJggg==">
    <link rel="stylesheet" href="{{ asset('css/fontawesome-solid.min.css') }}">

    <!-- Stabilné, oficiálne načítanie AlpineJS a HTMX -->
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script src="{{ asset('js/htmx.min.js') }}"></script>    
    <!-- Bootstrap 5 CSS & JS -->
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>

    <script src="{{ asset('js/workspace.js').'?v='.filemtime(public_path('js/workspace.js')) }}"></script>
    <x-ui.styles />
    <x-cookie-assets />
<script defer src="{{ asset('js/filter-navigation.js') }}?v={{ filemtime(public_path('js/filter-navigation.js')) }}"></script>
</head>
<body class="wa-cookie-workspace">

    <div class="wa-cookie-workspace-content">
        <x-dynamic-component :component="'layouts.themes.' . ($uiApp['layout'] ?? 'sidebar')">
            {{ $slot }}
        </x-dynamic-component>
    </div>
    
    <!-- GLOBÁLNY BOOTSTRAP MODAL CEZ EXISTUJÚCI KOMPONENT (NA KONCI BODY) -->
    <div id="engine-global-modal-wrapper" x-data="{
        show: false,
        title: '',
        value: '',
        callbackEvent: '',
        field: {label: 'Názov položky', max: 120},
        error: '',

        init() {
            window.addEventListener('open-engine-modal', (e) => {
                this.title = e.detail.title;
                this.callbackEvent = e.detail.callback;
                this.value = e.detail.value || '';
                this.field = e.detail.field || {label: 'Názov položky', max: 120};
                this.error = '';
                this.returnFocus = document.activeElement;
                this.show = true;
                setTimeout(() => this.$refs.modalInput.focus(), 100);
            });
        },
        submit() {
            if (!this.value.trim() || this.value.trim().length > this.field.max) {
                this.error = 'Vyplňte názov, najviac ' + this.field.max + ' znakov.';
                return;
            }
            window.dispatchEvent(new CustomEvent(this.callbackEvent, { detail: { value: this.value.trim() } }));
            this.show = false;
        }
    }">
        <x-ui.modal ::title="title" ::show="show" submit="submit()">
            <div class="form-group">
                <label for="engine-item-name" x-text="field.label" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #8a94ad; margin-bottom: 8px; display: inline-block; font-weight: 600;">Názov položky</label>
                <input id="engine-item-name" type="text" class="form-control" :maxlength="field.max" style="background: #2a2e3d; border: 1px solid #4e566d; color: #fff; font-size: 13px; padding: 8px 12px; border-radius: 4px;" x-model="value" @keydown.enter="submit()" x-ref="modalInput">
                <p x-show="error" x-text="error" class="alert alert-danger mt-2" role="alert"></p>
            </div>
        </x-ui.modal>
    </div>

    <div id="workspace-status" class="alert alert-danger alert-dismissible" role="alert" hidden>
        <span data-status-message></span>
        <button type="button" class="btn-close" aria-label="Zavrieť oznámenie" onclick="this.closest('[role=alert]').hidden = true"></button>
    </div>
    <x-cookie-footer :fixed="true" />
    <x-cookie-notice />
</body>
</html>
