@props(['storeName'=>'layoutEditor'])
<template x-if="$store.{{ $storeName }}.current"><div class="wa-project-properties" x-data="waDesignerProperties('{{ $storeName }}')" style="padding:20px 0">
    <fieldset :disabled="draft.loading || draft.saving || !draft.loaded">
        <label class="wa-project-field">{{ $storeName === 'pagePreview' ? 'Názov stránky' : 'Názov layoutu' }}<input type="text" maxlength="160" x-model="draft.form.name"></label>
        <p class="wa-project-muted mt-2">Verzia <span x-text="draft.revision"></span></p><hr>
        <h3 class="wa-project-properties-title" x-text="nodes.length > 1 ? 'Spoločné vlastnosti · '+nodes.length+' objektov' : 'Vybraný objekt'"></h3>
        <p class="wa-project-muted" x-show="!nodes.length">Vyberte objekt v náhľade. Cmd/Ctrl+klik umožní vybrať viac objektov.</p>
        <template x-if="node"><div><p x-text="store.rows(store.activeKey).find(row=>row.id===node.id)?.label"></p>
            <template x-if="node.type==='cms-component'"><div><button type="button" class="btn wa-project-secondary w-100 mb-2" @click="store.openComponent(store.activeKey)">Upraviť vnútorné prvky</button>@if($storeName==='pagePreview')<button type="button" class="btn wa-project-secondary w-100 mb-2" x-show="store.catalog.components.find(c=>c.id===node.attributes.component_id)?.is_menu" @click="store.openComponent(store.activeKey,true)">Položky menu…</button>@endif</div></template>
            <template x-if="store.textEditable(store.activeKey)"><label class="wa-project-field">Text<textarea data-designer-node-editor rows="4" :value="store.text(store.activeKey)" @input="store.setText(store.activeKey,$event.target.value)"></textarea></label></template>
            <template x-if="node.type==='a'"><label class="wa-project-field mt-2">Adresa odkazu<input type="text" :value="node.attributes.href || ''" @change="node.attributes.href=$event.target.value;store.changed(store.activeKey)"></label></template>
            <template x-if="node.type!=='cms-component'"><label class="wa-project-field mt-2">HTML id / kotva<input type="text" :value="node.attributes.id || ''" @change="node.attributes.id=$event.target.value;store.changed(store.activeKey)"></label></template>
            <template x-if="node.type!=='cms-component'"><label class="wa-project-field mt-2">Názov oblasti<input type="text" x-model="node.attributes.editor_label" @input="store.changed(store.activeKey)"></label></template>
        </div></template>
        <button x-show="canWidth" type="button" class="btn wa-project-secondary w-100 mt-2" :aria-pressed="nodes.length && nodes.every(n=>n.attributes.full_width)" @click="toggle('full_width')">↔ Celá šírka rodiča</button>
        <button x-show="canHeight" type="button" class="btn wa-project-secondary w-100 mt-2" :aria-pressed="nodes.length && nodes.every(n=>n.attributes.full_height)" @click="toggle('full_height')">↕ Celá výška rodiča</button>
        <div x-show="canStyle"><label class="wa-project-field mt-3">Spoločné doplnkové Bootstrap triedy<input type="text" :value="classes()" @change="setClasses($event.target.value)" placeholder="napr. p-3 rounded"></label>
            <div class="d-flex flex-wrap gap-3 my-3">
                @foreach(['color' => 'Farba textu', 'background-color' => 'Farba pozadia'] as $property => $label)
                    <div class="wa-project-field"
                         x-data="waColorPicker({get: () => colorValue('{{ $property }}') || 'transparent', set: value => setStyle('{{ $property }}', value), disabled: () => styleDisabled, showValue: false, label: @js($label)})"
                         @wa-designer-color-open.window="if ($event.detail.property === '{{ $property }}') open($event.detail.anchor)">
                        <span>{{ $label }}</span>
                        <button type="button" class="wa-color-trigger" x-ref="color" aria-label="{{ $label }}"><span aria-hidden="true">▾</span></button>
                    </div>
                @endforeach
            </div>
            <template x-if="canStyle"><x-ui.component-editor.box-model :designer="true" /></template>
            <template x-for="field in [{name:'border-radius',label:'Zaoblenie'},{name:'font-size',label:'Veľkosť písma'}]" :key="field.name">
                <label class="wa-project-field mt-3"><span x-text="field.label"></span><input type="text" class="text-end" :value="commonStyle(field.name)" @change="setStyle(field.name,$event.target.value)" :placeholder="nodes.length>1?'Rôzne alebo nenastavené hodnoty':'napr. 16px'"></label>
            </template>
        </div>
        <p x-show="nodes.length>1" class="wa-project-muted mt-2">Mení sa iba zadaná vlastnosť. Ostatné nastavenia jednotlivých objektov zostávajú zachované.</p>
        <button x-show="node" type="button" class="btn wa-project-secondary mt-3" @click="store.beginMove(store.activeKey)">Presunúť</button>
        <button x-show="nodes.length" type="button" class="btn wa-project-secondary mt-3" @click="store.remove(store.activeKey)">Odobrať vybrané</button>
    </fieldset>
</div></template>
