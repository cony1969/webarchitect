<?php

use App\Models\Cms\Component;
use App\Models\User;
use App\Services\Cms\ComponentLibrary;
use App\Services\Cms\DocumentData;
use App\Services\Cms\DocumentStore;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->component = app(DocumentStore::class)->create('components', $this->user, [
        'name' => 'Panel', 'slug' => 'panel',
        'document' => DocumentData::fromLegacy(['type' => 'div', 'class' => 'card', 'content' => [
            ['type' => 'h2', 'content' => 'Prehľad'],
            ['type' => 'div', 'content' => [['type' => 'button', 'class' => 'btn btn-primary', 'content' => 'Pridať']]],
        ]]),
    ]);
    $this->payload = ['component_id' => $this->component->id, 'revision' => 1, 'as_new' => false, 'name' => 'Panel', 'slug' => 'panel', 'tab' => 'bootstrap', 'category' => 'Zobrazenie dát a Prvky', 'target_path' => 'other'];
});

it('exposes all existing node identities and preserves explicit IDs through a save and reload', function () {
    $library = app(ComponentLibrary::class);
    $source = $library->legacy($this->component);
    $old = $this->component->document;
    expect($source['objects']['editor_id'])->toBe($old['nodes'][0]['id']);
    $button = &$source['objects']['content'][1]['content'][0];
    $id = $button['editor_id'];
    $button['class'] = 'btn btn-danger';
    $button['content'] = 'Odstrániť';
    $this->postJson('/ui/components/editor', $this->payload + ['json_content' => json_encode($source)])->assertOk();
    $saved = $this->component->fresh()->document['nodes'][0];
    expect($saved['id'])->toBe($old['nodes'][0]['id'])
        ->and($saved['children'][1]['children'][0]['id'])->toBe($id)
        ->and($saved['children'][1]['children'][0]['attributes']['class'])->toBe('btn btn-danger')
        ->and($saved['children'][0]['children'])->toBe(['Prehľad'])
        ->and($saved['children'][1]['children'][0]['attributes'])->not->toHaveKey('editor_id');
    $reloaded = $this->postJson('/ui/components/load', ['item_path' => 'cms/'.$this->component->id.'.json'])->assertOk()->json('data.content');
    expect(json_decode($reloaded, true)['objects']['content'][1]['content'][0]['editor_id'])->toBe($id);
});

it('applies validated CSS and pseudo rules to the selected descendant rather than the root', function () {
    $source = app(ComponentLibrary::class)->legacy($this->component);
    $id = $source['objects']['content'][1]['content'][0]['editor_id'];
    $this->postJson('/ui/components/editor', $this->payload + ['json_content' => json_encode($source), 'style_root' => 3, 'style_node' => $id, 'style_rows' => [
        ['name' => 'color', 'value' => 'red'], ['name' => 'color', 'value' => 'blue', 'pseudos' => [':hover']],
    ]])->assertOk();
    $root = $this->component->fresh()->document['nodes'][0];
    expect($root['attributes'])->not->toHaveKey('style')
        ->and($root['children'][0]['attributes'])->not->toHaveKey('style')
        ->and($root['children'][1]['children'][0]['attributes']['style'])->toBe('color: red;')
        ->and($root['children'][1]['children'][0]['attributes']['style_rules'][0]['value'])->toBe('blue');
});

it('keeps a project override attached when explicit identities move across parent elements', function () {
    $store = app(DocumentStore::class);
    $project = $store->create('projects', $this->user, ['name' => 'Web']);
    $local = app(\App\Services\Cms\ProjectComponents::class)->useIn($this->user, $this->component, $project);
    $doc = $local->document;
    $id = $doc['nodes'][0]['children'][1]['children'][0]['id'];
    $doc['nodes'][0]['children'][1]['children'][0]['attributes']['title'] = 'Vlastné nastavenie';
    $store->update('components', $this->user, $local->id, ['revision' => 1, 'document' => $doc]);
    $source = app(ComponentLibrary::class)->legacy($this->component);
    $button = array_pop($source['objects']['content'][1]['content']);
    array_unshift($source['objects']['content'], $button);
    $this->postJson('/ui/components/editor', $this->payload + ['json_content' => json_encode($source)])->assertOk();
    expect($local->fresh()->document['nodes'][0]['children'][0]['id'])->toBe($id)
        ->and($local->fresh()->document['nodes'][0]['children'][0]['attributes']['title'])->toBe('Vlastné nastavenie');
});

it('rejects duplicate malformed and nonexistent selected identities without writing', function () {
    $source = app(ComponentLibrary::class)->legacy($this->component);
    $source['objects']['content'][0]['editor_id'] = $source['objects']['editor_id'];
    $this->postJson('/ui/components/editor', $this->payload + ['json_content' => json_encode($source)])->assertUnprocessable();
    $source['objects']['content'][0]['editor_id'] = ['invalid'];
    $this->postJson('/ui/components/editor', $this->payload + ['json_content' => json_encode($source)])->assertUnprocessable();
    $source = app(ComponentLibrary::class)->legacy($this->component);
    $this->postJson('/ui/components/editor', $this->payload + ['json_content' => json_encode($source), 'style_root' => 0, 'style_node' => (string) Str::uuid(), 'style_rows' => []])->assertUnprocessable();
    expect($this->component->fresh()->revision)->toBe(1);
});
