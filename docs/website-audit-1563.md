# Audit webu webarchitect – úloha 1563

Audit vykonaný 4. novembra 2026 v `/www/wwwroot/webarchitect` na ASUS-e. Stav zostáva **rozpracovaný** pre dva nižšie uvedené blokátory.

## Prostredie a podklady

Skutočný hostiteľ **https://webarchitect** je potvrdený serverovým blokom v `/www/server/nginx/conf/nginx.conf`, ktorý smeruje do `public/` tohto projektu. Nejde o samostatný projekt `wa.conygroup.eu`. Pred úpravami nebol nájdený žiadny príslušný `AGENTS.md`. Prečítané boli README, konfigurácia, routy, zdrojové súbory, dokumentácia a dokončená súvisiaca úloha cookies 1529 vrátane jej správy. Evidencia projektov bola použitá iba na čítanie; nebola prevzatá iná práca ani zmenené pôvodné zadanie.

## Zistenia a vykonané opravy

- **Kritické – oprávnenia zápisov:** API projektov a layoutov nebolo v skupine `auth`; projektové API navyše prijímalo identitu z `user_id` požiadavky. Zápisy sú teraz autentifikované, s CSRF, validované a viazané výhradne na aktuálny účet. Karty profilu sú tiež chránené prihlásením. Chybové JSON odpovede rešpektujú `Accept: application/json`.
- **Vysoké – oddelenie údajov:** layouty a importy mohli meniť spoločné súbory. Projekty a layouty sa ukladajú do existujúcich `user_settings` daného účtu. Importy sú v jeho súkromnom úložisku, s vlastným stromom knižnice. Spoločné komponenty sa čítajú ako vzory; úpravy vytvárajú súkromnú verziu. Pôvodné JSON dáta zostávajú zachované a dostupné cez kompatibilný fallback.
- **Vysoké – chybné cesty a inicializácia:** providery a editor používali cesty zo starého hostingu; knižnica preto zostávala prázdna a ukladanie smerovalo mimo projektu. Cesty sú teraz odvodené z aktuálneho projektu. Nesprávna trieda v `AppServiceProvider.php` spôsobovala fatálnu chybu pri opakovanom bootstrapovaní; názov je opravený.
- **Vysoké – bezpečnosť prostredia a výstupu:** pôvodný režim `local` s debugovaním a `APP_URL=http://localhost` bol opravený na potvrdené prostredie. HTTPS presmerovanie, Secure session cookie, obmedzenie rámcov na rovnaký pôvod, `nosniff`, referrer policy a zákaz ukladania autentifikovaných odpovedí do cache. Lokálny `.env` má práva `0640` a skupinu `www`. Hodnoty z databázy sa do JS prenášajú cez `@js`; náhľady odmietajú externé a skriptové URL. Rozmery, názvy nastavení a karty sa validujú. Chybné historické karty nespôsobia výpadok pracoviska.
- **Stredné – formuláre:** prihlasovacie a registračné HTMX formuláre nezobrazovali spoľahlivo validačné chyby; profil navyše odosielal POST na PATCH trasu. Formuláre používajú štandardné odoslanie s CSRF, správnu metódu, chybové hlásenia pri poliach a prístupné prepojenie chyby s poľom. Profil funguje aj v internom iframe. Systémové oznamovacie dialógy editora boli nahradené zatvárateľným Bootstrap Alert.
- **Stredné – správa záznamov:** neaktívne ikony odstránenia boli nahradené skutočným soft-delete. Projekt, doména, stránka aj layout umožňujú pridanie a premenovanie. Vynechané uložené záznamy sa archivujú vrátane potomkov. Komponenty majú archív v rámci účtu a zachované zdrojové súbory. Konfigurácie zoznamov a ich formulárov sú samostatné validované JSON súbory v `config/ui/lists/`; spoločný formulár a server čítajú ich pravidlá.
- **Stredné – obsluha chýb:** neúspešné ukladanie už neprebehne potichu. Zápisy z rozhrania sa radia podľa endpointu; používateľ dostane prístupnú správu pri zlyhaní.
- **Stredné – mobil a klávesnica:** pri šírkach 320/390/768 px sú dostupné samostatné panely Projekty, Plátno a Vlastnosti bez vodorovného pretečenia. Tlačidlá pridania, úpravy a odstránenia sú ovládateľné klávesnicou. Bootstrap modaly zachytávajú fokus, reagujú na Escape a vracajú fokus. Karty plátna majú pomenovanie, roly a ovládanie šípkami. Doplnené sú popisy polí, náhľadov a tlačidiel.
- **Nízke – verejná stránka:** doplnený vecný titulok a description, lepší kontrast textu; odstránený zavádzajúci odkaz „Dokumentácia“ na všeobecný GitHub. Nebol doplnený vymyslený obsah ani doména.

## Overenie

- PHP/Pest: **41 testov, 112 assertions**, úspešné; SQLite v pamäti, samostatná cache šablón. Pokrývajú aj profil, prihlásenie, registráciu, obnovu hesla s falošnou notifikáciou, ochranu endpointov, CSRF, validáciu, oddelenie účtov, archívy, bezpečný výstup, HTTPS a obnovu po chybných starých nastaveniach.
- Chromium: **10 skupín funkčných scenárov** v samostatnej SQLite databáze cez `tests/Browser/audit-router.php`. Registrácia a chyby, projekty/domény/stránky, layouty, soft-delete, Bootstrap modal a klávesnica, profil v iframe, import/načítanie/archivácia komponentu, mobilné panely, zlyhanie zápisu, prihlásenie/odhlásenie, druhý účet a reálny HTTP CSRF. Žiadne chyby JavaScriptu ani externé požiadavky. Jediná HTTP 503 je zámerne simulované zlyhanie ukladania.
- Chromium a Playwright WebKit: po **7 skupín kontrol** verejných stránok a cookies na skutočnom HTTPS hostiteľovi, vrátane 320/390 px, SK/EN, klávesnice, poškodeného alebo vypnutého úložiska a režimu bez JS. Nejde o kontrolu používateľovej inštalácie Safari.
- Produkčný Vite build, Blade cache, syntax JS/PHP, Pint a `git diff --check`. Composer audit aj npm audit: **0 známych zraniteľností** v evidovaných závislostiach; tento výsledok nepokrýva všetky historické vendorizované ukážkové knižnice.
- Verejné trasy `/`, `/login`, `/register`, `/forgot-password`, `/cookies` vracajú HTTP 200. Jednotlivé lokálne HTTPS merania po zahriatí cache boli približne 37–63 ms; nejde o záťažový test ani meranie vzdialenej siete.
- Obrázky pracoviska na desktope a mobile boli vizuálne skontrolované. Artefakty sú mimo repozitára v `/tmp/webarchitect-audit-1563/`.

### Oprava chyby testovacieho prostredia

Prvý pomocný `artisan serve` neprevzal izolovanú DB konfiguráciu do podprocesu. Skôr než sa to odhalilo, vzniklo šesť testovacích účtov v databáze projektu. Pracovník zastavil tento server a transakčne odstránil presne tieto účty, overené aj heslom vytvoreným iba pre test, spolu s ich reláciami a nastaveniami. Kontrola potvrdila **0 zostávajúcich účtov testu**; existujúce používateľské záznamy neboli predmetom opráv ani mazania. Sekvencia ID sa spätne nenastavovala.

Následné testovanie používa vlastný loopback router, ktorý nastaví izolované prostredie pred bootstrapovaním, núti SQLite a samostatné úložisko, overuje skutočné pripojenie a vracia overovací header. Prehliadač odmietne odoslať formulár bez tohto headera. E-maily zostávajú v pamäti. Režim `audit` ponecháva reálnu CSRF kontrolu aktívnu.

Pri súbežných CLI a webových kontrolách sa prejavila aj chyba vlastníctva Blade cache (`touch(): Utime failed`). PHP testy a vykresľovacie fixtures majú vlastné cache. Nasadená cache sa kompiluje pod účtom PHP-FPM `www`; finálna kontrola už nepoužíva CLI cache na webe.

## Zostávajúce blokátory

1. **Vysoké – doručenie obnovy hesla:** `mail.default=log`. Aplikácia nevie reálne doručiť obnovovací e-mail. Bez schválenej konfigurácie odosielania a oprávneného testovacieho príjemcu sa nedá dokončiť overenie doručenia. Pri audite sa neposielali externé e-maily.
2. **Vysoké – jadro vizuálneho editora je rozpracované:** plátno obsahuje zástupný text „Pustite podporované prvky sem…“, bez drop handlera či ukladania obsahu stránok. Nastavenia vzhľadu/rozšírení sú zástupné a sekcia Bootstrap výslovne uvádza chýbajúci editor vo „WA vetve“. Prenos neidentifikovanej implementácie alebo návrh publikačného modelu by nahradil chýbajúce produktové rozhodnutie odhadom. Treba určiť schválenú zdrojovú vetvu/verziu a očakávané ukladanie a publikovanie obsahu; až potom možno túto časť dopracovať a overiť.

## Opakovanie kontrol

PHP testy: `php vendor/bin/pest --compact`. Build: `npm run build`. Po zmenách šablón kompilovať produkčnú cache ako účet PHP-FPM: `sudo -u www php artisan view:cache`.

Funkčný prehliadačový test spúšťať výhradne proti `tests/Browser/audit-router.php`: vytvoriť dočasnú SQLite DB a adresáre úložiska pod `/tmp/webarchitect-audit-…`, spustiť migrácie s explicitnou SQLite konfiguráciou a následne server `AUDIT_RUNTIME_ROOT=/tmp/webarchitect-audit-1563/runtime php -d variables_order=EGPCS -S 127.0.0.1:8154 -t public tests/Browser/audit-router.php`. Premenná `AUDIT_BASE_URL=http://127.0.0.1:8154` a `PLAYWRIGHT_MODULE` sa odovzdávajú skriptu `tests/Browser/website-audit.cjs`. Nepoužívať `artisan serve` nad týmto nasadením na funkčné testovanie.

Existujúce cudzie zmeny `composer.lock`, `package-lock.json` a `.gitignore` v cache/úložisku zostali zachované. Nebol vykonaný commit, push ani zápis do evidencie úloh.
