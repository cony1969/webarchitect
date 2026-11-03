# Cookies in Web Architect

Audited and implemented on 3 November 2026 in `/www/wwwroot/webarchitect` on ASUS.
The Nginx server block for `https://webarchitect` serves this repository's `public/`
directory. This is a Laravel 13 application; `APP_URL` is not used to infer the host
shown in the notice. The confirmed controller is Cony Group s.r.o.; its contact and
identity are configured in `config/privacy.php`.

## Inventory

- `laravel-session` and `XSRF-TOKEN`: first-party technical cookies, 120 minutes
  from last activity in the audited configuration. The information page reads the
  configured cookie name, lifetime and browser-close setting at runtime.
- `remember_web_…`: Laravel's first-party persistent authentication cookie, set
  only when the user requests Remember me. The audited SessionGuard default is
  576000 minutes (400 days); signing out clears it. The page derives its actual
  cookie name from the web guard. Keep `privacy.remember_days` aligned if this
  duration is changed in the authentication configuration.
- `open_canvas_tabs`, `active_canvas_tab`: localStorage used by the editor.
  Replaced by the application's tab state or cleared through browser settings.
  Account tab settings also exist on the server, independently of browser storage.
- `warProjectPropertiesActiveTab`: sessionStorage, active properties tab for the
  lifetime of its browser tab.
- `webarchitect_cookie_notice`: localStorage, notice version and acknowledgement
  timestamp, until storage is cleared or the notice version changes substantially.

No embedded map, video, analytics or advertising integration was found in the
application templates, scripts or current UI configuration. The existing internal
profile iframe is not an external service. Custom content authored in the editor
needs a separate inventory before publication.

Figtree 400/500/600 (Latin and Latin Extended) and the Font Awesome solid icon font
used by the profile menu are hosted locally, including their licenses. Previously
external HTMX 1.9.2 and 1.7.0 assets are vendored without changing their versions.
Alpine is already supplied by Vite or the engine's local asset; its duplicate CDN
include and invalid CDN root includes were removed. Asset sources:

- [Bunny Fonts Figtree](https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap)
- [Figtree OFL](https://github.com/google/fonts/blob/main/ofl/figtree/OFL.txt)
- [Font Awesome 5.15.4](https://github.com/FortAwesome/Font-Awesome/tree/5.15.4)
- [HTMX 1.9.2](https://github.com/bigskysoftware/htmx/tree/v1.9.2)
- [HTMX 1.7.0](https://github.com/bigskysoftware/htmx/tree/v1.7.0)

## Behaviour and integration

This is an information notice for necessary technologies, not a request for
optional consent. There are no fictional allow/reject categories. Understood
persists dismissal; Cookie settings reopens the information. Invalid or inaccessible
storage does not break the notice. Open tabs synchronise storage updates and
clearing. A profile iframe defers to its enclosing workspace's notice.

The public `/cookies` page is available without JavaScript, with Slovak as default
and English at `/cookies?lang=en`. Both languages have complete information,
including the controller and contact, inventory, storage durations, browser
controls and rights. No language storage or new language cookie is introduced.
Footer settings links have a normal information-page destination without JS.

Layouts include the shared Blade components once. Authentication overlays and the
workspace reserve space for the notice and footer. The landing page's CTA wrapping
and content width were corrected for narrow mobile screens.

The notice assets are source files in `public/css` and `public/js`, served directly;
they require no additional bundler entry. Existing Vite assets still use
`npm run build`. After template deployment use `php artisan view:cache`. There are
no new dependencies or environment-file changes. Increase the JavaScript notice
`version` only when its described purposes or technologies change materially.

## Official guidance reviewed

The implementation uses the necessary-storage exception, rather than asking for
consent to technical authentication and requested workspace functionality:

- [Slovak regulator's guidance under Section 109(8)](https://www.teleoff.gov.sk/urad/odbory-oddelenia/odbor-statneho-dohladu-elektronickych-komunikacii/problematika-cookies/stanovisko-uradu-k-ziskavaniu-suhlasu/)
- [EDPB Cookie Banner Taskforce report](https://www.edpb.europa.eu/system/files/2023-01/edpb_20230118_report_cookie_banner_taskforce_en.pdf)
- [DPC: Does my website have to have a banner?](https://www.dataprotection.ie/en/faqs/cookies/does-my-website-have-have-banner)

## Verification

Chromium and Playwright WebKit passed all seven check groups on 3 November 2026,
with zero external requests, failed requests or JavaScript errors. WebKit was
run with existing local runtime libraries and loopback forwarding; this is a
WebKit engine test, not a test of the user's Safari installation. Screenshots of
mobile pages and the workspace were also inspected. Both actual first-party
cookies were Secure and SameSite=Lax; the session cookie was HttpOnly.

`tests/Browser/cookie-notice.cjs` runs against the actual configured host and
rejects outgoing requests to external origins and any non-GET requests. It checks
first visit, keyboard use and focus, reload and subsequent visits, restoring stored
browser state, reopening, cross-tab synchronisation and storage clearing, invalid
or disabled storage, public and auth pages, SK/EN, no-JS information, and 320px and
390px mobile layouts. Only real technical cookie names are expected.

Authenticated view checks use `tests/Browser/render-cookie-fixtures.php` with an
in-memory user of ID -1. It only renders views and reads UI settings; it creates no
account, signs in no real user and submits no form. It also tests the profile iframe
and verifies the workspace reserves footer and notice space. This does not replace
end-to-end testing of authentication or business functions.

Example using an existing Playwright installation (no project dependency needed):

```sh
php tests/Browser/render-cookie-fixtures.php
PLAYWRIGHT_MODULE=/path/to/playwright \
COOKIE_WORKSPACE_FIXTURE=/tmp/webarchitect-cookie-checks/workspace.html \
COOKIE_PROFILE_FIXTURE=/tmp/webarchitect-cookie-checks/profile.html \
node tests/Browser/cookie-notice.cjs
```

Use `COOKIE_BROWSERS=chromium` or `chromium,webkit` to select engines. Chromium maps
the configured host to loopback. WebKit connects through a loopback forwarding
route retaining the original host; `COOKIE_WEBKIT_EXECUTABLE` can select an existing
local browser wrapper. Screenshots and results are written outside the repository
under `/tmp/webarchitect-cookie-checks` by default.

The existing `php artisan test` suite cannot start: the pre-existing
`app/Providers/AppServiceProvider.php` declares `UiConfigurationServiceProvider`
instead of its own class name and PHP reports a duplicate class declaration.
That unrelated provider was left unchanged. Browser checks, the production Vite
build, Blade cache compilation, PHP/JS syntax checks and Pint on the new PHP files
are the verification for this change.
