<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        {{ __('Zadajte svoju e-mailovú adresu. Pošleme vám odkaz, cez ktorý si nastavíte nové heslo.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form novalidate method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('E-mailová adresa')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Odoslať odkaz na obnovu hesla') }}
            </x-primary-button>
        </div>
    </form>
    <x-form-link :href="route('login')" center muted>Späť na prihlásenie</x-form-link>
</x-guest-layout>
