# Audit webu — úloha 1556

Dátum: 4. 11. 2026. **Stav: rozpracované.** Opravy uvedené nižšie sú overené automaticky a cez HTTPS. Celé zadanie zatiaľ nie je splnené: chýba požadované vizuálne a interakčné overenie v Safari, produkčné doručovanie e-mailov a dokončenie zostávajúcich nálezov rozhrania.

## Prostredie a rozsah

Adresa `https://wa.conygroup.eu` je potvrdená z `APP_URL` a konfigurácie Nginx, nie iba z názvu priečinka. Document root je `/www/wwwroot/wa.conygroup.eu/public`. Produkcia používa Laravel 13, PHP-FPM 8.5.12 a PostgreSQL `webarchitect`; debug je vypnutý. Session cookie je Secure, HttpOnly a SameSite Lax. HTTP sa presmerúva na HTTPS; konfigurácia povoľuje TLS 1.2 a 1.3.

Pred zmenami boli prečítané projektové pravidlá v `POKRACOVANIE.md`, dokumentácia v `docs/`, pridelené zadanie a súvisiaca evidencia prác. V projekte ani v nadradených projektových adresároch nebol nájdený použiteľný `AGENTS.md`. Zohľadnené boli najmä predchádzajúce opravy vlastníctva Blade cache, PHP runtime, CMS oprávnení a náhľadov, kariet a cookies. Ďalšie úlohy z frontu sa nezačali.

Kontrola pokryla verejné stránky, prihlásenie, registráciu, profil, obnovu a zmenu hesla, autentifikáciu a CSRF, oddelenie účtov, projekty/domény/komponenty/layouty/stránky, revízie a náhľady, zdroje stránok, chybové odpovede, prevádzkové nastavenia a základné SEO. Dátové operácie boli testované na syntetických údajoch v existujúcej oddelenej testovacej aplikácii.

## Opravené nálezy

| Závažnosť | Nález a oprava |
| --- | --- |
| Vysoká | Spoločný formulár nemal HTML `method` ani `action`. Bez HTMX mohol odoslať heslo metódou GET do URL. Formuláre majú explicitný POST a cieľ; profil používa `_method=PATCH`. |
| Vysoká | Starší iframe pre adresu stránky nemal sandbox. Doplnený je prázdny sandbox, názov náhľadu a `no-referrer`; nové uloženie kariet odmieta vykonateľné a iné newebové URL. Existujúce údaje sa nemigrovali ani neprepisovali. |
| Stredná | Profil odosielal POST na trasu PATCH, čo spôsobovalo 405. Samostatný profil aj karta teraz používajú jeden komponent so správnou metódou. |
| Stredná | HTMX pri návrate z formulára mohol vložiť celý HTML dokument do formulára. Nahrádza iba označený kontajner; registrácia po úspechu používa `204 + HX-Redirect`. Profilová validačná chyba sa vracia do formulára profilu aj pri odoslaní z dashboardu. |
| Stredná | Heslá nad 72 bajtov bcrypt skracoval; nulový znak spôsoboval chybu hashovania. Spoločná validačná zásada odmieta tieto hodnoty pri registrácii, obnove a zmene hesla. Prihlasovanie existujúcich účtov zostáva kompatibilné. |
| Stredná | Rozmery panelov prijímali ľubovoľné hodnoty vrátane polí, ktoré spôsobovali 500. Server validuje celé čísla 0–10000 a odmieta zmenu vlastníka; neplatná požiadavka nič neuloží. |
| Stredná | Chýbali ochranné hlavičky. Dynamické odpovede majú `nosniff`, `SAMEORIGIN`, obmedzenie referrera a `no-store, private`; účtové stránky, CMS/API a chyby majú `noindex, nofollow`. |
| Stredná | Obnova hesla pri produkčnom maileri `log` mohla tvrdiť, že e-mail odoslala. Teraz zrozumiteľne oznámi nenastavenú službu a nevytvorí resetovací token. Trasa je tiež obmedzená na šesť požiadaviek za minútu. Samotné doručovanie zostáva blokované chýbajúcou konfiguráciou. |
| Nižšia | Formuláre dopĺňajú väzby validačných chýb cez ARIA, zvýraznenie fokusu, Bootstrap checkbox a oznámenie výpadku spojenia alebo vypršania formulára. Statické texty obnovy/potvrdenia hesla a overenia e-mailu, ako aj chyby prihlasovania sú po slovensky. |
| Nižšia | Profil dostal viewport a názov dokumentu; verejný úvod meta description, zalamovanie navigácie a úpravy pre úzku šírku. Odstránený bol zástupný odkaz „Dokumentácia“ smerujúci iba na hlavnú stránku GitHubu. Vizuálny výsledok ešte vyžaduje kontrolu. |
| Prevádzková | Testovací bootstrap teraz vyžaduje samostatný `.env.testing` s presnou testovacou databázou a rolou ešte pred štartom aplikácie. |

## Výsledky overenia

- Pôvodná izolovaná CMS sada: **128 testov, 1252 assertions**, úspešne.
- Nová auditná sada pred opravami reprodukovala 19 zlyhaní z prvých 21 scenárov. Finálna auditná sada obsahuje 35 scenárov vrátane parametrizácie.
- Finálny spoločný beh CMS, pôvodných autentifikačných/profilových testov a unit testov: **188 testov, 1532 assertions, všetko úspešné**. Beh prebehol pod PHP 8.5.12 v `/home/cony/.local/state/wa-cms-foundation/testapp`, s databázou `webarchitect_test` a rolou `webarchitect_test_app`.
- Existujúca JavaScript sada: **82 testov, všetko úspešné**.
- Statická syntaktická kontrola vyrenderovaného dashboardu: **1013 Alpine výrazov a 5 inline skriptov**, bez syntaktickej chyby. Toto nenahrádza vykonanie JavaScriptu v prehliadači.
- PHP lint 14 zmenených alebo nových PHP súborov, kontrola syntaxe nového JavaScriptu a `git diff --check`: úspešne.
- Composer audit uzamknutých produkčných závislostí: **žiadne advisories ani opustené balíky**. Starší Composer vypísal vlastné deprecation upozornenie; kontrola skončila úspešne. Závislosti sa nemenili.
- Skutočné HTTPS: **25 požiadaviek a 46 priamo odkazovaných zdrojov**, bez neočakávaných stavov a bez externých URL zdrojov v kontrolovaných HTML. Overené boli verejné stránky, chránené presmerovania, JSON 401, očakávané 403/404, prihlásený dashboard/profil, CMS zoznamy, katalóg, editor existujúcej stránky a HTML export.
- Po poslednom obnovení Blade cache bol znovu overený produkčný dashboard: **HTTP 200**, všetky štyri iframe majú sandbox bez `allow-same-origin`; starší URL náhľad nemá povolené skripty ani formuláre.
- Produkčná Blade cache bola obnovená pod účtom `www`. Kontroly cez CLI nevykresľovali produkčné šablóny pod účtom `cony`.
- Dočasné overovacie relácie boli odstránené. Porovnanie počtov a SHA-256 kontrolných súčtov používateľov, nastavení, CMS dokumentov, revízií a resetovacích tokenov pred a po HTTP kontrolách potvrdilo **nezmenené aplikačné údaje**. Produkcia neobsahuje syntetické účty z testov.

Pri prvom pokuse bol testovací príkaz omylom spustený z produkčného adresára. Testovacia databáza/rola boli vynútené konfiguráciou PHPUnit, ale prihlasovanie do testovacej databázy bolo odmietnuté. Beh bol zastavený; produkčná databáza sa nepoužila. Úspešné testy boli následne spustené výhradne v oddelenej aplikácii. Nová kontrola samostatného `.env.testing` teraz také spustenie odmietne ešte pred štartom aplikácie; bolo to samostatne overené.

## Zostávajúce práce a blokátory

1. **Safari, desktop a mobil — neoverené.** `POKRACOVANIE.md` výslovne stanovuje: „Kontroly UI robiť v už otvorenom Safari používateľa. Neotvárať vlastný prehliadač ani izolovaný browser.“ V tomto behu nie je dostupné existujúce Safari ani pripojený nástroj Macu. Nebol otvorený náhradný prehliadač ani odoslaná správa do iného chatu. Chýba skutočná kontrola kliknutí, fokusu, klávesnice, Select2, responzivity, konzoly a vizuálneho výsledku opráv.
2. **Produkčná pošta — stredná závažnosť, chýba podklad.** Aktuálny mailer je `log` a odosielateľ je ukážkový. E-maily na obnovu hesla ani overovanie nemožno považovať za doručiteľné. Treba určiť schválenú konfiguráciu služby bezpečne dostupnú na serveri a následne overiť doručenie na oprávnenú testovaciu adresu. Nevykonalo sa žiadne reálne odoslanie.
3. **Mobilná pracovná plocha — stredná závažnosť.** Z existujúceho CSS vyplýva, že bočné panely pri úzkom okne zostávajú široké 240 a 260 px; spolu presahujú bežný mobilný viewport. Mobilné ovládanie celého CMS zatiaľ nemožno označiť za vyhovujúce. Treba dopracovať a v Safari overiť prepínanie alebo skrývanie panelov so zachovaním schváleného desktopového rozhrania.
4. **Zvyšné systémové dialógy — nižšia závažnosť.** V starších cestách obnovy komponentu/projektu ostali `confirm()`, v importéri a chybových stavoch stromu `alert()` a v nedokončených možnostiach vzhľadu zástupný alert. Treba ich nahradiť spoločným Bootstrap modalom alebo vloženým hlásením a overiť aj zrušenie bez straty rozpracovaných údajov. V tomto behu sa tieto cesty nemenili.

Nie je tým dokončené publikovanie klientskych webov, import Poštovne ani plánované funkcie zo starších odovzdávacích dokumentov; tieto práce sa nepreberali ako ďalšie úlohy.

## Odovzdanie

Zmeny sú v pracovnom strome bez commitu a pushu. Pôvodná nesúvisiaca zmena `composer.lock` je zachovaná; jej kontrolný súčet sa nezmenil. Pôvodné zadanie, stav ani správa v databáze úloh sa neupravovali; výsledok preberá supervízor.

Podrobné technické výsledky a súkromné pomocné súbory sú mimo webrootu v `/home/cony/.local/state/wa-audit-1556`. Súbor autentifikačnej relácie bol po kontrolách odstránený. Pri pokračovaní nespúšťať `RefreshDatabase` v produkčnom adresári a neprepisovať `.env.testing` oddelenej aplikácie.
