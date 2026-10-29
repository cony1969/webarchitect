<?php

use App\Models\Cms\Component;
use App\Models\Cms\ComponentEntry;
use App\Models\User;
use App\Services\Cms\ComponentLibrary;
use App\Services\Cms\DocumentData;
use App\Services\Cms\DocumentStore;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->other = User::factory()->create();
    $this->store = app(DocumentStore::class);
    $this->project = $this->store->create('projects', $this->user, ['name' => 'Prvý web']);
    $this->page = $this->store->create('pages', $this->user, ['name' => 'Úvod', 'slug' => 'uvod', 'project_id' => $this->project->id]);
    $this->artisan('cms:install-bootstrap', ['--user' => $this->user->email])->assertSuccessful();
    $this->source = Component::whereNull('project_id')->where('user_id', $this->user->id)->sole();
    $this->payload = ['component_id' => $this->source->id, 'component_revision' => 1, 'project_id' => $this->project->id, 'page_id' => $this->page->id, 'page_revision' => 1, 'placement_id' => (string) Str::uuid()];
    $this->actingAs($this->user);
});

it('creates a project definition and renders the page from a reference instead of copied markup', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk()->assertJsonPath('data.placements_count', 1)->assertJsonPath('data.preview.objects.class', 'container');
    $local = Component::where('project_id', $this->project->id)->sole();
    expect($this->page->fresh()->document['nodes'][0])->toMatchArray(['type' => 'cms-component', 'attributes' => ['component_id' => $local->id, 'source_component_id' => $this->source->id]])
        ->and($local->settings['origin_component_id'])->toBe($this->source->id)->and($this->source->fresh()->revision)->toBe(1)->and(ComponentEntry::count())->toBe(1);
    $this->getJson('/api/cms/projects/'.$this->project->id)->assertOk()->assertJsonPath('data.overview.components_count', 1)->assertJsonPath('data.overview.components.0.id', $local->id);
    expect(app(ComponentLibrary::class)->catalog($this->user)['other'])->toBe([]);
});

it('keeps edited project versions independent and reuses them on another page', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $local = Component::where('project_id', $this->project->id)->sole();
    $source = app(ComponentLibrary::class)->legacy($local);
    $source['objects']['class'] = 'container-fluid';
    $this->postJson('/ui/components/editor', ['component_id' => $local->id, 'revision' => 1, 'base_revision' => 1, 'as_new' => false, 'name' => 'Široký kontajner', 'slug' => $local->slug, 'tab' => 'bootstrap', 'category' => 'Základné rozloženie', 'target_path' => 'cms', 'json_content' => json_encode($source)])->assertOk();
    $second = $this->store->create('pages', $this->user, ['name' => 'Kontakt', 'slug' => 'kontakt', 'project_id' => $this->project->id]);
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['page_id' => $second->id, 'placement_id' => (string) Str::uuid()]))->assertOk()->assertJsonPath('data.preview.objects.class', 'container-fluid');
    $this->getJson('/api/cms/page-composition/'.$this->page->id)->assertOk()->assertJsonPath('data.preview.objects.class', 'container-fluid');
    expect(Component::where('project_id', $this->project->id)->count())->toBe(1)->and($this->source->fresh()->document['nodes'][0]['attributes']['class'])->toBe('container')->and(ComponentEntry::count())->toBe(1);
});

it('copies an edited version from an existing project into an independent target project', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $local = Component::where('project_id', $this->project->id)->sole();
    $doc = $local->document;
    $doc['nodes'][0]['attributes']['class'] = 'container-fluid';
    $this->store->update('components', $this->user, $local->id, ['revision' => 1, 'document' => $doc]);
    $project = $this->store->create('projects', $this->user, ['name' => 'Druhý web']);
    $page = $this->store->create('pages', $this->user, ['name' => 'Domov', 'slug' => 'domov', 'project_id' => $project->id]);
    $this->getJson('/api/cms/component-placement/options')->assertOk()->assertJsonFragment(['id' => $local->id, 'name' => $local->name, 'revision' => 2, 'project_id' => $this->project->id, 'project_name' => 'Prvý web']);
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['component_id' => $local->id, 'component_revision' => 2, 'project_id' => $project->id, 'page_id' => $page->id]))->assertOk()->assertJsonPath('data.preview.objects.class', 'container-fluid');
    $copy = Component::where('project_id', $project->id)->sole();
    expect($copy->id)->not->toBe($local->id)->and($copy->settings['origin_component_id'])->toBe($local->id)->and($copy->revision)->toBe(1);
    $doc['nodes'][0]['attributes']['class'] = 'container';
    $this->store->update('components', $this->user, $local->id, ['revision' => 2, 'document' => $doc]);
    $this->getJson('/api/cms/page-composition/'.$page->id)->assertOk()->assertJsonPath('data.preview.objects.class', 'container-fluid');
});

it('handles request retries without inserting twice and rejects stale pages and sources', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk()->assertJsonPath('data.placements_count', 1);
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['placement_id' => (string) Str::uuid()]))->assertConflict();
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['placement_id' => (string) Str::uuid(), 'page_revision' => 2, 'component_revision' => 8]))->assertConflict();
    expect($this->page->fresh()->revision)->toBe(2)->and(Component::whereNotNull('project_id')->count())->toBe(1);
});

it('allows multiple uses of a definition while preserving distinct instance ids', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['page_revision' => 2, 'placement_id' => (string) Str::uuid()]))->assertOk()->assertJsonPath('data.placements_count', 2)->assertJsonPath('data.preview.objects.1.class', 'container');
    expect(Component::whereNotNull('project_id')->count())->toBe(1);
});

it('isolates source components target projects and pages by owner and project', function () {
    $foreignProject = $this->store->create('projects', $this->other, ['name' => 'Cudzí']);
    $foreignPage = $this->store->create('pages', $this->other, ['name' => 'Cudzia', 'slug' => 'cudzia', 'project_id' => $foreignProject->id]);
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['page_id' => $foreignPage->id]))->assertNotFound();
    $this->getJson('/api/cms/page-composition/'.$foreignPage->id)->assertNotFound();
    $this->actingAs($this->other)->postJson('/api/cms/component-placement', array_replace($this->payload, ['project_id' => $foreignProject->id, 'page_id' => $foreignPage->id]))->assertNotFound();
    $this->getJson('/api/cms/component-placement/options')->assertOk()->assertJsonMissing(['id' => $this->source->id])->assertJsonMissing(['id' => $this->project->id]);
    expect(Component::whereNotNull('project_id')->count())->toBe(0);
});

it('rejects inaccessible references and cycles without committing copied definitions', function () {
    $doc = DocumentData::empty();
    $doc['nodes'][] = ['id' => (string) Str::uuid(), 'type' => 'cms-component', 'attributes' => ['component_id' => $this->source->id], 'children' => []];
    $this->source->update(['document' => $doc]);
    $this->postJson('/api/cms/component-placement', $this->payload)->assertUnprocessable();
    expect(Component::whereNotNull('project_id')->count())->toBe(0)->and($this->page->fresh()->revision)->toBe(1);
});

it('links dependent component settings and resolves the complete graph in the target project', function () {
    $document = DocumentData::empty();
    $document['nodes'][] = ['id' => (string) Str::uuid(), 'type' => 'cms-component', 'attributes' => ['component_id' => $this->source->id], 'children' => []];
    $wrapper = $this->store->create('components', $this->user, ['name' => 'Obal', 'slug' => 'obal', 'document' => $document]);
    $this->postJson('/api/cms/component-placement', array_replace($this->payload, ['component_id' => $wrapper->id]))->assertOk()->assertJsonPath('data.preview.objects.class', 'container');
    expect(Component::where('project_id', $this->project->id)->count())->toBe(2);
    $local = Component::where('project_id', $this->project->id)->where('slug', 'obal')->sole();
    expect($local->document['nodes'][0]['attributes']['component_id'])->toBe($this->source->id);
    expect(json_decode($local->getRawOriginal('document'), true)['component_overrides'])->toBe([]);
    $child = Component::where('project_id', $this->project->id)->where('slug', $this->source->slug)->sole();
    $this->getJson('/api/cms/page-composition/'.$this->page->id)->assertOk()->assertJsonFragment(['id' => $child->id, 'name' => $child->name, 'revision' => 1, 'project_id' => $this->project->id]);
});

it('rolls back a definition that attempts to reference another owners component', function () {
    $foreign = $this->store->create('components', $this->other, ['name' => 'Cudzí komponent', 'slug' => 'cudzi']);
    $doc = DocumentData::empty();
    $doc['nodes'][] = ['id' => (string) Str::uuid(), 'type' => 'cms-component', 'attributes' => ['component_id' => $foreign->id], 'children' => []];
    $this->source->update(['document' => $doc]);
    $this->postJson('/api/cms/component-placement', $this->payload)->assertNotFound();
    expect(Component::whereNotNull('project_id')->count())->toBe(0)->and($this->page->fresh()->revision)->toBe(1);
});

it('stores only project differences and inherits later base changes without losing local settings', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $local = Component::where('project_id', $this->project->id)->sole();
    $raw = json_decode($local->getRawOriginal('document'), true);
    expect($raw['nodes'])->toBe([])->and($raw['component_overrides'])->toBe([])
        ->and($local->source_payload)->toBe([])->and($local->settings['base_component_id'])->toBe($this->source->id);
    $doc = $local->document;
    $doc['nodes'][0]['attributes']['class'] = 'container-fluid';
    $this->store->update('components', $this->user, $local->id, ['revision' => 1, 'document' => $doc]);
    $base = $this->source->document;
    $base['nodes'][0]['attributes']['title'] = 'Aktuálny základ';
    $base['nodes'][0]['children'][] = ['id' => (string) Str::uuid(), 'type' => 'p', 'attributes' => [], 'children' => ['Nový obsah']];
    $this->store->update('components', $this->user, $this->source->id, ['revision' => 1, 'document' => $base]);
    $this->getJson('/api/cms/page-composition/'.$this->page->id)->assertOk()
        ->assertJsonPath('data.preview.objects.class', 'container-fluid')
        ->assertJsonPath('data.preview.objects.title', 'Aktuálny základ')
        ->assertJsonPath('data.preview.objects.content.0.content', 'Nový obsah');
    expect($local->fresh()->revision)->toBe(2)->and(Component::whereNull('project_id')->where('user_id', $this->user->id)->count())->toBe(1);
});

it('keeps base node identities when saving through the component editor and rejects stale inherited edits', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $local = Component::where('project_id', $this->project->id)->sole();
    $oldId = $this->source->document['nodes'][0]['id'];
    $json = app(ComponentLibrary::class)->legacy($this->source);
    $json['objects']['title'] = 'Nový titulok';
    $payload = ['component_id' => $this->source->id, 'revision' => 1, 'as_new' => false, 'name' => $this->source->name, 'slug' => $this->source->slug, 'tab' => 'bootstrap', 'category' => 'Základné rozloženie', 'target_path' => 'bootstrap/zakladne-rozlozenie', 'json_content' => json_encode($json)];
    $this->postJson('/ui/components/editor', $payload)->assertOk();
    expect($this->source->fresh()->document['nodes'][0]['id'])->toBe($oldId)
        ->and($local->fresh()->document['nodes'][0]['attributes']['title'])->toBe('Nový titulok');
    $this->postJson('/ui/components/editor', array_replace($payload, ['component_id' => $local->id, 'base_revision' => 1]))->assertConflict();
    expect($local->fresh()->revision)->toBe(1);
});

it('reuses one settings record per base when inserting through a different project source', function () {
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $local = Component::where('project_id', $this->project->id)->sole();
    $project = $this->store->create('projects', $this->user, ['name' => 'Ďalší web']);
    $page = $this->store->create('pages', $this->user, ['name' => 'Domov', 'slug' => 'domov', 'project_id' => $project->id]);
    $target = array_replace($this->payload, ['project_id' => $project->id, 'page_id' => $page->id]);
    $this->postJson('/api/cms/component-placement', $target)->assertOk();
    $this->postJson('/api/cms/component-placement', array_replace($target, ['component_id' => $local->id, 'page_revision' => 2, 'placement_id' => (string) Str::uuid()]))->assertOk();
    expect(Component::where('project_id', $project->id)->count())->toBe(1);
});

it('keeps a local override on the same element when the base inserts or reorders siblings', function () {
    $base = $this->source->document;
    $first = ['id' => (string) Str::uuid(), 'type' => 'p', 'attributes' => ['title' => 'Prvý'], 'children' => ['Prvý text']];
    $second = ['id' => (string) Str::uuid(), 'type' => 'p', 'attributes' => ['title' => 'Druhý'], 'children' => ['Druhý text']];
    $base['nodes'][0]['children'] = [$first, $second];
    $this->source->update(['document' => $base]);
    $this->postJson('/api/cms/component-placement', $this->payload)->assertOk();
    $local = Component::where('project_id', $this->project->id)->sole();
    $doc = $local->document;
    $doc['nodes'][0]['children'][1]['attributes']['title'] = 'Vlastný druhý';
    $this->store->update('components', $this->user, $local->id, ['revision' => 1, 'document' => $doc]);
    $changed = $base;
    $changed['nodes'][0]['children'] = [$second, $first];
    array_unshift($changed['nodes'][0]['children'], ['id' => (string) Str::uuid(), 'type' => 'p', 'attributes' => [], 'children' => ['Nový prvý']]);
    $converted = DocumentData::fromLegacy(DocumentData::toLegacy($changed));
    $stable = app(\App\Services\Cms\ComponentInheritance::class)->identities($converted, $base);
    $this->source->update(['document' => $stable]);
    $result = $local->fresh()->document['nodes'][0]['children'];
    expect($result[1]['id'])->toBe($second['id'])->and($result[1]['attributes']['title'])->toBe('Vlastný druhý')
        ->and($result[0]['children'])->toBe(['Nový prvý'])->and($result[2]['id'])->toBe($first['id']);
});
