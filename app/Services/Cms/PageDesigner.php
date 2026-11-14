<?php

namespace App\Services\Cms;

use App\Models\Cms\Component;
use App\Models\Cms\Page;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PageDesigner
{
    public function __construct(private PageComposition $composition, private DocumentStore $store, private ProjectComponents $components, private LayoutEditor $layouts) {}

    public function find(User $user, string $id): Page
    {
        return Page::where('user_id', $user->id)->with('project', 'domain')->findOrFail($id);
    }

    public function catalog(User $user, Page $page): array
    {
        $catalog = $this->layouts->catalog($user);
        $library = app(ComponentLibrary::class);
        $locals = Component::where('user_id', $user->id)->where('project_id', $page->project_id)->get();
        foreach ($locals as $local) {
            $base = $local->settings['base_component_id'] ?? null;
            $catalog['components'] = array_values(array_filter($catalog['components'], fn ($c) => $c['id'] !== $base));
            $doc = $local->document;
            $catalog['components'][] = ['id' => $local->id, 'base_component_id' => $base, 'name' => $local->name, 'revision' => $local->revision, 'project_id' => $local->project_id, 'category' => $library->editorData($local)['category'], 'is_menu' => $library->hasMenu($local), 'item_path' => 'cms/'.$local->id.'.json', 'root_count' => count($doc['nodes']), 'is_container' => count($doc['nodes']) === 1 && preg_match('/(?:^|\s)container(?:-\w+)?(?:\s|$)/', $doc['nodes'][0]['attributes']['class'] ?? ''), 'content_target' => count($doc['nodes']) === 1 && in_array($doc['nodes'][0]['type'], ['div','section','article','main','nav','aside','header','footer']) ? 'root' : null];
        }
        return $catalog;
    }

    public function preview(User $user, Page $page, array $document): array
    {
        $resolved = $this->composition->resolve($user, DocumentData::validate($document), $page->project_id, true);
        $resolved['preview']['css'] = app(BootstrapPalette::class)->css($page->domain?->settings['bootstrap']['colors'] ?? [])."\n".$resolved['preview']['css'];
        return $resolved;
    }

    public function data(User $user, Page $page): array
    {
        return array_merge($this->composition->page($user, $page), $this->preview($user, $page, $page->document), ['document' => $page->document, 'shared' => false, 'layout_id' => $page->settings['layout_id'] ?? null]);
    }

    public function layout(User $user, Page $page, string $id): array
    {
        $layout = $this->layouts->find($user, $id);
        $document = $layout->document;
        $map = function ($node) use (&$map) {
            if (is_string($node)) return $node;
            $node['id'] = (string) Str::uuid();
            $node['children'] = array_map($map, $node['children']);
            return $node;
        };
        $document['nodes'] = array_map($map, $document['nodes']);
        return array_merge(['document' => $document, 'layout_id' => $layout->id, 'layout_revision' => $layout->revision], $this->preview($user, $page, $document));
    }

    public function settings(User $user, Page $page, string $id, int $revision): Component
    {
        return DB::transaction(function () use ($user, $page, $id, $revision) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $current = $this->find($user, $page->id);
            abort_unless($current->revision === $revision, 409, 'Stránka sa medzitým zmenila. Načítajte aktuálnu verziu.');
            $source = $this->composition->component($user, $id, $current->project_id);
            abort_unless($current->project, 422, 'Stránka musí patriť projektu.');
            return $this->components->useIn($user, $source, $current->project);
        });
    }

    public function save(User $user, Page $page, array $data): Page
    {
        return DB::transaction(function () use ($user, $page, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $current = $this->find($user, $page->id);
            abort_unless($current->revision === $data['revision'], 409, 'Stránka sa medzitým zmenila. Rozpracované zmeny zostali v editore.');
            abort_unless($current->project, 422, 'Stránka musí patriť projektu.');
            $document = DocumentData::validate($data['document']);
            $this->preview($user, $current, $document);
            $map = function ($node) use (&$map, $user, $current) {
                if (is_string($node)) return $node;
                if ($node['type'] === 'cms-component') {
                    $source = $this->composition->component($user, $node['attributes']['component_id'] ?? '', $current->project_id);
                    $node['attributes']['component_id'] = $this->components->useIn($user, $source, $current->project)->id;
                }
                $node['children'] = array_map($map, $node['children']);
                return $node;
            };
            $document['nodes'] = array_map($map, $document['nodes']);
            $settings = $current->settings ?? [];
            if (!empty($data['layout_id'])) {
                $layout = $this->layouts->find($user, $data['layout_id']);
                $settings['layout_id'] = $layout->id;
            }
            return $this->store->update('pages', $user, $page->id, ['revision' => $data['revision'], 'name' => $data['name'], 'document' => $document, 'settings' => $settings]);
        });
    }
}
