<?php

namespace App\Http\Controllers\UI;

use App\Http\Controllers\Controller;
use App\Models\Cms\Component;
use App\Models\User;
use App\Services\Cms\ComponentLibrary;
use App\Services\Cms\ComponentStyleRows;
use App\Services\Cms\DocumentStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComponentEditorController extends Controller
{
    public function catalog(Request $request, ComponentLibrary $library): JsonResponse
    {
        return response()->json(['catalog' => $library->catalog($request->user(), true)]);
    }

    public function save(Request $request, ComponentLibrary $library, DocumentStore $store): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['prohibited'], 'component_id' => ['nullable', 'uuid'],
            'revision' => ['nullable', 'integer', 'min:1'], 'base_revision' => ['nullable', 'integer', 'min:1'], 'as_new' => ['required', 'boolean'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'target_path' => ['required', 'string', 'max:220', 'regex:#^[a-z0-9-]+(?:/[a-z0-9-]+)*$#'],
            'tab' => ['required', 'in:native,bootstrap,other'], 'category' => ['required', 'string', 'max:120'],
            'style_node' => ['sometimes', 'uuid'],
            'style_root' => ['required_with:style_rows', 'integer', 'min:0', 'max:4999'],
            'style_rows' => ['sometimes', 'array', 'max:200'],
            'style_rows.*.name' => ['nullable', 'string', 'max:128'],
            'style_rows.*.value' => ['nullable', 'string', 'max:20000'],
            'style_rows.*.pseudos' => ['sometimes', 'array', 'max:30'],
            'style_rows.*.pseudos.*' => ['string', 'max:40'],
            'json_content' => ['required', 'string', 'max:2000000'],
        ]);
        $source = json_decode($data['json_content'], true);
        if (! is_array($source) || ! is_array($source['objects'] ?? null) || ! count($source['objects'])) {
            throw ValidationException::withMessages(['json_content' => 'JSON musí obsahovať platné objekty komponentu v položke objects.']);
        }
        if (array_key_exists('style_rows', $data)) {
            if (! isset($data['style_root'])) {
                throw ValidationException::withMessages(['style_root' => 'Vyberte prvok pre CSS vlastnosti.']);
            }
            $styles = app(ComponentStyleRows::class);
            $source = isset($data['style_node']) ? $styles->applyToElement($source, $data['style_node'], $data['style_rows']) : $styles->apply($source, $data['style_root'], $data['style_rows']);
        }
        foreach (['css', 'js'] as $field) {
            if (isset($source[$field]) && ! is_string($source[$field])) {
                throw ValidationException::withMessages(['json_content' => 'Položky css a js musia byť text.']);
            }
        }
        $component = DB::transaction(function () use ($request, $library, $store, $data, $source) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $original = isset($data['component_id']) ? $store->query('components', $request->user())->findOrFail($data['component_id']) : null;
            if (! $data['as_new']) {
                abort_unless($original, 422, 'Najprv vyberte existujúci komponent alebo použite Uložiť ako nový.');
                abort_unless((int) $original->user_id === (int) $request->user()->id, 403, 'Spoločnú predlohu uložte ako nový vlastný komponent.');
                abort_unless(isset($data['revision']) && $original->revision === $data['revision'], 409, 'Komponent medzitým zmenil iný editor. Načítajte ho znovu.');
                abort_unless($data['slug'] === $original->slug, 422, 'Slug tejto definície je nemenný. Pre ďalšiu projektovú verziu použite Vložiť do projektu.');
            }
            $base = $original ? app(\App\Services\Cms\ComponentInheritance::class)->base($original) : null;
            if ($base) abort_unless(($data['base_revision'] ?? null) === $base->revision, 409, 'Základný komponent sa medzitým zmenil. Načítajte aktuálnu verziu pred uložením nastavení.');
            $path = $data['target_path'].'/'.$data['slug'].'.json';
            if ($original?->project_id && $data['as_new']) {
                abort(422, 'Projektový komponent vložte do ďalšieho projektu cez Vložiť do projektu.');
            }
            $scope = $original?->project_id ?? '';
            $duplicate = Component::withTrashed()->where('user_id', $request->user()->id)->where('scope_key', $scope)
                ->where(fn ($q) => $q->where('source_key', $path)->orWhere('slug', $data['slug']))
                ->when(! $data['as_new'] && $original, fn ($q) => $q->whereKeyNot($original->id))->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['slug' => 'Komponent s týmto slugom už existuje. Pre nový komponent zvoľte iný slug.']);
            }
            // Metadata in Properties is authoritative; the JSON keeps additional component fields.
            $source = array_replace($source, ['name' => trim($data['name']), 'slug' => $data['slug'], 'tab' => $data['tab']]);
            $payload = array_replace($data, [
                'name' => trim($data['name']), 'source_payload' => $source,
                'document_css' => $source['css'] ?? '', 'document_js' => $source['js'] ?? '',
                'component_id' => $data['as_new'] ? null : $original->id,
            ]);

            return $library->saveImport($request->user(), $payload, $source['objects'], $path);
        });

        return response()->json(['success' => true, 'data' => $library->editorData($component), 'catalog' => $library->catalog($request->user(), true)]);
    }
}
