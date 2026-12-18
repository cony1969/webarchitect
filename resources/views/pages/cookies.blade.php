@php($cookieLocale = request()->query('lang') === 'en' ? 'en' : 'sk')
<!DOCTYPE html>
<html lang="{{ $cookieLocale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('cookies.title', [], $cookieLocale) }} | Web Architect</title>
    <x-cookie-assets />
</head>
<body class="wa-cookie-policy-page">
    <header class="wa-cookie-policy-header">
        <a href="{{ url('/') }}">Web Architect</a>
        <nav aria-label="Language"><a href="{{ route('cookies', ['lang' => 'sk']) }}" lang="sk" hreflang="sk">Slovenčina</a> · <a href="{{ route('cookies', ['lang' => 'en']) }}" lang="en" hreflang="en">English</a></nav>
    </header>
    <main class="wa-cookie-policy">
        <h1>{{ __('cookies.title', [], $cookieLocale) }}</h1>
        <p><time datetime="{{ config('privacy.updated') }}">{{ __('cookies.updated', [], $cookieLocale) }}</time></p>
        <p>{{ __('cookies.intro', ['site' => config('privacy.site')], $cookieLocale) }}</p>
        <h2>{{ __('cookies.controller', [], $cookieLocale) }}</h2>
        <p>{{ config('privacy.controller') }}, {{ __('cookies.company_id', [], $cookieLocale) }}: {{ config('privacy.company_id') }}<br>{{ config('privacy.address') }}<br>
            {{ __('cookies.contact', [], $cookieLocale) }} <a href="mailto:{{ config('privacy.email') }}">{{ config('privacy.email') }}</a>.</p>
        <p>Helpdesk: <a href="tel:+421556986065">055 698 60 65</a>.</p>
        <h2>{{ __('cookies.necessary', [], $cookieLocale) }}</h2>
        <p>{{ __('cookies.necessary_description', [], $cookieLocale) }}</p>
        <p>{{ __('cookies.basis', [], $cookieLocale) }}</p>
        <div class="wa-cookie-table-wrapper" tabindex="0" role="region" aria-label="{{ __('cookies.necessary', [], $cookieLocale) }}">
            <table class="table">
                <thead><tr><th scope="col">{{ __('cookies.name', [], $cookieLocale) }}</th><th scope="col">{{ __('cookies.purpose', [], $cookieLocale) }}</th><th scope="col">{{ __('cookies.duration', [], $cookieLocale) }}</th></tr></thead>
                <tbody>
                    <tr><th scope="row"><code>{{ config('session.cookie') }}</code><br>cookie</th><td>{{ __('cookies.session', [], $cookieLocale) }}</td><td>{{ __('cookies.'.(config('session.expire_on_close') ? 'browser_session' : 'minutes'), ['minutes' => config('session.lifetime')], $cookieLocale) }}</td></tr>
                    <tr><th scope="row"><code>XSRF-TOKEN</code><br>cookie</th><td>{{ __('cookies.csrf', [], $cookieLocale) }}</td><td>{{ __('cookies.'.(config('session.expire_on_close') ? 'browser_session' : 'minutes'), ['minutes' => config('session.lifetime')], $cookieLocale) }}</td></tr>
                    <tr><th scope="row"><code>{{ auth()->guard('web')->getRecallerName() }}</code><br>cookie</th><td>{{ __('cookies.remember', [], $cookieLocale) }}</td><td>{{ __('cookies.remember_duration', ['days' => config('privacy.remember_days')], $cookieLocale) }}</td></tr>
                    <tr><th scope="row"><code>open_canvas_tabs</code><br><code>active_canvas_tab</code><br>localStorage</th><td>{{ __('cookies.tabs', [], $cookieLocale) }}</td><td>{{ __('cookies.persistent', [], $cookieLocale) }}</td></tr>
                    <tr><th scope="row"><code>warProjectPropertiesActiveTab</code><br>sessionStorage</th><td>{{ __('cookies.properties', [], $cookieLocale) }}</td><td>{{ __('cookies.tab_duration', [], $cookieLocale) }}</td></tr>
                    <tr><th scope="row"><code>webarchitect_cookie_notice</code><br>localStorage</th><td>{{ __('cookies.notice', [], $cookieLocale) }}</td><td>{{ __('cookies.notice_duration', [], $cookieLocale) }}</td></tr>
                </tbody>
            </table>
        </div>
        <h2>{{ __('cookies.external', [], $cookieLocale) }}</h2>
        <p>{{ __('cookies.external_description', [], $cookieLocale) }}</p>
        <h2 id="settings">{{ __('cookies.manage', [], $cookieLocale) }}</h2>
        <p>{{ __('cookies.manage_description', [], $cookieLocale) }}</p>
        <p>{{ __('cookies.browser_controls', [], $cookieLocale) }}</p>
        <a class="btn btn-primary" href="#settings" data-cookie-settings>{{ __('cookies.settings', [], $cookieLocale) }}</a>
        <h2>{{ __('cookies.rights', [], $cookieLocale) }}</h2>
        <p>{{ __('cookies.rights_description', [], $cookieLocale) }} <a href="https://dataprotection.gov.sk/" rel="noopener noreferrer">{{ __('cookies.authority', [], $cookieLocale) }}</a>.</p>
        <p><a href="{{ url('/') }}">{{ __('cookies.home', [], $cookieLocale) }}</a></p>
    </main>
    <x-cookie-footer />
    <x-cookie-notice />
</body>
</html>
