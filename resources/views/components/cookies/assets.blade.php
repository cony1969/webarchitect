@props(['policy' => false])
<link rel="stylesheet" href="{{ asset('assets/fonts/figtree/figtree.css') }}">
@if($policy || auth()->guest())
    <link rel="stylesheet" href="{{ asset('css/cookie-notice.css') }}?v=20261103-1">
@endif
@guest
    <script defer src="{{ asset('js/cookie-notice.js') }}?v=20261103-1"></script>
@endguest
