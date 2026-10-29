<?php

use App\Models\Cms\ComponentEntry;
use App\Models\User;
use App\Services\Cms\ComponentLibrary;
use App\Services\Cms\LayoutEditor;

it('exposes every layout component under its category and opens the exact definition by UUID', function () {
    $user = User::factory()->create();
    $this->artisan('cms:install-layouts', ['--user' => $user->email])->assertSuccessful();
    $library = app(ComponentLibrary::class);
    $items = collect($library->catalog($user, true)['bootstrap'])->flatMap(fn ($group) => $group['items']);
    foreach (app(LayoutEditor::class)->catalog($user)['components'] as $component) {
        $matches = $items->where('path', 'cms/'.$component['id'].'.json');
        expect($matches)->toHaveCount(1);
        expect($library->find($user, $matches->first()['path'])->id)->toBe($component['id']);
    }
    // A missing catalog entry must not hide an existing named-layout definition.
    $entry = ComponentEntry::where('user_id', $user->id)->where('category', 'Formuláre')->firstOrFail();
    $id = $entry->component_id;
    $entry->delete();
    $forms = collect($library->catalog($user, true)['bootstrap'])->firstWhere('category', 'Formuláre');
    expect(collect($forms['items'])->where('path', 'cms/'.$id.'.json'))->toHaveCount(1);
});
