<?php

namespace App\Http\Controllers\UI;

use App\Http\Controllers\Controller;
use App\Services\UserUiState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProjectConfigController extends Controller
{
    public function saveProjects(Request $request, UserUiState $state): JsonResponse
    {
        $validated = $request->validate(['projects' => ['present', 'array', 'list', 'max:500']]);
        $this->validateItems($validated['projects'], 'projects');
        $state->save('projects', $validated['projects']);

        return response()->json(['success' => true]);
    }

    public function saveLayouts(Request $request, UserUiState $state): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['items' => 'Očakáva sa platný JSON zoznam.']);
        }
        if (! is_array($payload)) {
            throw ValidationException::withMessages(['items' => 'Očakáva sa JSON zoznam.']);
        }
        $items = $request->json()->all();
        Validator::make(['items' => $items], ['items' => ['present', 'array', 'list', 'max:500']])->validate();
        $this->validateItems($items, 'layouts');
        $state->save('layouts', $items);

        return response()->json(['success' => true]);
    }

    private function validateItems(array $items, string $type): void
    {
        $schema = app(UserUiState::class)->schema($type);
        $rules = [
            '*.id' => ['required', 'string', 'max:160', 'distinct'],
            '*.deleted_at' => ['nullable', 'date'],
        ];
        foreach ($schema['fields'] as $field) {
            $rules['*.'.$field['name']] = [$field['required'] ? 'required' : 'nullable', 'string', 'max:'.$field['max']];
        }
        $children = ['projects' => 'domains', 'domains' => 'pages'][$type] ?? null;
        if ($children) {
            $rules['*.'.$children] = ['present', 'array', 'list', 'max:500'];
        }
        Validator::make($items, $rules)->validate();
        if ($children) {
            foreach ($items as $item) {
                $this->validateItems($item[$children], $children);
            }
        }
    }
}
