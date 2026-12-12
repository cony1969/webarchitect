# Web Architect — pokračovanie na inom zariadení

Aktualizované: **2. 11. 2026**. Stav po doplnení editora stránky, editora menu, viacnásobného výberu a prepnutí webu na PHP 8.5.12.
Tento dokument je odovzdanie kontextu pre ďalšie zariadenie alebo agenta.
Pri pokračovaní overiť aktuálny Git a databázu; údaje nižšie sú stavom k uvedenému dátumu.

## 1. Účel a smerovanie projektu

Web Architect je osobný CMS a vizuálny nástroj na skladanie webov z opakovane použiteľných komponentov, sekcií, layoutov a stránok.
Používateľom je Jozef Králik; pracovný účet je **dex.kralik@gmail.com**, v aktuálnej databáze ID **2**.
Najprv sa vyvíja pre vlastnú potrebu, neskôr môže byť sprístupnený ďalším používateľom.

Pracuje sa na ASUS-e. Budúce weby klientov sa môžu prenášať cez Git alebo FTP, ale to teraz nie je prioritou.
Prvým skúšobným existujúcim webom je **postovna.online**. Nie je čisto statický: používa jednoduché PHP skladanie spoločných častí a sekcií.

Zámerom je, aby sa výsledná stránka skladala z existujúcich komponentov a ich projektových verzií.
**Vue sa nepoužije.** Pre výsledný web sa plánuje spoločný generovaný CSS súbor; tento publikačný krok zatiaľ nie je hotový.

## 2. Kde sa pracuje a ako nadviazať

| Položka | Hodnota |
| --- | --- |
| Bežiaca aplikácia | https://wa.conygroup.eu/dashboard |
| SSH host | `asus` |
| Skutočný projekt na serveri | `/www/wwwroot/wa.conygroup.eu` |
| GitHub | https://github.com/cony1969/webarchitect |
| Git remote | `git@github.com:cony1969/webarchitect.git` |
| Pracovná vetva | `codex/asus-import-preview` |
| Posledný funkčný commit pred týmto dokumentom | `84e8a11` — Build named layouts from reusable Bootstrap components |
| PHP tohto webu na ASUS-e | `/www/server/php/85/bin/php` — 8.5.12; PHP-FPM služba `wa-project-php` |
| Aplikácia | Laravel 13, Blade, Alpine.js, JavaScript; PostgreSQL |
| Bootstrap v editore | lokálne CSS 5.0.2 |
| JSON editor / výbery / farby | lokálny Ace, Select2, Spectrum |

Pôvodný lokálny pracovný priečinok na Macu je `/Users/jozefkralik/Documents/ChatGPT/webarchitect`.
**Nie je to plný aktuálny checkout aplikácie**; slúžil najmä na dočasné súbory a snímky.
Zdrojom pravdy je serverový projekt a jeho Git, dáta CMS sú v PostgreSQL.
Kópia tohto dokumentu je v lokálnom aj serverovom projektovom priečinku a v repozitári.

Prvé príkazy na novom zariadení so správne nastaveným SSH aliasom a prístupom:

```sh
ssh asus 'cd /www/wwwroot/wa.conygroup.eu && git status --short && git branch --show-current && git log -5 --oneline'
```

Pri poslednej kontrole bol okrem našich commitov **samostatne zmenený `composer.lock`**.
Táto zmena sa do commitu layoutov nezahrnula; neprepisovať ju ani automaticky necommitovať.
Neobnovovať server zo starého lokálneho priečinka a nepoužiť slepý `git reset --hard` alebo `git pull` cez neoverené zmeny.

Prístupové údaje sú v chránenom `.env` na serveri a v existujúcej SSH konfigurácii zariadenia.
Heslá, tokeny, `.env`, databázové dumpy ani privátne prenosové skripty nepatria do tohto dokumentu ani do Gitu.
Pri ďalšej práci s históriou pôvodného webu: `sub/war` na pokerclub.sk bol pôvodný zdroj; aktuálne úpravy patria na **wa.conygroup.eu**.

## 3. Rozhranie a panely

Zachovať existujúci trojpanelový layout, hornú lištu a stredné karty.
Rozhranie je antracitové s tyrkysovými akcentmi. Logo je kružidlo s pravítkom; kružidlo je tmavo tyrkysové.
Logo je na začiatku topbaru, z loga je pripravená favicon.

### Ľavý panel

Sekcie sú **accordion**, bez pôvodných zvislých resizerov medzi sekciami:

- **Komponenty**: záložky Natívne, Bootstrap, Ostatné; v nich kategórie a komponenty. Ceruzka otvorí komponent v samostatnej strednej karte. Veľa starších položiek katalógu je stále iba zástupných; existencia názvu neznamená hotovú definíciu.
- **Layouts**: zoznam osobných/dostupných predlôh a tlačidlo na nový layout. Klik otvorí layout editor v strednej karte.
- **Projekty**: strom projekt → doména/subdoména → stránky. Je tu aj tlačidlo **Načítať web z ASUS-u**, ktoré otvára kartu analýzy existujúceho webu.

Akcie stromu sú vpravo: **+**, ceruzka, plný kôš. Koše sú zarovnané pod seba aj pri vnorených položkách.
Klik na akciu musí byť oddelený od kliknutia na riadok; kôš nesmie otvoriť editor stránky.
Po odstránení stránky sa zatvára aj jej otvorená karta.

### Stredný panel

Obsahuje otvorené editory vo vlastných kartách. Aktívna karta má viditeľný tyrkysový spodný border; výška lišty bola zvýšená o 2 px.
Zmeny v rozpracovanom editore zostávajú pri prepínaní kariet v pamäti. Neuložený stav je označený.
Zoznam otvorených kariet a aktívna karta sa ukladajú cez existujúce používateľské nastavenia.
Po obnovení sa uložené dokumenty načítajú z API podľa UUID; samotné neuložené úpravy nie sú trvalo uložený dokument.

Náhľady sú izolované iframe. Blueprint mriežka predstavuje plochu stránky.
Pomocné rámy, názvy na borderoch a editorové odsadenia sa do výsledného webu nepridávajú.
Spodný stavový riadok zobrazuje režim a kontext/objekt pod kurzorom.

### Pravý panel

- **Vlastnosti**: menia sa podľa aktívneho editora a vybraného prvku.
- **Vzhľad**: accordion so záložkami Templates a Iné; časť obsahu je zatiaľ základ/pripravené miesto pre ďalšiu prácu.

Vybrané záložky vlastností sa ukladajú do **Laravel `session()`**, podľa používateľa a typu panela.
Ukladajú sa aj prepnutie Náhľad/JSON komponentu a záložky Vzhľadu.
Výber v knižnici, kategórie, strom a otvorené karty majú vlastné existujúce ukladanie; pri zmenách ho zachovať.

## 4. Editory — aktuálny stav

### Editor projektu — hotový základ

Projekt je pomenovaný obal domén a subdomén. Upravuje sa **iba názov**; technológia patrí doméne.
Má **Uložiť zmeny** a **Uložiť ako nový**. Kópia projektu nevytvára automaticky jeho domény a stránky.
Stred aj pravé vlastnosti ukazujú počty domén/subdomén, stránok, projektových komponentov a sekcií.
Obsahuje prehľad domén a dostupných projektových komponentov.

### Editor domény — hotový konfiguračný základ

Každá doména/subdoména má samostatnú kartu a technické nastavenia; rôzne subdomény môžu používať rôzny základ.
Ukladá sa adresa, popis, Git adresa bez hesiel/tokenov, prostredie a stav.
Základ webu je Select2: **Laravel 13** ako predvolený, PHP, Python, Node.js, statický HTML/CSS/JS.
Pre Laravel sú voľby **Vytvoriť zo vzoru**, **Vytvoriť prihlasovaciu stránku**, **Vytvoriť databázu**; databázovým smerovaním je PostgreSQL.
Tieto voľby **zatiaľ ukladajú nastavenia**. Reálne negenerujú web, databázu, prihlasovanie ani DNS.

Pravé záložky sú **Všeobecné / Bootstrap**.
Bootstrap má color pickery pre osem významových farieb domény. Paleta sa premieta do náhľadu stránok danej domény.
Pri lokálnom Bootstrape 5.0.2 sú doplnené aj štýly bežných utilít/tlačidiel/navigácie; úplná tematizácia všetkých budúcich komponentov ešte nie je hotová.

### Editor komponentov — funkčný

V strednej karte je **Náhľad / JSON · Ace**, **Uložiť zmeny** a **Vložiť do projektu**.
Pôvodné tlačidlo Uložiť ako nový bolo pri komponentoch zámerne nahradené vložením do projektu.
Neplatný JSON blokuje uloženie a ponechá posledný platný náhľad.

Pravé vlastnosti patria tomuto editoru a majú tri záložky:

1. **Základné nastavenia**: názov, slug, umiestnenie v knižnici, kategória, revízia, stav a otvorenie Ace.
2. **Bootstrap**: bežné ovládače, responzívne breakpointy, možnosť pridať ďalšie/zobraziť všetky; Select2 katalóg tried vychádza z nainštalovaného CSS.
3. **CSS**: jednotlivé deklarácie, grafické zarovnanie, box model a pseudo stavy.

Vyhľadávanie vlastností rozumie slovenským aj anglickým názvom, ignoruje diakritiku a zároveň filtruje CSS Select2.
CSS názvy pochádzajú z lokálneho katalógu 671 vlastností MDN Data; možno zachovať vlastné názvy aj CSS premenné.
Tlačidlo **+** pridáva riadok. Riadok bez názvu vlastnosti sa neuloží; kontroluje to aj server.
Samostatné farebné vlastnosti majú hodnotu ako farebné tlačidlo Spectrum bez stále zobrazeného kódu.
Zložené hodnoty, napríklad border alebo tieň, zachovávajú text a pickery jednotlivých farieb.

Grafický box model upravuje margin, padding, border a jednotlivé strany; voliteľne ich spája.
Ikonkový prepínač zarovnania vytvára `text-align`. Obe pomôcky zapisujú tie isté CSS deklarácie ako zoznam, nemajú oddelený zdroj údajov.
Pod deklaráciou je Select2 pseudo stavu, napr. bežný stav, `:hover`, `:focus`, `:active`, `:disabled`, `::before`; spolu 30 možností.
Odlišná hodnota tej istej vlastnosti pre ďalší stav sa rieši ďalším riadkom. Funkčné selektory s parametrami zatiaľ nemajú grafický editor.

Bežné deklarácie sú v `attributes.style`, pseudo deklarácie v `attributes.style_rules`.
Samostatné pole CSS dokumentu existuje tiež. Náhľad ich skladá a izoluje; **spoločný publikovaný CSS súbor ešte neexistuje**.
Každý vnútorný prvok komponentu možno vybrať kliknutím v náhľade alebo cez stromový výber **Vybraný prvok** v pravom paneli. Výber sa zvýrazní a všetky Bootstrap/CSS ovládače vrátane box modelu, zarovnania a pseudo stavov upravujú zvolený prvok. Základné vlastnosti prvku umožňujú pomenovanie v editore, text jednoduchého prvku bez vnorených elementov, HTML id, title a bežné formulárové atribúty. Úpravy názvu/slug komponentu sú oddelené od nastavení vybraného prvku.

Kanonické UUID uzlov sa sprístupňujú v JSON editore ako `editor_id`, oddelene od HTML `id`. `DocumentData::fromLegacy()` ich rešpektuje a `toLegacy()` vracia; nepridávajú sa do HTML atribútov. Nový prvok bez identity dostane UUID, neplatné/duplicitné identity blokujú uloženie. Explicitné identity sa pri uložení nepárujú podľa polohy, takže presun medzi rodičmi zachová väzbu na projektové nastavenia. Staré JSON bez identít si zachovávajú kompatibilný postup párovania.

Náhľad komponentu má teraz `sandbox="allow-scripts"` bez same-origin a CSP povoľujúcu iba vlastný most `public/js/component-selection.js` s nonce. Zdrojové JS sa nespúšťa, odkazy/formuláre/ovládače sú zablokované pre bežné akcie. Výber cez postMessage kontroluje iframe okno, nepriehľadný origin, token karty a existenciu identity. Samotný výber nemení dokument ani neoznačí komponent za neuložený. Server aplikuje CSS riadky podľa UUID `style_node`; starý koreňový index zostal kompatibilný.

Plná šírka je prepínacie tlačidlo, nie checkbox: zapne šírku rodiča a ďalší klik obnoví pôvodné triedy.
Rozlišovať `.container-fluid`, šírku prvku `w-100` a Bootstrap stĺpce `col-…` vo vnútri `.row`.

### Základné komponenty a projektové nastavenia — aktualizované 29. 10. 2026

Používateľ výslovne zmenil pôvodný model úplných projektových kópií:

- Základný komponent má jeden záznam; knižnica aj layout odkazujú na rovnaké UUID.
- Accordion Komponenty zobrazuje komponenty podľa záložky/kategórie, bez duplicitných položiek tej istej definície. Ceruzka otvára existujúci editor podľa UUID. Zástupné položky si zachovávajú importný postup.
- Vloženie do projektu vytvorí iba záznam nastavení `cms_components.kind=component_settings`, s `settings.base_component_id`. V dokumente je prázdna základná štruktúra a `component_overrides`, nie kópia definície. Používa sa najviac jeden existujúci záznam nastavení daného základu na projekt.
- Renderer a editor skladajú aktuálny základ s projektovými rozdielmi. Úpravy základu sa prejavia v projektoch; vlastné nastavenia majú prednosť. Vnorené odkazy používajú základné UUID, ktoré renderer vyhodnotí cez nastavenia príslušného projektu.
- Vloženie z iného projektu prenesie jeho aktuálne nastavenia voči rovnakému základu. Neskoršie úpravy zdrojového projektu cieľ nemenia. Existujúce cieľové nastavenia sa neprepisujú.
- Editor zachováva identity uzlov pri uložení legacy JSON; nezmenené presunuté podstromy páruje pred zmenenými. Odstránenie upraveného základného uzla vyvolá konflikt štruktúry a zachová uložené nastavenia. Lokálna zmena poradia/obsahu zoznamu je vlastné štrukturálne nastavenie.
- Uloženie projektových nastavení z editora kontroluje revíziu nastavení aj `base_revision`, aby rozpracovaný starší obsah neprepísal novší základ. Otvorené náhľady layoutov sa po uložení komponentu prepočítajú bez zahodenia rozpracovaného layoutu.
- Pri kontrole živých dát účet ID 2 nemal žiadne projektové komponenty, takže nebolo potrebné konvertovať staré úplné projektové kópie. Staré samostatné dokumenty iných účtov sa automaticky nemenia.

Súkromná záloha tabuliek komponentov a katalógu pred touto etapou: `/home/cony/.local/state/wa-component-inheritance-20261029/components-before.json`.
Nová logika je v `app/Services/Cms/ComponentInheritance.php` a accessore/mutatore `App\Models\Cms\Component`. Overenie: celá izolovaná PHP sada 109 testov, 55 JavaScript testov; po úprave vnorených väzieb znovu prešlo 48 súvisiacich PHP testov. Živý katalóg bol overený čítaním cez služby aplikácie. Safari nebol na tomto zariadení pripojený.

### Layout editor — posledná dokončená etapa

Layout sa otvára ako stredná karta a ukladá vlastný dokument s revíziou.
Je to predloha rozloženia, technicky `cms_sections.kind=layout_template`; nie je totožná s bežnou obsahovou sekciou.
Aktuálne podporuje:

- vloženie existujúceho Kontajnera, ďalšieho Kontajnera alebo textu do vybraného vhodného prvku;
- vnorené komponentové inštancie, strom štruktúry a odstránenie vybraného prvku;
- názvy na borderoch náhľadu; klik na názov označí konkrétnu inštanciu a zosúladí pravé vlastnosti;
- plnú šírku a výšku rodiča pre dané použitie; pôvodná definícia komponentu sa nemení;
- otvorenie vybraného zdrojového komponentu cez pravý panel v editore komponentov;
- pri obyčajných štrukturálnych uzloch úpravu názvu oblasti a Bootstrap tried;
- pomocné náhľadové rámy iba pre vložené komponenty, nie pre každý interný `div.container` v ich definícii.

Po označení komponentového objektu v náhľade sa za jeho názvom na rámčeku zobrazí malé ikonové menu s tooltipmi: **Upraviť / Presunúť / Duplikovať / Odstrániť z layoutu**. Upraviť otvára existujúcu definíciu komponentu. Presunúť otvára spoločný modal s cieľovou oblasťou a pozíciou; zakazuje presun do vlastného podstromu a nepovolených obsahových cieľov. Duplikovanie vytvára nové UUID použití vrátane vnorených uzlov, zachováva však odkazy na tie isté definície. Odstránenie odoberá iba dané použitie z rozpracovaného layoutu. Zmeny sa uložia tlačidlom Uložiť zmeny. Samotný výber alebo otvorenie/zrušenie presunu dokument nemení. Menu patrí iba editoru a neukladá sa do dokumentu.

Pomenované layouty sú pripravené pre účet ID 2:

| Názov | Obsah |
| --- | --- |
| `blank` | pôvodná skúšobná zostava dvoch vnorených kontajnerov; zachovaná |
| `table` | kontajner + tabuľka, filter, vyhľadávanie, akcie a stránkovanie |
| `form` | kontajner + formulár s názvom, e-mailom, popisom a tlačidlami |
| `sidebar` | bočná navigácia + hlavný obsah |
| `topbar` | horná navigácia + hlavný obsah |
| `topbar + sidebar` | horná navigácia + bočný panel + hlavný obsah |

Starý preklep `tobbar + sidebar` bol opravený; otvorené staré karty sa mapujú na správny layout.
Tabuľkové a formulárové ovládače sú zatiaľ ukážková štruktúra bez napojenia na živé dáta/backend.
Navigačné rozloženia sa prispôsobujú šírke iframe; na malej šírke sa skladajú pod seba.
V poslednej kontrole sa odstránilo vynútenie plnej výšky pri obsahu nových predlôh, ktoré vedelo pri automatickej výške orezať obsah.
Pri ďalších zmenách plnej výšky overiť aj kombináciu automatickej výšky rodiča a responzívneho gridu.

Používajú sa nové skutočné definície **Content, Navbar, Sidebar, Table, Form** a existujúci **Container**.
Layouty teraz odkazujú na osobnú knižnicu. Úprava zdrojovej definície sa môže prejaviť vo viacerých layoutoch toho istého používateľa.
**Prenos layoutu do projektu/stránky musí v ďalšej etape zachovať princíp projektových kópií.** Tento krok ešte nie je hotový.
V editore zatiaľ nie je všeobecný vizuálny výber a vkladanie ľubovoľného komponentu ani drag-and-drop/presúvanie všetkých oblastí.

### Editor stránky — čiastočný

Stránky sa vytvárajú a zobrazujú v strome; otvorená karta má zložený náhľad vložených komponentov a vlastnosti.
Existuje renderer komponentových odkazov, CSS a palety domény.
**Plný vizuálny page editor** s priradením layoutu, slotmi, skladaním/presúvaním obsahu ešte nie je dokončený.

### Editor sekcií — plánovaný

Databázový model a všeobecné dokumentové API existujú.
Samostatný hotový vizuálny editor opakovane použiteľných obsahových sekcií ešte nie je implementovaný.
Pôvodný zámer štyroch obsahových editorov (projekt, komponent, sekcia, stránka) je doplnený o samostatný editor domény a layoutu.

## 5. Hotové technické základy a opravy

- Prenos pôvodného projektu na ASUS a migrácia CMS z MariaDB/súborov na PostgreSQL.
- Dokumenty JSONB s UUID, vlastníctvom, revíziami a históriou. Konflikt súbežného uloženia vracia 409.
- Oddelenie spoločných predlôh, osobných verzií a projektových komponentov; kontrola vlastníctva aj na serveri.
- Bezpečné skladanie komponentov: explicitný cieľ vnoreného obsahu, kontrola závislostí, cyklov a limitov.
- Lokálne knižnice Ace/Select2/Spectrum, bez zavedenia Vue.
- Opravené mazanie stránok, oddelenie koša od riadka a zatvorenie zodpovedajúcej karty.
- Mazanie dokumentov stromu používa **soft delete**. Samostatný používateľský kôš/obnova ešte nie je hotový.
- Zdieľaný Bootstrap modal pre hlásenia a potvrdenia; nepoužívať natívne `alert`, `confirm`, `prompt`.
- Opravené posúvanie celého shellu v Safari a zmiznutie iframe po zatvorení/odstránení iných kariet. Pri regresii kontrolovať presun iframe medzi DOM uzlami.
- Stav záložiek vlastností v serverovej session a zachovanie existujúceho ukladania knižnice a kariet.
- Inštalácia Bootstrap predlôh a pomenovaných layoutov je opakovateľná; existujúce používateľské úpravy sa neprepisujú.

## 6. Import Poštovne — hotová analýza, import ešte nie

Tlačidlo **Načítať web z ASUS-u** otvorí analýzu explicitne povoleného zdroja.
Aktuálne je povolený účet ID 2 a `/www/wwwroot/postovna.online`, alias `www.postovna.online`.
Analýza číta súbory, zisťuje stránky, sekcie, spoločné časti, assety, formuláre, chýbajúce odkazy a fingerprint.
Nevykonáva zdrojové PHP, neodosiela formuláre a nečíta `.env` zdrojového webu.
Nejde o úplný crawler ani inventár všetkých subdomén servera.

Pri prvom rozbore: 4 koreňové stránky (vrátane 2 vzorových HTML), 14 súborov sekcií, z toho 8 rozpoznaných ako použitých.
Zdroje a ich aktuálny stav overovať novou analýzou. `moja.postovna.online` je odkazovaná klientská zóna, nie automaticky importovaný dostupný zdroj.

Používateľ chce neskôr **Načítať aj Aktualizovať**, opakovane použiteľné editovateľné komponenty a zachovanie vlastných úprav.
Súhlasil s prácou v aktuálnom priečinku Poštovne po zálohe, netreba budovať druhý verejný web.
Starší `docs/site-import.md` navrhuje pracovnú kópiu; táto časť návrhu je prekonaná týmto rozhodnutím používateľa.
Analýza nie je hotový import, Poštovňa zatiaľ nie je kompletne prestavaná do CMS komponentov.
Git Poštovne je samostatný repozitár; pred prácou overiť jeho aktuálny stav, nezamieňať ho s Gitom Web Architectu.

## 7. Plánované práce a odporúčané poradie

Prvý bod je výslovne dohodnutá najbližšia úloha. Ostatné body sú návrh ďalšieho postupu; používateľ chce pokračovať postupne, krok po kroku.

1. **Oprava horného priestoru náhľadu vykonaná 29. 10. 2026; zostáva vizuálna kontrola v Safari.** Ide o pomocné horné odsadenie editora rezervované pre názvy na rámčekoch, nie o uložený margin/padding komponentu. Upraviť náhľad tak, aby nevytváral zbytočný prázdny pás, a pritom zachovať čitateľné a klikateľné názvy na borderoch. Overiť náhľad komponentov aj layoutov v otvorenom Safari. Odstránený `body` padding 42 px, horný/dolný pomocný margin koreňového kontajnera a odpočet 84 px z výšky layoutu. Koreňové názvy sú vnútri horného rámu, vnorené názvy zachovávajú pôvodné umiestnenie. Kontrola syntaxe JS a 8 testov layout editora prešli; pripojená relácia Safari na tomto zariadení nebola dostupná.
2. **Dotiahnuť skladanie layoutu.** Doplniť výber ľubovoľného hotového komponentu z knižnice, jasné cieľové oblasti/sloty, presun a poradie prvkov. Najprv overiť uloženie a opätovné otvorenie existujúcich predlôh.
3. **Pridať samostatné Bootstrap Row a Col.** V nových predlohách už grid existuje ako štrukturálne uzly; samostatné upraviteľné komponenty ešte nie. Zjednotiť ich výber, responzívne šírky a povolené vnorenie.
4. **Prepojiť layout so stránkou.** Výber layoutu pri stránke, vytvorenie potrebných projektových kópií, stabilné sloty pre obsah a zachovanie lokálnych úprav. Jasne rozlíšiť úpravu definície a konkrétnej inštancie.
5. **Dokončiť editor stránok a sekcií.** Výber/vkladanie komponentov a sekcií, zmena poradia, uloženie a opätovné použitie; zachovať dnešné stredné karty a pravé vlastnosti.
6. **Postupne dopĺňať Bootstrap knižnicu.** Zástupné položky nahrádzať skutočnými definíciami. Pri Poštovni najprv porovnať existujúce a použité komponenty/layout, nie generovať neoverené duplicity.
7. **Publikačný renderer a spoločný CSS súbor.** Zachovať editovateľný JSON ako zdroj pravdy, pri generovaní získať deterministické selektory a pseudo pravidlá, zlúčiť CSS použitých komponentov a paletu domény. Bootstrap môže zostať samostatná knižničná závislosť. Overiť deduplikáciu, poradie/kaskádu, izoláciu inštancií a invalidáciu cache. Vue nezavádzať.
8. **Načítať/Aktualizovať Poštovňu.** Záloha, fingerprint, väzby na pôvodné súbory/komponenty, opakovateľný import bez duplicít, konflikty používateľských zmien a vizuálne porovnanie. Formuláre a obsluhu PHP riešiť osobitne. Vzory HTML neimportovať automaticky ako produkčné stránky.
9. **Až neskôr skutočné vytváranie webov/databáz**, Laravel vzory a prihlasovanie, publikovanie na ASUS a budúci export ku klientovi cez Git/FTP.

## 8. Dôležité súbory pre pokračovanie

Cesty v tejto časti sú relatívne ku koreňu serverového repozitára.

| Oblasť | Súbory |
| --- | --- |
| Routy | `routes/web.php` |
| Shell a karty | `resources/views/components/layouts/engine.blade.php`, `resources/views/components/ui/canvas-tabs.blade.php` |
| Ľavý a pravý panel | `resources/views/components/ui/sidebar-left/`, `sidebar-right/`, `sidebar-accordion.blade.php` |
| Projekt a doména | `public/js/project-editor.js`, `resources/views/components/ui/project-editor/`, `domain-editor/` |
| Komponenty a náhľad | `public/js/component-editor.js`, `component-controls.js`, `pseudo-styles.js`, `resources/views/components/ui/component-editor/` |
| CSS ovládače | `public/js/box-model.js`, `alignment-controls.js`, `color-picker.js`, `resources/data/css-properties.json`, `css-pseudos.json` |
| Layout editor | `app/Services/Cms/LayoutEditor.php`, `public/js/layout-editor.js`, `resources/views/components/ui/layout-editor/` |
| Predlohy layoutov | `app/Services/Cms/StarterLayouts.php`, `app/Console/Commands/InstallStarterLayouts.php` |
| Bootstrap definície | `app/Services/Cms/BootstrapComponents.php`, `config/ui/components/bootstrap/` |
| Projektové nastavenia a skladanie | `app/Services/Cms/ProjectComponents.php`, `PageComposition.php`, `public/js/page-preview.js` |
| Dokumenty a história | `app/Services/Cms/DocumentData.php`, `DocumentStore.php`, `app/Models/Cms/` |
| Strom a layout knižnica | `app/Services/Cms/ProjectTree.php`, `SectionLibrary.php` |
| Farby domény | `app/Services/Cms/BootstrapPalette.php`, `DomainSettings.php` |
| Session záložky | `public/js/session-tabs.js`, `app/Http/Controllers/UI/SessionTabController.php` |
| Import / analýza | `app/Services/Cms/AsusSiteAnalyzer.php`, `config/site-import.php`, `public/js/site-import.js` |
| Spoločný modal | `resources/views/components/ui/modal.blade.php` |

Staršie podrobné dokumenty: `docs/cms-storage.md`, `docs/project-editor.md`, `docs/site-import.md`, `docs/bootstrap-components.md`.
Niektoré opisujú staršie etapy a budúci stav, ktorý už bol čiastočne dokončený. Aktuálny súhrn je tento dokument a zdrojový kód.
Napríklad skoré tvrdenie „renderer neexistuje“ už neplatí pre náhľad; publikovanie stále hotové nie je.

Kanonický dokument:

```json
{
  "schema_version": 1,
  "nodes": [
    {
      "id": "UUID",
      "type": "div",
      "attributes": {"class": "container"},
      "children": []
    }
  ],
  "css": "",
  "js": ""
}
```

Odkaz na komponent má `type: "cms-component"`, UUID komponentu v `attributes.component_id` a prípadne `content_target: "root"`.
`full_width` a `full_height` patria inštancii v layoute. `editor_label` pomenúva štrukturálnu oblasť.
`source_key` je logická identita, nie používateľom zadaná cesta na zápis súboru.
Živé dáta sa ukladajú do PostgreSQL, JSON v `config/ui/components` sú východiskové predlohy.

## 9. Overovanie a nasadenie

**Kontroly UI robiť v už otvorenom Safari používateľa. Neotvárať vlastný prehliadač ani izolovaný browser.**
Na inom zariadení najprv zistiť dostupné okná a prihlásenie. Nezamieňať účty ani iné otvorené projekty.
Viaceré úlohy môžu zdieľať Safari; pred akciou znovu overiť aktuálnu stránku.

Testovacia kópia na ASUS-e: `/home/cony/.local/state/wa-cms-foundation/testapp`.
Má samostatnú PostgreSQL databázu `webarchitect_test` a rolu `webarchitect_test_app`; bootstrap testov ich kontroluje.
Testy používajú `RefreshDatabase`, preto sa **nesmú spúšťať proti produkcii** ani s produkčnými prístupmi.
Pred testovaním zosúladiť potrebné zdrojové súbory testovacej kópie s aktuálnym commitom bez prepísania jej `.env.testing`.

```sh
ssh asus 'cd /home/cony/.local/state/wa-cms-foundation/testapp && /www/server/php/85/bin/php vendor/bin/pest -c phpunit-cms.xml --filter="StarterLayoutsTest|BootstrapContainerTest|LayoutEditorTest"'

ssh asus 'cd /home/cony/.local/state/wa-cms-foundation/testapp && node --test tests/js/layoutEditor.test.mjs'
```

Ďalšie tematické testy sú v `tests/Postgres/` a `tests/js/`.
Pred posledným commitom prešli súvisiace PHP testy (18 testov), JavaScript layout editora (8 testov) a po responzívnej úprave znovu `StarterLayoutsTest` (4 testy, 72 assertions).
V Safari boli overené všetky pomenované layouty a otvorenie Table v editore komponentov.
To nie je tvrdenie, že bola spustená celá historická testovacia sada.

Pri Blade zmene:

```sh
ssh asus 'cd /www/wwwroot/wa.conygroup.eu && sudo -u www /www/server/php/85/bin/php artisan view:cache'
```

Pri potrebnom obnovení PHP:

```sh
ssh asus 'sudo systemctl reload wa-project-php'
```

Pri prenose cez rsync zachovať vlastníkov a práva: používali sa `--no-perms --no-owner --no-group`.
Pri JS/CSS zmene aktualizovať príslušnú verziu assetu v `engine.blade.php`, aby Safari nenačítalo starý kód.

Pomocné CLI príkazy (nahradiť EMAIL skutočným vlastníkom):

```sh
php artisan cms:install-bootstrap container --user=EMAIL
php artisan cms:install-layouts --user=EMAIL
```

Druhý príkaz dopĺňa chýbajúce/prázdne predlohy, zámerne neprepisuje už upravený layout.
Nepoužívať ho ako spôsob vynúteného resetu alebo aktualizácie používateľských zmien.

## 10. Zálohy a záväzné pracovné pravidlá

Pred zásahom do živých dát spraviť súkromnú zálohu a kontrolovať rozsah účtu/projektu.
Privátne prevádzkové podklady sú mimo webrootu v `/home/cony/.local/state/wa-cms-foundation` a pri posledných layoutoch v `/home/cony/.local/state/wa-starter-layouts`.
Pred vytváraním pomenovaných layoutov vznikli `before.dump` a `code-before.tar.gz` v druhom adresári.
Sú to historické body obnovy, nie automaticky najnovšia záloha; neobnovovať ich cez novšie dáta bez kontroly.

- Nikdy nepoužívať natívne aplikačné dialógy; vždy spoločný Bootstrap modal.
- Záložky vlastností pamätať v serverovej session podľa účtu a typu panela.
- Hlavičky tabuliek `nowrap`, horizontálne rolovanie pri nedostatku miesta; číselné stĺpce aj hlavičky zarovnávať vpravo, boolean ikony centrovať, vyhľadávanie napravo.
- Zachovať rozhranie, stredné karty, používateľské výbery a uložené nastavenia. Nezavádzať Vue.
- Projekty zdieľajú aktuálny základ komponentu, ale ich vlastné nastavenia zostávajú nezávislé; pri vkladaní neprepísať už upravený cieľ.
- Náhľad nesmie vykonávať používateľské/zdrojové PHP alebo JS ani odosielať formuláre. Layout má iba vlastný kontrolovaný most na výber prvku cez `postMessage` s overením zdroja/tokena.
- Spoločné predlohy a cudzie účty nemeniť priamou úpravou používateľského dokumentu. Zachovať revízne kontroly a transakcie.
- Nenahrádzať soft delete trvalým mazaním. Nespúšťať `migrate:fresh` ani reset produkčnej databázy.
- Zachovať nesúvisiace zmeny v Gite a neukladať tajomstvá. Po dokončení otestovanej etapy uložiť príslušné zmeny do Gitu.

Na pôvodnom zariadení sú tieto spoločné pravidlá aj v osobnom skille `~/.codex/skills/asus-projects/SKILL.md`.
Na inom zariadení tento skill nemusí existovať; preto sú pravidlá uvedené aj tu.

## Overenie výberu prvkov — 29. 10. 2026

Prešlo 113 PHP testov v izolovanej databáze a 60 JavaScript testov. Nové testy: `tests/Postgres/ComponentElementIdentityTest.php`, `tests/js/componentElements.test.mjs`. Overujú úpravu vnoreného prvku bez zmeny susedov/rodiča, zachovanie identít po opätovnom otvorení aj presune medzi rodičmi, CSS/pseudo cielenie podľa UUID, zachovanie projektového overlay a izoláciu mosta náhľadu. Živé dáta sa nemenili; pri čítaní Table bolo overených 55 stabilných jedinečných identít. Blade cache obnovená, PHP služba reloadnutá. Vizuálna kontrola v Safari na tomto zariadení nebola dostupná.

## Jedna stránka webu, menu a viacnásobný výber — 31. 10. 2026

Používateľ poveril vykonaním bez ďalších otázok: jednoduché skladanie webu od jednej stránky, položky navigácie v modale a Cmd/Ctrl+klik s úpravou iba spoločných vlastností.

### Postup v aplikácii

1. Otvoriť stránku v strome projektu. Stránka má vlastný vizuálny editor, nie iba náhľad.
2. Vybrať layout a potvrdiť Použiť layout v spoločnom modale. Zmení sa pracovný dokument stránky; predloha zostáva zachovaná. Aktuálny obsah sa nahrádza vedome, uloženie nastáva až tlačidlom Uložiť stránku.
3. Vybrať obsahovú oblasť a vložiť ľubovoľný dostupný komponent alebo text. Kliknutím na text/nadpis upraviť obsah vpravo. Prvky možno presúvať, duplikovať a odstrániť existujúcim objektovým menu.
4. Upraviť vzhľad konkrétneho použitia vpravo. Vnútorné prvky komponentu sa upravujú v projektových nastaveniach komponentu. Otvorenie z editora stránky vytvára/recykluje projektové nastavenia, nikdy neupravuje knižničný základ.
5. Uložiť stránku. Náhľad celej stránky a Stiahnuť HTML používajú uloženú verziu. HTML je samostatný súbor s vloženým Bootstrap CSS, farbami domény, vlastnými a pseudo štýlmi; neobsahuje editorové rámy, identity ani zdrojové JS. Navigačné odkazy fungujú. Formulárový backend a verejné nasadenie sa tým nevytvárajú.

Samostatná pracovná ukážka bola vytvorená pre účet dex.kralik@gmail.com: projekt **Prvý web – ukážka**, pracovná doména **prvy-web.local**, stránka **Úvod**, UUID `8f8d531c-551b-48d5-8e9b-b9c1fd5e1840`. Doména je iba záznam v CMS, DNS ani verejný web sa nemenili. Navigácia má funkčné kotvy #uvod, #o-nas, #kontakt. Ukážka nemení skoršie projekty.

Priamy vstup: `https://wa.conygroup.eu/dashboard?page=8f8d531c-551b-48d5-8e9b-b9c1fd5e1840` po prihlásení otvorí príslušnú kartu a zachová ostatné. Autorizovaný HTML náhľad: `/api/cms/page-designer/{uuid}/html`; pridaním `?download=1` sa stiahne HTML.

### Menu

Položky menu… v editore komponentov otvorí spoločný modal. V ňom sa vyberá konkrétne menu komponentu, pridáva text/adresa, mení poradie, odstraňujú položky a nastavuje otvorenie v novej karte. Zrušiť nič nemení; Použiť položky upraví pracovný JSON, konečné uloženie je cez Uložiť zmeny. Identity a existujúce štýly položiek sa zachovávajú. Nové položky preberajú vizuálny vzor, dostávajú vlastné identity. Zo stránky možno otvoriť menu priamo v projektovom komponente. Vizuál položiek sa následne nastavuje kliknutím alebo spoločným výberom. Povolené sú relatívne adresy, kotvy, http(s), mailto a tel; nepovolené schémy sa zamietajú aj na serveri.

### Hromadné úpravy

Cmd/Ctrl+klik pridáva/odoberá objekty v komponente, layoute aj stránke. Samotné označenie nemení dokument. Pravý panel ponúka prienik podporovaných vlastností; jedinečné HTML id a názvy prvkov sa hromadne nemenia. Rozdielne CSS hodnoty sú označené ako rôzne. Zmena vlastnosti sa aplikuje ako rozdiel, nie náhrada celého style/class; nesúvisiace a individuálne deklarácie/triedy aj pseudo pravidlá zostávajú. Bootstrap zmena nahrádza iba príslušnú rodinu utilít na každom prvku. V layoute/stránke sú vlastnosti konkrétneho použitia uložené v `instance_classes` a `instance_style`; renderer ich aplikuje na jediný koreň definície. Vlastnosti vyžadujúce spoločný typ/koreň sa pri nekompatibilnom výbere neponúkajú.

### Technické body

- `PageDesigner.php`, `PageDesignerController.php` a `/api/cms/page-designer/{id}`: načítanie, neukladajúci náhľad/layout, uloženie s revíziou, otvorenie projektových nastavení a export. Kontrola vlastníka, projektových hraníc, limitov a transakcií zostáva zachovaná.
- `StaticPage.php`: HTML export bez JS, izolácia CSP a validácia URL. Verejné publikovanie mimo autentifikovaného náhľadu zatiaľ nie je implementované.
- `public/js/layout-editor.js` poskytuje spoločnú továreň návrhového editora; `page-preview.js` ju používa pre stránky. Rozpracovaná stránka sa pri prepínaní kariet neprepisuje. Podporuje ochranu pri zatvorení/obnovení a revízne konflikty.
- `component-bulk.js`, `component-menu.js`, `designer-tools.js` dopĺňajú spoločné vlastnosti a menu. Mosty iframe kontrolujú okno, nepriehľadný origin a token; zdrojové skripty ani formuláre sa v editore nespúšťajú.
- `designer-select.js`: spoločný Select2 adaptér pre nové polia vrátane modalov, prvý písaný znak/diakritika, zachovanie skratiek a fokus. Spoločný modal obchádza skryté Select2 podklady pri Tab navigácii a rešpektuje spracovanie Escape.
- Opakovateľný príkaz `cms:create-starter-page --user=EMAIL` vytvorí ukážku raz a neskôr ju neprepisuje. Pred prvým živým zápisom vznikla súkromná záloha `/home/cony/.local/state/wa-page-designer-20261031/before.dump`.

Overenie: celá izolovaná PHP sada 119 testov a JavaScript sada 76 testov; nové scenáre pokrývajú stránku, export, vlastníctvo, projektové nastavenia, menu, zmiešané hromadné CSS/pseudo/Bootstrap úpravy a klávesnicu Select2. Uložená živá ukážka bola overená čítaním a exportom vrátane všetkých troch navigačných cieľov. Blade rozhranie bolo vykreslené a syntax 801 Alpine výrazov overená bez chyby. Safari nebol v tomto serverovom chate dostupný; reálne klikacie vizuálne overenie v ňom nebolo vykonané.

## Prevádzková oprava 500 po nasadení — 31. 10. 2026

Po odovzdaní sa v Safari prejavila chyba `touch(): Utime failed: Operation not permitted`. Príčinou boli štyri súbory v `storage/framework/views`, ktoré vytvorila kontrola renderovania dashboardu cez CLI pod účtom `cony`. PHP-FPM beží pod `www`; spoločná skupina a právo zápisu nestačia na explicitný `touch()` s časom pri rovnakej kompilovanej Blade šablóne.

Oprava: vlastníctvo týchto súborov zjednotené na `www:www`, `artisan view:cache` spustený pod `www` a PHP služba reloadnutá. **Všetky ďalšie CLI kontroly, ktoré vykresľujú produkčné Blade šablóny, spúšťať pod `www`; prípadne použiť samostatný adresár kompilovanej cache.** Samostatná testovacia aplikácia má vlastnú cache a toto pravidlo sa týka produkčného webrootu.

Po oprave bol priamo cez Nginx/PHP-FPM cez HTTPS s dočasnou autentifikovanou reláciou vlastníka overený `/dashboard`, priamy odkaz na ukážku a API editora stránky. Všetky vrátili HTTP 200. Dočasná kontrolná relácia bola následne odstránená. Prehliadač Safari nebol ovládaný; toto je kontrola skutočného webového servera.

## Čitateľnosť rámčekov náhľadu — 31. 10. 2026

Pod tlačidlom Štruktúra stránky je väčší odstup (Bootstrap mb-4). Editorové názvy/menu majú samostatné vrstvenie; vybrané objekty a vetva hlavného výberu sa zdvihnú nad susedov aj názvy rodičov. Vybraná vetva povoľuje presah názvov; pri hornom okraji iframe sa názov posunie dovnútra, aby sa neorezal. Pri zmene veľkosti sa zachová hlavný výber. Tieto vrstvy a posuny sú iba v náhľade, nemenia dokument ani HTML export. Prešlo 16 súvisiacich JavaScript testov a autentifikované HTTPS kontroly dashboardu aj API.

## Synchronizácia objektového menu — 31. 10. 2026

Samotné vrstvenie nevyriešilo skryté menu: panel už mal vybraný objekt, ale iframe nedostal stav. Príčinou bolo posielanie Alpine reaktívneho Proxy poľa `selectedIds` priamo cez postMessage, ktoré structured clone odmieta (`DataCloneError`). V stránke, layoute aj komponente sa teraz odosiela nová obyčajná kópia poľa UUID. Pridané regresné testy používajú skutočné Proxy a structuredClone; pokrývajú všetky tri editory. Výber sa tak prenesie bez obnovovania celého náhľadu a riadi zvýraznenie aj zobrazenie menu.

## Kontrola všetkých akcií objektového menu — 1. 11. 2026

Na požiadanie používateľa doplnené testy celej cesty od kliknutia na ikonku cez skutočný sandbox most a obsluhu správy rodiča po výsledok v editore layoutu aj stránky. Upraviť otvára správnu definíciu; na stránke používa projektové nastavenia a pri chybe zachová pracovný dokument. Presunúť otvára stav modalu, zrušenie nemení dokument a potvrdenie zachová identity aj vnorený obsah. Duplikovať vytvára nové identity celého podstromu, zachováva odkaz na rovnaký komponent. Odstrániť z objektového menu odoberá konkrétne použitie, zachová ostatné objekty aj definíciu. Overené aj odmietnutie cudzích iframe správ a chybného tokena.

Nový PostgreSQL test ukladá a opätovne načítava dokument po duplikovaní, presune a odstránení; projekt má stále jediný záznam nastavení komponentu a základná definícia zostáva zachovaná. Testy bežali výhradne v izolovanej testovacej aplikácii/databáze. Produkčné dokumenty sa nemenili, oprava aplikačného kódu pri tejto kontrole nebola potrebná.

Výsledok: 82 JavaScript testov a 16 súvisiacich PHP testov (164 assertions) prešlo. Autentifikované HTTPS kontroly dashboardu, priameho odkazu na stránku a API vrátili HTTP 200. Safari nebol dostupný na skutočnú vizuálnu kontrolu; test kliknutia je automatická simulácia udalosti so skutočným JavaScript mostom, nie test v prehliadači.

## Výška náhľadu stránky — 1. 11. 2026

Iframe editora stránky už nemá pevnú výšku 420 px. Plátno stránky sa roztiahne na dostupnú výšku a flex rozloženie pridelí náhľadu priestor pod nástrojmi až po spodok pracovnej plochy. Informačný text je nad náhľadom, spodné odsadenie editora je nulové. Minimálna výška 280 px zachová použiteľnosť v malom okne; dlhšie nástroje/štruktúra môžu rolovať s plátnom. Zmena je obmedzená na editor stránky. CSS má novú verziu pre obnovu cache. Blade cache obnovená pod www, dashboard a API overené cez autentifikované HTTPS (HTTP 200); vizuálne overenie v Safari nebolo dostupné.

## PHP 8.5.12 — 2. 11. 2026

Na priamy pokyn používateľa je web prepnutý z PHP-FPM 8.4.27 na nainštalované PHP-FPM **8.5.12**. Služba `wa-project-php` má trvalý systemd override `/etc/systemd/system/wa-project-php.service.d/90-php-version.conf`, ktorý mení iba ExecStart na `/www/server/php/85/sbin/php-fpm --nodaemonize --fpm-config /etc/wa-project/php-fpm.conf`. Konfigurácia poolu, účet www a socket `/run/wa-project-php.sock` zostávajú rovnaké. Služba bola reštartovaná a beží; Nginx nevyžadoval zmenu. Ostatné weby ani systémový predvolený príkaz `/usr/bin/php` (8.3.6) sa nemenili. Pre CLI tohto projektu používať explicitne `/www/server/php/85/bin/php`.

Pred prepnutím prešiel test konfigurácie PHP-FPM, platformové požiadavky aktuálnych produkčných Composer závislostí a všetkých 120 PHP testov v izolovanej testovacej aplikácii/databáze pod PHP 8.5.12 (1197 assertions). Po prepnutí prešli autentifikované HTTPS kontroly dashboardu, priameho odkazu na stránku a API editora (HTTP 200). Composer balíky ani aplikačné dáta sa kvôli prepnutiu nemenili. Nainštalovaný starší nástroj Composer pri kontrole vypísal upozornenia na zastarané konštrukcie vo vlastnom PHAR; platformové požiadavky aplikácie splnil.

Záloha pôvodnej jednotky a poolu je mimo webrootu v `/home/cony/.local/state/wa-php8512-20261102` (prístup iba root). Návrat na pôvodný runtime: odstrániť výhradne nový override `90-php-version.conf`, vykonať `systemctl daemon-reload` a `systemctl restart wa-project-php`; pôvodná jednotka stále odkazuje na PHP 8.4.27.

## Audit webu — 4. 11. 2026, úloha 1556, rozpracované

Rozsah, opravy, skutočné výsledky kontrol a zostávajúce nálezy sú v `docs/audit-1556.md`. Prešlo 188 PHP testov (1532 assertions), 82 JavaScript testov a HTTPS kontroly. Opravené sú bezpečný POST fallback formulárov, profil/PATCH a HTMX návraty, izolácia staršieho URL náhľadu, bcrypt limity, validácia rozmerov a ochranné hlavičky. Produkčné údaje zostali nezmenené.

Úloha **nie je dokončená**: chýba dostupné Safari na požadované overenie, produkčná pošta je iba `log` s ukážkovým odosielateľom a zostávajú mobilné panely a staršie systémové dialógy. Testovací bootstrap vyžaduje samostatný `.env.testing`; úspešné testy spúšťať v existujúcej izolovanej aplikácii. Pracovný strom nebol commitnutý ani pushnutý; pôvodná nesúvisiaca zmena `composer.lock` je zachovaná.
