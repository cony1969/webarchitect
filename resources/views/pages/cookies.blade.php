<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informácie o cookies | Web Architect</title>
    <x-ui.favicon />
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <x-ui.theme />
    <x-cookies.assets :policy="true" />
</head>
<body style="background: var(--wa-surface-deep); font-family: 'Figtree', sans-serif;">
    <main class="wa-cookie-policy">
        <a href="{{ url('/') }}">Späť na hlavnú stránku</a>
        <h1 class="mt-4">Informácie o cookies</h1>
        <p>Web Architect · {{ parse_url(config('app.url'), PHP_URL_HOST) }}<br>Posledná aktualizácia: 14. novembra 2026</p>
        <p>Web Architect je aplikácia na tvorbu a správu webových stránok. Táto informácia sa týka jej úvodnej stránky, prihlásenia a pracovnej plochy na tejto doméne. Nevzťahuje sa automaticky na weby, ktoré v aplikácii navrhujete alebo exportujete.</p>

        <h2>Prevádzkovateľ a kontakt</h2>
        <p>Cony Group s.r.o., IČO: 53667247, Žižkova 6, 040 01 Košice, Slovensko.<br>
            Otázky o súkromí: <a href="mailto:conygroup@conygroup.eu">conygroup@conygroup.eu</a>.</p>

        <p>Helpdesk: <a href="tel:+421556986065">055 698 60 65</a>.</p>
        <h2>Čo používame</h2>
        <p>Používame iba technológie potrebné na bezpečné prihlásenie, ochranu formulárov a nastavenia pracovnej plochy, ktoré používate. Nevyhnutné uloženie a čítanie týchto údajov nevyžaduje súhlas podľa § 109 ods. 8 zákona č. 452/2021 Z. z. Súvisiace osobné údaje spracúvame na zabezpečenie funkčnosti a bezpečnosti aplikácie na základe oprávneného záujmu podľa čl. 6 ods. 1 písm. f) GDPR.</p>
        <p>V rozhraní aplikácie nepoužívame analytické ani reklamné nástroje, vložené mapy alebo videá. Písma Figtree a Font Awesome, skripty a štýly načítavame z vlastného servera. Odkazy na externé weby sa otvoria až po vašom kliknutí. Vlastné obrázky alebo ďalšie zdroje v náhľade vami vytváranej stránky môžu vytvoriť požiadavku na adresu, ktorú ste do nej vložili; nejde o analytickú službu tejto aplikácie.</p>

        <h2>Cookies a úložisko prehliadača</h2>
        <p>Poskytovateľom všetkých nasledujúcich položiek je prevádzkovateľ Web Architect. LocalStorage je miestne úložisko prehliadača, ktorého obsah sa automaticky nepripája ku každej požiadavke ako cookie.</p>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <caption class="text-light">Technológie používané rozhraním Web Architect</caption>
                <thead><tr><th scope="col">Názov a technológia</th><th scope="col">Účel</th><th scope="col">Doba uloženia</th></tr></thead>
                <tbody>
                    <tr><th scope="row"><code>{{ config('session.cookie') }}</code><br>cookie</th><td>Relácia, prihlásenie a technické nastavenia pracovnej plochy. Obsah relácie sa ukladá na serveri.</td><td>{{ config('session.expire_on_close') ? 'Do zatvorenia prehliadača.' : config('session.lifetime').' minút od poslednej aktivity.' }}</td></tr>
                    <tr><th scope="row"><code>XSRF-TOKEN</code><br>cookie</th><td>Ochrana formulárov pred podvrhnutými požiadavkami (CSRF).</td><td>{{ config('session.expire_on_close') ? 'Do zatvorenia prehliadača.' : config('session.lifetime').' minút od poslednej aktivity.' }}</td></tr>
                    <tr><th scope="row"><code>{{ auth()->guard('web')->getRecallerName() }}</code><br>cookie, iba pri „Zapamätať si ma“</th><td>Obnovenie prihlásenia na vašu výslovnú požiadavku.</td><td>Najviac 400 dní; aplikácia ju odstráni pri odhlásení.</td></tr>
                    <tr><th scope="row"><code>wa.sidebar.left.section</code><br><code>wa.sidebar.right.section</code><br>localStorage</th><td>Zapamätanie vami otvorenej sekcie bočných panelov pracovnej plochy.</td><td>Do zmeny, obnovenia predvolených sekcií v profile alebo vymazania úložiska.</td></tr>
                    <tr><th scope="row"><code>wa_cookie_notice</code><br>localStorage</th><td>Verzia oznámenia a čas potvrdenia jeho prečítania. Nejde o súhlas so sledovaním.</td><td>Potvrdenie platí 180 dní. Po uplynutí sa oznámenie zobrazí znova; záznam môžete odstrániť v nastaveniach cookies alebo prehliadača.</td></tr>
                </tbody>
            </table>
        </div>
        <p>Rozloženie, otvorené karty a ďalšie nastavenia prihláseného účtu ukladáme aj na serveri. Nie sú ďalšími cookies prehliadača; pretrvávajú do zmeny, obnovenia nastavení alebo odstránenia účtu podľa jeho možností.</p>

        <h2 id="nastavenia">Nastavenia cookies</h2>
        <p>Nevyhnutné technológie sú vždy aktívne. Voliteľné kategórie tu nie sú, preto nevyžadujeme súhlas s analytikou, reklamou ani mapami. Tlačidlo Rozumiem iba zatvorí oznámenie a zapamätá prečítanie na 180 dní. Nastavenia cookies v pätičke ho opäť otvoria; pomocou Zabudnúť potvrdenie môžete vymazať toto potvrdenie bez odhlásenia alebo vymazania pracovných nastavení.</p>
        <p>Oznámenie sa vráti aj po vymazaní úložiska, v inom prehliadači alebo pri podstatnej zmene jeho verzie. Zmeny potvrdenia sa synchronizujú medzi otvorenými kartami tejto domény. Ak prehliadač blokuje úložisko, zatvorenie platí iba na aktuálnej stránke. Bez JavaScriptu sú všetky tieto informácie dostupné tu a cez odkazy v pätičke; žiadne voliteľné služby sa nenačítajú.</p>
        <p>Oznámenie a jeho nastavenia sú dostupné pred prihlásením.</p>
        @guest
            <a href="#nastavenia" data-wa-cookie-settings>Otvoriť nastavenia cookies</a>
        @endguest
        <p class="mt-3">Cookies a miestne úložisko môžete vymazať alebo blokovať aj v nastaveniach prehliadača. Zablokovanie nevyhnutných cookies môže znemožniť prihlásenie a používanie formulárov. Na ukončenie zapamätaného prihlásenia použite Odhlásiť sa.</p>

        <h2>Vaše práva</h2>
        <p>Za podmienok GDPR môžete žiadať prístup k osobným údajom, opravu, vymazanie, obmedzenie spracúvania a prenosnosť, ak sa uplatňuje, a namietať spracúvanie založené na oprávnenom záujme. Požiadavky posielajte na <a href="mailto:conygroup@conygroup.eu">conygroup@conygroup.eu</a>. Máte právo podať sťažnosť na <a href="https://dataprotection.gov.sk/" rel="noopener noreferrer">Úrad na ochranu osobných údajov Slovenskej republiky</a>.</p>
    </main>
    <x-cookies.footer />
    <x-cookies.notice />
</body>
</html>
