@props(['config', 'inputs' => []])

<form method="POST" action="{{ $config['action'] }}" novalidate
      class="wa-account-form" data-wa-account-form
      hx-post="{{ $config['action'] }}"
      hx-target="closest [data-wa-form-container]"
      hx-select="[data-wa-form-container]"
      hx-swap="outerHTML"
      hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
      hx-on::before-swap="if(event.detail.xhr.status === 204) event.preventDefault();"
      hx-indicator="this">
    @csrf
    @if (strtoupper($config['method'] ?? 'POST') !== 'POST')
        @method($config['method'])
    @endif
    <div class="alert alert-danger wa-form-feedback" role="alert" data-wa-form-feedback hidden></div>
    
    @foreach($inputs as $input)
        <x-input-group 
            :id="$input['id']"
            :name="$input['name'] ?? $input['id']"
            :type="$input['type'] ?? 'text'"
            :label="$input['label']"
            :value="$input['value'] ?? ''"
            :required="$input['required'] ?? false"
            :autofocus="$input['autofocus'] ?? false"
            :autocomplete="$input['autocomplete'] ?? null"
        />
    @endforeach

    {{ $slot }}
</form>
