# Cookies vo Web Architect

Audit a nasadenie: 3. 11. 2026. Cieľ je ASUS, `/www/wwwroot/wa.conygroup.eu`, verejný hostiteľ `https://wa.conygroup.eu` potvrdený cez `app.url` aj Nginx `server_name` a document root `public`. Ide o Laravel 13/Blade, Alpine a existujúci Bootstrap 5. Rozhranie je slovenské; aplikácia nemá prepínač jazykov. Predvolený frameworkový locale `en` nemení jazyk slovenského rozhrania, preto majú dotknuté dokumenty správny atribút `lang="sk"`.

## Zistenia a prispôsobenie

- Aktívne rozhranie nemá analytiku, reklamné sledovanie, vložené mapy ani videá. Nevznikli falošné kategórie ani tlačidlá na povolenie neexistujúcich služieb. Potvrdenie „Rozumiem“ znamená iba prečítanie oznámenia, nie udelenie súhlasu.
- `wa_session` a `XSRF-TOKEN`: 120 minút od poslednej aktivity; databázová relácia, hostiteľská cookie, HTTPS, SameSite Lax; session je HttpOnly. Informačná stránka číta názov a lehotu z konfigurácie. Serverové relácie obsahujú aj nastavenia kariet/panelov.
- `remember_web_*`: len po výslovnom výbere „Zapamätať si ma“, predvolená lehota Laravel SessionGuard 576000 minút = 400 dní; odstránenie pri odhlásení. Skutočný názov je získaný z guardu. Lehotu overuje samostatný test skutočne vytvorenej cookie v izolovanej databáze.
- `wa.sidebar.left.section` a `wa.sidebar.right.section`: localStorage pre používateľom otvorené sekcie, do zmeny/resetu/vymazania. Ďalšie používateľské nastavenia sa ukladajú na serveri, nie do ďalších cookies.
- Nový `wa_cookie_notice`: len verzia a čas potvrdenia, platnosť 180 dní. Fyzický záznam zostáva do prepísania alebo vymazania; po 180 dňoch sa už nepovažuje za platné potvrdenie. Neplatná/nová verzia, poškodené, budúce alebo nedostupné úložisko zobrazí oznámenie znova. Nastavenia v pätičke umožňujú opätovné otvorenie a odstránenie potvrdenia, bez zásahu do prihlásenia alebo pracovných nastavení. Udalosť `storage` synchronizuje karty aj vymazanie celého úložiska.
- CDN požiadavky v aktívnych Blade layoutoch odstránené. Skutočne používané Figtree 400/500/600 (latin aj latin-ext) a Font Awesome 5.15.4 sú lokálne vrátane OFL/MIT licencií. HTMX 1.9.2 prihlásenia a registrácie je lokálne vrátane BSD licencie; pôvodné neplatné odkazy na koreň CDN sú odstránené. Alpine poskytuje existujúci lokálny skript alebo Vite balík podľa layoutu.
- Prevádzkovateľ Cony Group s.r.o. je uvedený v `config/ui/app.json`; IČO, adresa a kontakt sú overené na jeho [verejnej informačnej stránke](https://conygroup.eu/cookies). Identita nebola odhadovaná podľa názvu priečinka.

Audit pokrýva rozhranie aplikácie a jeho verejné/prihlásené Blade stránky. Dodané statické ukážkové HTML témy v `public/` a weby navrhované používateľom nie sú druhým rozhraním správcu súhlasov; tento text ani nastavenia sa automaticky nekopírujú do klientskych webov. Náhľad používateľského dokumentu môže načítať napríklad obrázok zo zadanej adresy. Túto odlišnosť opisuje aj verejná informačná stránka.

## Zapojenie a údržba

Verejná GET trasa `/cookies` používa `pages/cookies.blade.php`. Od 14. 11. 2026 sa zdieľané komponenty `cookies.footer` a `cookies.notice` vykresľujú len pred prihlásením. `cookies.assets` naďalej poskytuje lokálne písmo Figtree a skript oznámenia načíta iba hosťom. Prihlásený dashboard a profil zaberajú celú výšku okna. Prihlasovacia relácia a ochrana formulárov fungujú ako doteraz. Pätičkové nastavenia pre hostí smerujú na `/cookies#nastavenia` aj bez JavaScriptu. Pri zapnutom JavaScripte prejde fokus na nadpis a po zatvorení sa vráti. Escape zatvára už potvrdené oznámenie.

Štýly oznámenia sú obmedzené na jeho komponenty a rezervujú priestor pri spodnom okraji. Pracovná plocha aj prihlasovací overlay zohľadňujú výšku oznámenia a pätičky. Mobilná lišta má obmedzenú výšku a vlastné rolovanie.

JS/CSS sú verzované súbory v `public/`, načítané priamo zo zdrojových Blade komponentov. Zmena nevyžaduje nový Vite build. Produkčná Blade cache sa obnovuje výhradne pod účtom PHP-FPM:

```sh
sudo -u www /www/server/php/85/bin/php artisan view:cache
```

`version` v `cookie-notice.js` zvýšiť pri podstatnej zmene informácií/účelov, nie pri každom deployi. Ak pribudne voliteľná služba, treba zaviesť samostatné účely, výslovný súhlas, rovnocenné odmietnutie a blokovanie sieťového pripojenia pred súhlasom; samotné potvrdenie tohto oznámenia na to nestačí.

## Právne zdroje overené 3. 11. 2026

- [Slov-Lex, zákon 452/2021 Z. z., znenie účinné 18. 8. – 31. 12. 2026, § 109 ods. 8](https://static.slov-lex.sk/static/SK/ZZ/2021/452/20260818.html): výnimka pre bezpodmienečne potrebné technológie poskytujúce výslovne požadovanú službu.
- [Data Protection Commission: nevyhnutné cookies a informačná povinnosť](https://www.dataprotection.ie/en/faqs/cookies/does-my-website-have-have-banner): pri výlučne nevyhnutných cookies nemusí byť správca súhlasov, informácie však majú byť dostupné.
- [EDPB Cookie Banner Taskforce](https://www.edpb.europa.eu/system/files/2023-01/edpb_20230118_report_cookie_banner_taskforce_en.pdf): predvolené blokovanie voliteľného spracúvania, rovnocenné odmietnutie, skutočná nevyhnutnosť a dostupné odvolanie súhlasu.
- [Európska komisia: cookies policy](https://commission.europa.eu/cookies-policy_en): rozlíšenie funkcií cookies a opis účelov a lehôt.

Ide o technické prispôsobenie reálnemu používaniu aplikácie, nie o univerzálnu záruku právneho súladu všetkých budúcich klientskych webov.

## Overenie

PHP testy bežia iba v existujúcej izolovanej aplikácii `/home/cony/.local/state/wa-cms-foundation/testapp` s databázou `webarchitect_test` a testovacou rolou; nikdy nepoužiť RefreshDatabase na produkcii. Zdrojové súbory treba pred behom zosúladiť bez prepísania `.env.testing`.

```sh
/www/server/php/85/bin/php vendor/bin/pest -c phpunit-cms.xml
node --test tests/js/*.test.mjs
```

`tests/Postgres/CookieNoticeTest.php` overuje verejné stránky, inventár a konfiguráciu, dashboard/profil, neprítomnosť oznámenia v JSON a lehotu remember-me cookie.

`tests/browser/cookies.cjs` je opakovateľná kontrola cez Playwright. Potrebuje existujúcu inštaláciu nástroja, nepridáva závislosť aplikácie. Predvolene používa Chromium; ďalší dostupný engine možno vybrať cez `WA_COOKIE_BROWSERS`. Vyžadovaný čistý kontext je izolovaný od používateľových relácií. Neposiela skutočné formuláre. Voliteľný `WA_COOKIE_AUTH_FILE` prijíma súkromný súbor dočasnej overovacej relácie vo formáte `{name, value}`; tento súbor nikdy necommitovať a reláciu po kontrole odstrániť. V autentifikovanej časti blokuje všetky požiadavky okrem GET/HEAD.

```sh
PLAYWRIGHT_MODULE=/cesta/k/playwright node tests/browser/cookies.cjs
```

Výsledok regresných kontrol: celá izolovaná PHP sada **128 testov, 1252 assertions**; existujúca JavaScript sada **82 testov**, všetko úspešné. Blade cache obnovená pod `www`, syntax a `git diff --check` bez chýb.

Overené na skutočnom HTTPS hostiteľovi v Chromiu: prvá návšteva, zatvorenie, refresh aj nový kontext s uloženým stavom, nastavenia a reset, synchronizácia dvoch kariet, vymazanie úložiska, chybný JSON/verzia/lehota/budúci čas, zablokované úložisko, fokus a Escape, päť mobilných trás pri 375 × 667, informačná stránka bez JS, prihlásený dashboard/profil a geometria pätičky. Zaznamenané požiadavky boli iba na vlastný origin, bez HTTP chýb, pred potvrdením aj po ňom a po resete. Cookie relácie bola Secure/HttpOnly/SameSite Lax s platnosťou 120 minút. Dočasná overovacia relácia bola odstránená.

Safari používateľa nebol v tomto behu dostupný. Doplnkový pokus o WebKit sa nespustil pre chýbajúce systémové knižnice; výsledky Chromium sa nevydávajú za Safari. Oznámenie neovláda voliteľné služby, preto scenáre povolenia/odmietnutia Google Máp nie sú pre tento projekt použiteľné.
