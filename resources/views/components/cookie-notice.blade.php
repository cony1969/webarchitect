@php($cookieLocale = request()->query('lang') === 'en' ? 'en' : 'sk')
<section class="wa-cookie-notice" lang="{{ $cookieLocale }}" role="region" aria-labelledby="wa-cookie-title" data-cookie-notice hidden>
    <div class="wa-cookie-content">
        <h2 id="wa-cookie-title" tabindex="-1">{{ __('cookies.title', [], $cookieLocale) }}</h2>
        <p>{{ __('cookies.summary', [], $cookieLocale) }}</p>
        <a href="{{ route('cookies', ['lang' => $cookieLocale]) }}">{{ __('cookies.details', [], $cookieLocale) }}</a>
    </div>
    <button type="button" class="btn btn-primary" data-cookie-acknowledge>{{ __('cookies.acknowledge', [], $cookieLocale) }}</button>
</section>
<noscript><p class="wa-cookie-noscript" lang="{{ $cookieLocale }}">{{ __('cookies.no_script', [], $cookieLocale) }} <a href="{{ route('cookies', ['lang' => $cookieLocale]) }}">{{ __('cookies.details', [], $cookieLocale) }}</a></p></noscript>
