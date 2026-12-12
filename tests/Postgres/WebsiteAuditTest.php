<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('submits account credentials by POST even without JavaScript', function ($path) {
    $html = $this->get($path)->assertOk()->getContent();
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $form = (new DOMXPath($dom))->query('//form[@data-wa-account-form]')->item(0);
    expect($form)->not->toBeNull();
    expect($form->getAttribute('method'))->toBe('POST')
        ->and($form->getAttribute('action'))->toBe(url($path))
        ->and($form->getAttribute('hx-select'))->toBe('[data-wa-form-container]')
        ->and($form->getAttribute('hx-target'))->toBe('closest [data-wa-form-container]')
        ->and($form->getAttribute('hx-swap'))->toBe('outerHTML')
        ->and($form->hasAttribute('novalidate'))->toBeTrue();
})->with(['/login', '/register']);

it('uses PATCH in both versions of the profile form and escapes account data', function () {
    $user = User::factory()->create(['name' => '</template><script>alert(1)</script>']);
    $this->actingAs($user);
    foreach (['/profile', '/dashboard'] as $path) {
        $html = $this->get($path)->assertOk()->getContent();
        expect($html)->toContain('name="_method" value="PATCH"', 'data-wa-form-container')
            ->not->toContain($user->name);
    }
    $this->get('/profile')->assertSee('name="viewport"', false)->assertSee('<title>Nastavenia profilu', false);
});

it('redirects an HTMX registration to the complete dashboard', function () {
    $this->withHeader('HX-Request', 'true')->post('/register', [
        'name' => 'Audit user', 'email' => 'audit@example.test',
        'password' => 'secure-password', 'password_confirmation' => 'secure-password',
    ])->assertNoContent()->assertHeader('HX-Redirect', route('dashboard'));
    $this->assertAuthenticated();
});

it('keeps ordinary registration and HTMX login redirects working', function () {
    $user = User::factory()->create();
    $this->withHeader('HX-Request', 'true')->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertNoContent()->assertHeader('HX-Redirect', route('dashboard'));
    $this->assertAuthenticatedAs($user);
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    $this->flushHeaders();
    $this->post('/register', ['name' => 'Normal', 'email' => 'normal@example.test', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertRedirect('/dashboard');
});

it('shows invalid login details in the replaceable form without echoing passwords', function () {
    $user = User::factory()->create();
    $secret = 'do-not-echo-this-password';
    $this->withHeader('HX-Request', 'true')->from('/login')->post('/login', ['email' => $user->email, 'password' => $secret])
        ->assertRedirect('/login')->assertSessionHasErrors('email');
    $this->assertGuest();
    $html = $this->withCookie(config('session.cookie'), session()->getId())->get('/login')->assertOk()->getContent();
    expect($html)->toContain('aria-invalid="true"', 'aria-describedby="email-error"', 'id="email-error"')
        ->toContain('Nesprávna e-mailová adresa alebo heslo.')
        ->not->toContain($secret);
});

it('returns profile validation from a canvas tab to the profile form', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withHeader('HX-Request', 'true')->from('/dashboard')->patch('/profile', ['name' => '', 'email' => 'invalid'])
        ->assertRedirect('/profile')->assertSessionHasErrors(['name', 'email']);
    $this->withCookie(config('session.cookie'), session()->getId())->get('/profile')->assertOk()->assertSee('aria-invalid="true"', false);
    expect($user->fresh()->email)->toBe($user->email);
});

it('updates only the authenticated profile with the submitted method override', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($user)->post('/profile', ['_method' => 'PATCH', 'name' => 'Changed', 'email' => $user->email])
        ->assertRedirect('/profile')->assertSessionHasNoErrors();
    expect($user->fresh()->name)->toBe('Changed')->and($other->fresh()->name)->toBe($other->name);
});

it('rejects malformed sidebar dimensions without writing any preferences', function ($value) {
    $this->actingAs(User::factory()->create())->postJson('/sidebar/resize', ['width' => $value, 'top_height' => 300])
        ->assertUnprocessable()->assertJsonValidationErrors('width');
    expect(DB::table('user_settings')->count())->toBe(0);
})->with([['text'], [[1]], [-1], [10001], [1.5]]);

it('keeps valid sidebar sizes within the current account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($user)->postJson('/sidebar/resize', ['width' => 320, 'right_width' => '280', 'top_height' => 0])
        ->assertOk()->assertSessionHas('sidebar_width', 320);
    $this->getJson('/sidebar/resizer-db-state')->assertOk()->assertJsonPath('db_state.sidebar_width', '320');
    $this->postJson('/sidebar/resize', ['width' => 500, 'user_id' => $other->id])->assertUnprocessable();
    expect(DB::table('user_settings')->where('user_id', $other->id)->count())->toBe(0);
    $this->actingAs($other)->getJson('/sidebar/resizer-db-state')->assertExactJson(['status' => 'ok', 'db_state' => []]);
});

it('adds browser protections and prevents caching dynamic responses', function ($path) {
    $response = $this->get($path)->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
})->with(['/', '/login', '/cookies', '/missing-audit-page', '/api/cms/projects']);

it('keeps authenticated content and error pages out of search results', function () {
    $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->getJson('/api/cms/projects')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    $this->get('/missing-audit-page')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('enforces CSRF on account and preference writes', function () {
    $this->actingAs(User::factory()->create());
    $this->app['env'] = 'production';
    foreach (['/logout', '/sidebar/resize', '/api/cms/projects'] as $path) {
        $this->post($path)->assertStatus(419);
    }
    $this->patch('/profile')->assertStatus(419);
    expect(DB::table('user_settings')->count())->toBe(0);
});

it('rejects passwords that bcrypt would truncate or fail to hash', function ($password) {
    $this->postJson('/register', ['name' => 'Invalid password', 'email' => 'invalid@example.test', 'password' => $password, 'password_confirmation' => $password])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([str_repeat('a', 73), str_repeat('á', 37), "password\0suffix"]);

it('also validates password values on reset and authenticated password changes', function () {
    $user = User::factory()->create();
    $original = $user->password;
    $password = str_repeat('a', 73);
    $token = Illuminate\Support\Facades\Password::createToken($user);
    $this->postJson('/reset-password', ['email' => $user->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->actingAs($user)->put('/password', ['current_password' => 'password', 'password' => $password, 'password_confirmation' => $password])
        ->assertSessionHasErrorsIn('updatePassword', 'password');
    expect($user->fresh()->password)->toBe($original);
});

it('accepts all 72 bytes of a valid bcrypt password', function () {
    $password = str_repeat('a', 72);
    $this->post('/register', ['name' => 'Valid password', 'email' => 'valid@example.test', 'password' => $password, 'password_confirmation' => $password])
        ->assertRedirect('/dashboard')->assertSessionHasNoErrors();
    expect(Illuminate\Support\Facades\Hash::check($password, User::sole()->password))->toBeTrue();
});

it('reports unavailable production mail instead of claiming a password email was sent', function () {
    $user = User::factory()->create();
    config(['mail.default' => 'log']);
    $this->app['env'] = 'production';
    $this->withSession(['_token' => 'audit-csrf'])->from('/forgot-password')->post('/forgot-password', ['email' => $user->email, '_token' => 'audit-csrf'])
        ->assertRedirect('/forgot-password')->assertSessionHasErrors('email')
        ->assertSessionMissing('status');
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

it('still sends password reset notifications through a configured test mailer', function () {
    Illuminate\Support\Facades\Notification::fake();
    $user = User::factory()->create();
    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')->assertSessionHasNoErrors();
    Illuminate\Support\Facades\Notification::assertSentTo($user, Illuminate\Auth\Notifications\ResetPassword::class);
});

it('renders password account screens in Slovak with a working way back', function () {
    $this->get('/forgot-password')->assertOk()->assertSee('Odoslať odkaz na obnovu hesla')->assertSee(route('login'), false);
    $this->get('/reset-password/audit-token')->assertOk()->assertSee('Potvrdenie hesla')->assertSee('Obnoviť heslo');
});

it('rejects executable legacy preview URLs without saving the tabs', function ($route) {
    $this->actingAs(User::factory()->create())->postJson('/profile/save-tabs', ['tabs' => [['id' => 'unsafe', 'mode' => 'page', 'route' => $route]], 'activeTab' => 'unsafe'])
        ->assertUnprocessable()->assertJsonValidationErrors('tabs.0.route');
    expect(DB::table('user_settings')->count())->toBe(0);
})->with(['javascript:parent.alert(1)', 'data:text/html,<script>alert(1)</script>', '//external.example.test', "https://example.test/\nscript", 'mailto:audit@example.test']);

it('retains safe legacy routes inside an iframe with scripts and forms disabled', function () {
    $tabs = [['id' => 'safe', 'mode' => 'page', 'route' => 'https://example.test/page']];
    $this->actingAs(User::factory()->create())->postJson('/profile/save-tabs', ['tabs' => $tabs, 'activeTab' => 'safe'])->assertOk();
    $html = $this->get('/dashboard')->assertOk()->getContent();
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $frame = (new DOMXPath($dom))->query('//iframe[@data-wa-legacy-preview]')->item(0);
    expect($frame)->not->toBeNull();
    expect($frame->hasAttribute('sandbox'))->toBeTrue()
        ->and($frame->getAttribute('sandbox'))->toBe('')
        ->and($frame->getAttribute('referrerpolicy'))->toBe('no-referrer')
        ->and($frame->getAttribute('title'))->toBe('Náhľad stránky');
});
