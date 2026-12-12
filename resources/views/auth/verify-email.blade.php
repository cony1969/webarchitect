<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        {{ __('Pred pokračovaním overte svoju e-mailovú adresu pomocou odkazu v doručenej správe. Ak správa neprišla, môžete si vyžiadať nový odkaz.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600 dark:text-green-400">
            {{ __('Nový overovací odkaz bol odoslaný na e-mailovú adresu uvedenú pri registrácii.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form novalidate method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Znovu odoslať overovací odkaz') }}
                </x-primary-button>
            </div>
        </form>

        <form novalidate method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                {{ __('Odhlásiť sa') }}
            </button>
        </form>
    </div>
</x-guest-layout>
