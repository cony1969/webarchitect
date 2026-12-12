<?php

namespace App\Services;

use App\Models\UserSetting;
use Illuminate\Support\Facades\Validator;

class UserUiState
{
    public function schema(string $type): array
    {
        $schema = json_decode(file_get_contents(config_path('ui/lists/'.$type.'.json')), true, flags: JSON_THROW_ON_ERROR);
        Validator::make($schema, [
            'title' => ['required', 'string'],
            'actions' => ['required', 'array', 'list'],
            'actions.*' => ['in:create,update,soft-delete', 'distinct'],
            'fields' => ['required', 'array', 'list', 'size:1'],
            'fields.*.name' => ['required', 'in:name'],
            'fields.*.label' => ['required', 'string'],
            'fields.*.component' => ['required', 'in:text'],
            'fields.*.required' => ['required', 'boolean'],
            'fields.*.max' => ['required', 'integer', 'between:1,255'],
        ])->validate();

        return $schema;
    }

    public function read(string $name): array
    {
        $saved = UserSetting::get('ui_'.$name);
        if ($saved !== null) {
            return json_decode($saved, true) ?: [];
        }
        $path = config_path('ui/content/'.$name.'.json');
        $legacy = is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];

        return $name === 'projects' ? ($legacy['user_'.auth()->id()] ?? []) : $legacy;
    }

    public function save(string $name, array $items): void
    {
        $items = $this->retainDeleted($this->read($name), $items);
        UserSetting::set('ui_'.$name, json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function retainDeleted(array $old, array $new): array
    {
        $known = array_column($new, null, 'id');
        foreach ($old as $item) {
            if (! isset($known[$item['id']])) {
                $item['deleted_at'] ??= now()->toIso8601String();
                $new[] = $item;
            }
        }
        foreach ($new as &$item) {
            $previous = collect($old)->firstWhere('id', $item['id']);
            foreach (['domains', 'pages'] as $children) {
                if (isset($item[$children])) {
                    $item[$children] = $this->retainDeleted($previous[$children] ?? [], $item[$children]);
                }
            }
        }

        return $new;
    }

    public function components(bool $includeDeleted = false): array
    {
        $shared = config('ui.components', []);
        $private = json_decode(UserSetting::get('component_library', '{}'), true) ?: [];
        foreach ($private as $tab => $groups) {
            foreach ($groups as $group) {
                $index = null;
                foreach ($shared[$tab] ?? [] as $i => $existing) {
                    if ($existing['category'] === $group['category']) {
                        $index = $i;
                        break;
                    }
                }
                if ($index === null) {
                    $shared[$tab][] = $group;
                } else {
                    foreach ($group['items'] as $item) {
                        $items = &$shared[$tab][$index]['items'];
                        $items = array_values(array_filter($items, fn ($old) => empty($item['path']) || ($old['path'] ?? null) !== $item['path']));
                        $items[] = $item;
                        unset($items);
                    }
                }
            }
        }
        if (! $includeDeleted) {
            $archive = json_decode(UserSetting::get('component_archive', '{}'), true) ?: [];
            foreach ($shared as $tab => &$groups) {
                foreach ($groups as &$group) {
                    $group['items'] = array_values(array_filter($group['items'] ?? [], fn ($item) => ! isset($archive[$tab.'|'.$group['category'].'|'.$item['id']])));
                }
                unset($group);
            }
        }

        return $shared;
    }
}
