@php
    // Načítanie všetkých nastavení používateľa z tabuľky user_settings
    $userSettings = \DB::table('user_settings')
        ->where('user_id', auth()->id())
        ->pluck('value', 'name')
        ->toArray();

    // Vytiahnutie rozmerov s fallbackom na predvolené hodnoty
    $blockTopHeight = $userSettings['sidebar_block_top'] ?? 300;
    $blockMiddleHeight = $userSettings['sidebar_block_middle'] ?? 300;

    $profileConfig = [
        'action' => route('profile.update'),
        'method' => 'PATCH',
        'target' => '#profile-form-container',
        'swap' => 'innerHTML'
    ];

    $profileInputs = [
        [
            'id' => 'profile_name',
            'name' => 'name',
            'type' => 'text',
            'label' => 'Meno / Prezývka',
            'value' => auth()->user()->name,
            'required' => true,
        ],
        [
            'id' => 'profile_email',
            'name' => 'email',
            'type' => 'email',
            'label' => 'E-mailová adresa',
            'value' => auth()->user()->email,
            'required' => true,
        ]
    ];
@endphp

<!-- Použijeme čisté HTML namiesto x-guest-layout -->
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Môj profil – Web Architect</title>
    <!-- Načítanie rovnakého CSS (napr. Tailwind/Bootstrap), aké používa celá aplikácia -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('js/htmx.min.js') }}"></script>
    <style>
        /* Skrytie scrollbaru, ak nie je potrebný */
        body { margin: 0; padding: 0; background: transparent !important; }
    </style>
    <x-cookie-assets />
</head>
<body>
    <div style="display: flex; align-items: center; justify-content: center; min-height: 100vh; font-family: 'Figtree', sans-serif; box-sizing: border-box; padding: 20px;">
        <div style="background: #1e222d; padding: 40px; border-radius: 10px; border: 1px solid #2d3446; box-shadow: 0 12px 32px rgba(0,0,0,0.5); max-width: 450px; width: 100%; box-sizing: border-box;">
            
            <x-form-header title="Nastavenia profilu" subtitle="Aktualizuj svoje osobné údaje v CMS" />

            <div id="profile-form-container" style="width: 100%;">
                @if (session('status') === 'profile-updated')
                    <div style="color: #10b981; font-size: 14px; margin-bottom: 16px; font-weight: 500;">
                        Zmeny boli úspešne uložené.
                    </div>
                @endif
                @if (session('status') === 'layout-reset')
                    <div style="color: #10b981; font-size: 14px; margin-bottom: 16px; font-weight: 500;">
                        Rozloženie panelov bolo obnovené na predvolené hodnoty.
                    </div>
                @endif
                <x-htmx-form :config="$profileConfig" :inputs="$profileInputs">
                    <div style="margin-top: 25px;">
                        <x-form-button>Uložiť zmeny</x-form-button>
                    </div>
                </x-htmx-form>

                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #2d3446;">
                    <h4 style="color: #ffffff; font-size: 14px; font-weight: 600; margin: 0 0 5px 0;">Rozloženie prostredia</h4>
                    <p style="color: #7885a0; font-size: 12px; margin: 0 0 15px 0;">Ak máš rozhádzané šírky a výšky bočných panelov, môžeš ich vrátiť na pôvodné hodnoty.</p>
                    
                    <form method="POST" action="{{ route('profile.reset-layout') }}">
                        @csrf
                        <button type="submit"                             style="padding: 10px 16px; background-color: #2a2e3d; color: #ff4d4d; border: 1px solid #2d3446; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer; transition: background 0.2s;"
                            onmouseover="this.style.background='#343a4c'" 
                            onmouseout="this.style.background='#2a2e3d'">
                        Obnoviť predvolené rozmery panelov
                    </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <x-cookie-footer />
    <x-cookie-notice />
</body>
</html>
