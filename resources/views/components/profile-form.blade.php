@props(['user'])
@php
    $config = ['action' => route('profile.update'), 'method' => 'PATCH'];
    $inputs = [
        ['id' => 'profile_name', 'name' => 'name', 'label' => 'Meno / Prezývka', 'value' => old('name', $user->name), 'required' => true, 'autocomplete' => 'name'],
        ['id' => 'profile_email', 'name' => 'email', 'type' => 'email', 'label' => 'E-mailová adresa', 'value' => old('email', $user->email), 'required' => true, 'autocomplete' => 'email'],
    ];
@endphp
<div data-wa-form-container style="width: 100%;">
    @if (session('status') === 'profile-updated')
        <p class="alert alert-success" role="status" style="color: #10b981;">Zmeny boli úspešne uložené.</p>
    @endif
    @if (session('status') === 'layout-reset')
        <p role="status">Rozloženie panelov bolo obnovené na predvolené hodnoty.</p>
    @endif
    <x-htmx-form :config="$config" :inputs="$inputs">
        <x-form-button>Uložiť zmeny</x-form-button>
    </x-htmx-form>
</div>
