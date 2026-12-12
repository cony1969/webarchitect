<?php

use App\Models\User;
use App\Models\UserSetting;
use App\Services\UserUiState;
use Illuminate\Support\Facades\File;

it('protects every editor mutation from guests', function (string $uri) {
    $this->postJson($uri, [])->assertUnauthorized();
})->with(['/api/ui/save-projects', '/api/ui/save-layouts', '/profile/save-tabs', '/sidebar/resize', '/sidebar/save-setting', '/ui/components/import-html', '/ui/components/load', '/ui/components/archive']);

it('requires a csrf token for authenticated mutations', function () {
    $this->actingAs(User::factory()->create());
    // The framework bypasses CSRF only in test mode; exercise its real HTTP branch.
    $this->app['env'] = 'production';
    $this->postJson('/api/ui/save-projects', ['projects' => []])->assertStatus(419);
});

it('keeps projects layouts and their deletion history inside the current account', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $project = ['id' => 'audit-project', 'name' => 'Audit', 'domains' => [
        ['id' => 'audit-domain', 'name' => 'example.invalid', 'pages' => [['id' => 'audit-page', 'name' => 'index']]],
    ]];
    $this->actingAs($first)->postJson('/api/ui/save-projects', ['user_id' => $second->id, 'projects' => [$project]])->assertOk();
    $this->postJson('/api/ui/save-layouts', [['id' => 'audit-layout', 'name' => 'Audit layout']])->assertOk();
    $this->assertDatabaseMissing('user_settings', ['user_id' => $second->id, 'name' => 'ui_projects']);
    $this->actingAs($second);
    expect(collect(app(UserUiState::class)->read('projects'))->contains('id', 'audit-project'))->toBeFalse();
    expect(collect(app(UserUiState::class)->read('layouts'))->contains('id', 'audit-layout'))->toBeFalse();
    $this->actingAs($first)->postJson('/api/ui/save-projects', ['projects' => []])->assertOk();
    $removed = collect(app(UserUiState::class)->read('projects'))->firstWhere('id', 'audit-project');
    expect($removed['deleted_at'])->not->toBeNull();
    expect($removed['domains'][0]['pages'][0]['name'])->toBe('index');
});

it('rejects malformed editor data without changing stored state', function () {
    $this->actingAs(User::factory()->create());
    $this->postJson('/api/ui/save-projects', ['projects' => [['id' => 'x', 'name' => '', 'domains' => []]]])->assertUnprocessable();
    $this->postJson('/api/ui/save-layouts', ['unexpected' => 'object'])->assertUnprocessable();
    $this->call('POST', '/api/ui/save-layouts', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{broken')->assertUnprocessable();
    $this->postJson('/sidebar/resize', ['width' => '1;window.injected=true'])->assertUnprocessable();
    $this->postJson('/sidebar/save-setting', ['name' => 'ui_projects', 'value' => 'forged'])->assertUnprocessable();
    $this->postJson('/profile/save-tabs', ['tabs' => 'invalid', 'activeTab' => 'x'])->assertUnprocessable();
    $this->postJson('/profile/save-tabs', ['tabs' => [['id' => 'x', 'title' => 'x', 'mode' => 'page', 'route' => 'javascript:alert(1)']], 'activeTab' => 'x'])->assertUnprocessable();
    $this->assertDatabaseMissing('user_settings', ['user_id' => auth()->id(), 'name' => 'ui_projects']);
});

it('keeps imported components private and shared templates unchanged', function () {
    $this->app->useStoragePath(sys_get_temp_dir().'/webarchitect-audit-unit-'.bin2hex(random_bytes(8)));
    $first = User::factory()->create();
    $second = User::factory()->create();
    $shared = hash_file('sha256', config_path('ui/content/components.json'));
    $this->actingAs($first)->postJson('/ui/components/import-html', [
        'name' => 'Private audit', 'slug' => 'private-audit', 'tab' => 'other', 'html' => '<p>Private</p>',
    ])->assertOk();
    $this->postJson('/ui/components/load', ['slug' => 'private-audit'])->assertJsonPath('exists', true);
    $this->postJson('/ui/components/archive', ['tab' => 'other', 'category' => 'Menu', 'id' => 'import-private-audit'])->assertOk();
    expect(json_encode(app(UserUiState::class)->components()))->not->toContain('private-audit');
    $this->postJson('/ui/components/load', ['slug' => 'private-audit'])->assertJsonPath('exists', true);
    $this->actingAs($second)->postJson('/ui/components/load', ['slug' => 'private-audit'])->assertJsonPath('exists', false);
    expect(hash_file('sha256', config_path('ui/content/components.json')))->toBe($shared);
    $this->assertDatabaseMissing('user_settings', ['user_id' => $second->id, 'name' => 'component_library']);
    File::deleteDirectory(storage_path());
});

it('escapes stored names and applies private response headers', function () {
    $this->actingAs(User::factory()->create());
    UserSetting::set('ui_projects', json_encode([['id' => 'p', 'name' => '</script><script>window.injected=true</script>', 'domains' => []]]));
    $this->get('/dashboard')->assertOk()
        ->assertDontSee('</script><script>window.injected=true</script>', false)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('validates every list configuration used by its renderer and form', function () {
    foreach (['projects', 'domains', 'pages', 'layouts', 'components'] as $type) {
        expect(app(UserUiState::class)->schema($type)['fields'][0]['component'])->toBe('text');
    }
});

it('redirects the configured production site to https', function () {
    $this->app['env'] = 'production';
    $this->get('http://webarchitect/login')->assertStatus(308)->assertRedirect('https://webarchitect/login');
});

it('recovers the workspace from malformed legacy tab settings', function () {
    $this->actingAs(User::factory()->create());
    UserSetting::set('open_canvas_tabs', json_encode(['tabs' => 'broken', 'activeTab' => "bad'key"]));
    $this->get('/dashboard')->assertOk()->assertSee('Hlavný web - Layout');
});
