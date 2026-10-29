<?php

namespace App\Services\Cms;

use App\Models\Cms\Component;

/** Project records contain a reference and an overlay, never another base definition. */
final class ComponentInheritance
{
    public function base(Component $component): ?Component
    {
        $id = $component->settings['base_component_id'] ?? null;
        if (! $id || ! $component->project_id) {
            return null;
        }

        return Component::whereNull('project_id')->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $component->user_id))->findOrFail($id);
    }

    public function encode(array $base, array $document): array
    {
        return array_replace(DocumentData::empty(), ['component_overrides' => $this->diff($this->pack($base), $this->pack($document))]);
    }

    public function resolve(array $base, array $stored): array
    {
        $packed = $this->pack($base);
        foreach ($stored['component_overrides']['keys']['elements']['keys'] ?? [] as $id => $change) {
            abort_if(! isset($packed['elements'][$id]) && isset($change['keys']), 422, 'Upravený prvok už v základnom komponente neexistuje. Projektové nastavenia zostali zachované; je potrebné zosúladiť štruktúru.');
        }
        $packed = $this->apply($packed, $stored['component_overrides']);
        $count = 0;
        $walk = function ($ref, array $stack = []) use (&$walk, $packed, &$count) {
            abort_if(++$count > 5000, 422, 'Komponent prekračuje limit obsahu.');
            if (is_string($ref)) return $ref;
            $id = $ref['node'];
            abort_if(in_array($id, $stack, true) || count($stack) > 48 || ! isset($packed['elements'][$id]), 422, 'Základná štruktúra komponentu sa zmenila. Skontrolujte projektové nastavenia.');
            $node = $packed['elements'][$id];
            return ['id' => $id, 'type' => $node['type'], 'attributes' => $node['attributes'], 'children' => array_map(fn ($child) => $walk($child, [...$stack, $id]), $node['children'])];
        };
        return DocumentData::validate(['schema_version' => 1, 'nodes' => array_map($walk, $packed['roots']), 'css' => $packed['css'], 'js' => $packed['js']]);
    }

    // The legacy editor omits IDs. Keep identities when it saves existing markup.
    public function identities(array $document, array $previous): array
    {
        $signature = function ($node) use (&$signature) {
            if (is_string($node)) return $node;
            return ['type' => $node['type'], 'attributes' => $node['attributes'], 'children' => array_map($signature, $node['children'])];
        };
        $walk = function (array $nodes, array $old) use (&$walk, $signature) {
            $matches = [];
            $used = [];
            // Match unchanged subtrees first, including ones moved by an insertion or reorder.
            foreach ($nodes as $i => $node) {
                if (! is_array($node)) continue;
                foreach ($old as $j => $previous) {
                    if (! isset($used[$j]) && is_array($previous) && $signature($node) === $signature($previous)) {
                        $matches[$i] = $j;
                        $used[$j] = true;
                        break;
                    }
                }
            }
            $pending = [];
            $available = [];
            foreach ($nodes as $i => $node) if (is_array($node) && ! isset($matches[$i])) $pending[$node['type']][] = $i;
            foreach ($old as $j => $node) if (is_array($node) && ! isset($used[$j])) $available[$node['type']][] = $j;
            foreach ($pending as $type => $indices) {
                // Ambiguous insertions receive new IDs rather than borrowing another element's identity.
                if (count($indices) !== count($available[$type] ?? [])) continue;
                foreach ($indices as $k => $i) $matches[$i] = $available[$type][$k];
            }
            foreach ($matches as $i => $j) {
                $nodes[$i]['id'] = $old[$j]['id'];
                $nodes[$i]['children'] = $walk($nodes[$i]['children'], $old[$j]['children']);
            }
            return $nodes;
        };
        $document['nodes'] = $walk($document['nodes'], $previous['nodes']);
        return $document;
    }

    private function pack(array $document): array
    {
        $elements = [];
        $walk = function ($node) use (&$walk, &$elements) {
            if (is_string($node)) return $node;
            $elements[$node['id']] = ['type' => $node['type'], 'attributes' => $node['attributes'], 'children' => array_map($walk, $node['children'])];
            return ['node' => $node['id']];
        };
        $roots = array_map($walk, $document['nodes']);
        return ['roots' => $roots, 'elements' => $elements, 'css' => $document['css'], 'js' => $document['js']];
    }

    private function diff(mixed $base, mixed $value): array
    {
        if ($base === $value) return [];
        if (! is_array($base) || ! is_array($value) || array_is_list($base) || array_is_list($value)) return ['value' => $value];
        $changes = [];
        foreach ($base as $key => $_) if (! array_key_exists($key, $value)) $changes[$key] = ['remove' => true];
        foreach ($value as $key => $item) {
            $change = array_key_exists($key, $base) ? $this->diff($base[$key], $item) : ['value' => $item];
            if ($change) $changes[$key] = $change;
        }
        return $changes ? ['keys' => $changes] : [];
    }

    private function apply(mixed $base, array $patch): mixed
    {
        if (array_key_exists('value', $patch)) return $patch['value'];
        if (isset($patch['keys']) && ! is_array($base)) $base = [];
        foreach ($patch['keys'] ?? [] as $key => $change) {
            if ($change['remove'] ?? false) unset($base[$key]);
            else $base[$key] = $this->apply($base[$key] ?? [], $change);
        }
        return $base;
    }
}
