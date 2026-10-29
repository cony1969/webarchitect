<?php

namespace App\Models\Cms;

use App\Services\Cms\ComponentInheritance;

class Component extends Document
{
    protected $table = 'cms_components';

    public function getDocumentAttribute($value): array
    {
        $stored = is_array($value) ? $value : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        if (! array_key_exists('component_overrides', $stored)) return $stored;
        $inheritance = app(ComponentInheritance::class);
        $base = $inheritance->base($this);
        abort_unless($base, 422, 'Chýba základný komponent projektových nastavení.');
        return $inheritance->resolve($base->document, $stored);
    }

    public function setDocumentAttribute($value): void
    {
        $inheritance = app(ComponentInheritance::class);
        $base = $inheritance->base($this);
        // Never accept caller-supplied encoded overlays; derive them from validated content.
        $value = \App\Services\Cms\DocumentData::validate($value);
        unset($value['component_overrides']);
        $this->attributes['document'] = json_encode($base ? $inheritance->encode($base->document, $value) : $value, JSON_THROW_ON_ERROR);
    }
}
