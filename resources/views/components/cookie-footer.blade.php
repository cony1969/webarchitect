@props(['fixed' => false])
@php($cookieLocale = request()->query('lang') === 'en' ? 'en' : 'sk')
<footer class="wa-cookie-footer {{ $fixed ? 'wa-cookie-footer-fixed' : '' }}" lang="{{ $cookieLocale }}" aria-label="{{ __('cookies.title', [], $cookieLocale) }}" data-cookie-footer>
    <a href="{{ route('cookies', ['lang' => $cookieLocale]) }}">{{ __('cookies.details', [], $cookieLocale) }}</a>
    <a href="{{ route('cookies', ['lang' => $cookieLocale]) }}#settings" data-cookie-settings>{{ __('cookies.settings', [], $cookieLocale) }}</a>
    <span role="status" data-cookie-storage-status hidden>{{ __('cookies.storage_unavailable', [], $cookieLocale) }}</span>
</footer>
