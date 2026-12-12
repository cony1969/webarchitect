@props(['config', 'inputs' => []])

<form method="POST" action="{{ $config['action'] }}" novalidate>
    @if (($config['method'] ?? 'POST') !== 'POST')
        @method($config['method'])
    @endif
    @csrf
    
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
