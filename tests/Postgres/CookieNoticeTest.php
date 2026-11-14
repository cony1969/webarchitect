<?php

use App\Models\User;

it('provides a readable public cookie inventory and a single notice on public pages', function ($path) {
    $response = $this->get($path)->assertOk();
    $html = $response->getContent();

    expect(substr_count($html, 'data-wa-cookie-notice hidden'))->toBe(1)
        ->and(substr_count($html, 'js/cookie-notice.js'))->toBe(1);
    $response->assertSee('Informácie o cookies')->assertSee('Nastavenia cookies');
    expect($html)->not->toMatch('/<(?:script|link|iframe)[^>]+(?:src|href)="https:\/\/(?:fonts\.bunny\.net|bunny\.net|unpkg\.com|cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net)/');
})->with(['/', '/login', '/register', '/forgot-password', '/cookies']);

it('describes the actual session remember me and browser storage configuration', function () {
    config(['session.cookie' => 'inventory_session', 'session.lifetime' => 73]);
    $this->get('/cookies')->assertOk()
        ->assertSee('inventory_session')->assertSee('73 minút')
        ->assertSee(auth()->guard('web')->getRecallerName())
        ->assertSee('400 dní')->assertSee('XSRF-TOKEN')
        ->assertSee('wa.sidebar.left.section')->assertSee('wa.sidebar.right.section')
        ->assertSee('wa_cookie_notice')->assertSee('180 dní')
        ->assertSee('Cony Group s.r.o.')->assertSee('53667247')
        ->assertSee('id="nastavenia"', false);
});

it('keeps the authenticated workspace and profile free of cookie controls', function () {
    $this->actingAs(User::factory()->create());
    foreach (['/dashboard', '/profile'] as $path) {
        $this->get($path)->assertOk()
            ->assertDontSee('Nastavenia cookies')
            ->assertDontSee('data-wa-cookie-notice', false)
            ->assertDontSee('js/cookie-notice.js', false)
            ->assertDontSee('css/cookie-notice.css', false);
    }
    $this->get('/cookies')->assertOk()->assertSee('Informácie o cookies')->assertDontSee('data-wa-cookie-notice', false);
    $this->getJson('/api/cms/projects')->assertOk()->assertDontSee('data-wa-cookie-notice');
});

it('documents the actual remember me cookie lifetime without submitting a live login form', function () {
    $guard = auth()->guard('web');
    $guard->login(User::factory()->create(), remember: true);
    $cookies = collect(app('cookie')->getQueuedCookies());
    $remember = $cookies->first(fn ($cookie) => $cookie->getName() === $guard->getRecallerName());

    expect($remember)->not->toBeNull()
        ->and(abs($remember->getExpiresTime() - time() - 400 * 86400))->toBeLessThan(5);
    $this->get('/cookies')->assertOk()->assertSee('400 dní');
});
