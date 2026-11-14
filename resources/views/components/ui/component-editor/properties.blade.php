<template x-if="$store.componentEditor.current">
    <div class="wa-project-properties wa-component-properties" x-data="waComponentProperties($store.componentEditor.current)" style="padding:12px 0 20px">
        <div class="wa-component-property-tabs"><x-ui.tabs :tabs="[['id'=>'basic','title'=>'Základné nastavenia'],['id'=>'bootstrap','title'=>'Bootstrap'],['id'=>'css','title'=>'CSS']]" active-var="ui.tab" change-handler="changePropertyTab" accessible-prefix="component-property" /></div>
        <p class="wa-bulk-note" x-show="ui.selectedCount > 1">Vybrané objekty: <strong x-text="ui.selectedCount"></strong>. Zobrazujú sa iba spoločné vlastnosti. Prázdna hodnota môže znamenať rozdielne nastavenia.</p>
        <button class="btn wa-project-secondary mb-3" type="button" x-show="store.canMenu?.(key)" @click="store.openMenu(key)">Položky menu…</button>
        <div class="wa-control-target">
            <label class="wa-project-field">Vybraný prvok<select data-wa-select2 x-wa-select2="ui.rootIndex" x-model.number="ui.rootIndex" @change="store.selectPropertyRoot(key)" :disabled="!draft.loaded || draft.loading || draft.saving || !!draft.codeError"><template x-for="root in ui.rootOptions" :key="root.id || root.index"><option :value="root.index" x-text="root.label"></option></template></select></label>
            <small class="wa-project-muted" style="display:block;overflow-wrap:anywhere" x-show="ui.selectedId" x-text="ui.selectedId"></small>
            <p class="wa-project-message" x-show="!ui.editable && draft.loaded && ui.selectedCount > 0">Pri odkaze na komponent otvorte jeho vlastnú definíciu v editore.</p>
        </div>
        <p x-show="ui.selectedCount === 0" class="wa-project-muted">Vyberte prvok v náhľade.</p>
        <div id="component-property-basic" role="tabpanel" aria-labelledby="component-property-tab-basic" x-show="ui.tab === 'basic'">
            <fieldset x-show="ui.selectedCount !== 0" class="wa-project-fields mb-4" :disabled="!draft.loaded || draft.loading || draft.saving || !!draft.codeError || !ui.editable" @input.stop="store.elementChanged(key)">
                <label class="wa-project-field" x-show="ui.selectedCount <= 1">Názov prvku v editore<input type="text" maxlength="120" x-model="ui.element.label" placeholder="napr. Tlačidlo nového záznamu"></label>
                <label class="wa-project-field mt-3" x-show="ui.element.textEditable">Text prvku<textarea rows="2" x-model="ui.element.text"></textarea></label>
                <label class="wa-project-field mt-3" x-show="ui.selectedCount <= 1">HTML id<input type="text" x-model="ui.element.htmlId"></label>
                <label class="wa-project-field mt-3" x-show="ui.selectedCount > 1 ? ui.commonAttributes?.href : ui.element.type==='a'">Adresa odkazu<input type="text" x-model="ui.element.href" placeholder="#kontakt alebo https://…"></label>
                <label class="wa-project-field mt-3">Popis (title)<input type="text" x-model="ui.element.title"></label>
                <div x-show="ui.selectedCount > 1 ? ui.commonAttributes?.value || ui.commonAttributes?.name : ['input','button','select','textarea','option'].includes(ui.element.type)">
                    <label class="wa-project-field mt-3" x-show="ui.selectedCount <= 1 || ui.commonAttributes?.name">Názov poľa (name)<input type="text" x-model="ui.element.name"></label>
                    <label class="wa-project-field mt-3" x-show="ui.selectedCount > 1 ? ui.commonAttributes?.placeholder : ['input','textarea'].includes(ui.element.type)">Zástupný text<input type="text" x-model="ui.element.placeholder"></label>
                    <label class="wa-project-field mt-3" x-show="ui.selectedCount > 1 ? ui.commonAttributes?.value : ['input','button','option'].includes(ui.element.type)">Hodnota<input type="text" x-model="ui.element.value"></label>
                </div>
            </fieldset>
            <p class="wa-project-muted">Nastavenia celého komponentu</p>
            <fieldset class="wa-project-fields" :disabled="!draft.loaded || draft.loading || draft.saving || !!draft.codeError" @input="store.propertiesChanged(key)">
                <label class="wa-project-field">Názov komponentu <span class="wa-required">*</span><input type="text" maxlength="120" x-model="draft.form.name"></label>
                <label class="wa-project-field mt-3">Slug<input type="text" x-model="draft.form.slug" readonly><small class="wa-project-muted">Slug označuje túto definíciu komponentu.</small></label>
                <label class="wa-project-field mt-3">Umiestnenie<input type="text" x-model="draft.form.target_path" readonly></label>
                <label class="wa-project-field mt-3">Kategória<input type="text" x-model="draft.form.category" readonly></label>
            </fieldset>
            <p class="wa-project-note" x-show="draft.projectId">Nastavenia komponentu v projekte: <strong x-text="draft.projectName"></strong></p>
            <div class="wa-component-summary mt-4"><div><span>Verzia</span><strong x-text="draft.revision"></strong></div><div><span>Uloženie</span><strong x-text="store.dirty(key) ? 'Neuložené zmeny' : 'Uložené'"></strong></div></div>
            <p class="wa-project-muted mt-3">Bootstrap triedy a CSS upravíte v ďalších záložkách. Štruktúru komponentu môžete upraviť cez JSON v strednej karte.</p>
            <button type="button" class="btn wa-project-secondary" @click="store.changeView(key, 'json')" :disabled="!draft.loaded">Otvoriť JSON v Ace</button>
        </div>
        <label class="wa-project-field wa-property-search" x-show="ui.tab !== 'basic'">Vyhľadať vlastnosť
            <input type="search" x-model="ui.search" @keydown.escape.stop="ui.search = ''" placeholder="napr. odsadenie / padding" aria-label="Vyhľadať vlastnosť po slovensky alebo anglicky" autocomplete="off" spellcheck="false">
        </label>
        <div id="component-property-bootstrap" role="tabpanel" aria-labelledby="component-property-tab-bootstrap" x-show="ui.tab === 'bootstrap'">
            <fieldset class="wa-project-fields" :disabled="!draft.loaded || draft.loading || draft.saving || !!draft.codeError || !ui.editable">
                <div class="wa-fill-parent">
                    <button type="button" class="btn wa-project-secondary" :aria-pressed="store.fullWidthEnabled(key) ? 'true' : 'false'" @click="store.toggleParentWidth(key)"><i class="fas fa-arrows-alt-h" aria-hidden="true"></i> Roztiahnuť na celú šírku rodiča</button>
                    <p class="wa-project-muted">Kliknutím zapnete, ďalším kliknutím obnovíte pôvodnú šírku. Platí pre všetky šírky obrazovky. Kontajner použije container-fluid, stĺpec col-12 a ostatné prvky w-100. Pre responzívny stĺpec vyberte breakpoint a počet z 12 nižšie. Vlastné CSS obmedzenia a odstupy upravíte v CSS.</p>
                </div>
                <label class="wa-project-field mb-3">Šírka obrazovky<select x-model="ui.breakpoint"><template x-for="(label, value) in config.breakpoints" :key="value"><option :value="value" x-text="label"></option></template></select></label>
                <template x-for="field in fields" :key="field.id">
                    <label class="wa-project-field mb-3" x-data="waBootstrapField(field)"><span x-text="field.label"></span><select x-ref="field" :aria-label="field.label"></select></label>
                </template>
                <p class="wa-project-muted" role="status" x-show="ui.search.trim() && !fields.length">Žiadna vlastnosť nezodpovedá vyhľadávaniu.</p>
                <div class="wa-control-add-setting" x-show="!ui.search.trim()">
                    <label class="wa-project-field">Ďalšie nastavenie<select x-model="extraField"><option value="">Vyberte nastavenie…</option><template x-for="field in config.fields.filter(f => !f.common && !ui.extraFields.includes(f.id) && (!ui.bulkAllowedFields || ui.bulkAllowedFields.includes(f.id)))" :key="field.id"><option :value="field.id" x-text="field.label"></option></template></select></label>
                    <button type="button" class="wa-control-plus" aria-label="Pridať Bootstrap nastavenie" @click="addField()" :disabled="!extraField">+</button>
                </div>
                <button type="button" class="wa-control-link" x-show="!ui.search.trim()" @click="ui.allFields = !ui.allFields" x-text="ui.allFields ? 'Zobraziť bežné nastavenia' : 'Zobraziť všetky nastavenia'"></button>
                <p class="wa-project-muted wa-control-class-list">Triedy: <span x-text="ui.classTokens.join(' ') || 'Žiadne'"></span></p>
                <button type="button" class="wa-control-link" @click="ui.allClasses = !ui.allClasses" x-text="ui.allClasses ? 'Skryť výber všetkých tried' : 'Pridať / zobraziť všetky triedy'"></button>
                <template x-if="ui.allClasses"><label class="wa-project-field mt-2" x-data="waAllBootstrapClasses()">Bootstrap a vlastné triedy<select x-ref="classes" multiple aria-label="Všetky Bootstrap triedy"></select></label></template>
            </fieldset>
        </div>
        <div id="component-property-css" role="tabpanel" aria-labelledby="component-property-tab-css" x-show="ui.tab === 'css'">
            <fieldset class="wa-project-fields" :disabled="!draft.loaded || draft.loading || draft.saving || !!draft.codeError || !ui.editable">
                <x-ui.component-editor.alignment />
                <x-ui.component-editor.box-model />
                <p class="wa-project-muted" role="status" x-show="ui.search.trim()" x-text="cssResults.length ? 'Filter Select2: ' + cssResults.length + ' vlastností' : 'Žiadna vlastnosť nezodpovedá filtru.'"></p>
                <div class="wa-css-heading"><strong>CSS vlastnosti</strong><button type="button" class="wa-control-plus" aria-label="Pridať CSS riadok" @click="addStyleRow()">+</button></div>
                <div class="wa-css-row-labels" aria-hidden="true"><span>Vlastnosť</span><span>Hodnota</span></div>
                <template x-for="(row, index) in ui.styleRows" :key="row.id">
                    <div class="wa-css-row" :data-css-row="row.id" @input="store.stylesChanged(key)">
                        <span class="wa-css-property" x-data="waCssProperty(row)"><select data-css-property x-ref="property" :aria-label="'CSS vlastnosť ' + (index + 1)"></select></span>
                        <span aria-hidden="true">:</span>
                        <div class="wa-css-value">
                            <input type="text" data-css-value x-show="!colorOnly(row)" :aria-label="'CSS hodnota ' + (index + 1)" x-model="row.value" maxlength="20000" :placeholder="row.mixed ? 'Rôzne hodnoty' : 'napr. 20px'" spellcheck="false" autocomplete="off">
                            <div class="wa-css-colors" :class="{'is-color-only': colorOnly(row)}" x-show="colorsFor(row).length">
                                <template x-for="(token, colorIndex) in colorsFor(row)" :key="colorIndex">
                                    <span x-data="waColorPicker({get: () => colorsFor(row)[colorIndex]?.color || '', set: value => setRowColor(row, colorIndex, value), disabled: () => !draft?.loaded || draft.loading || draft.saving || !!draft.codeError || !ui.editable, showValue: false, label: () => 'Vybrať farbu pre ' + row.name + ' · ' + (colorIndex + 1)})"><button type="button" class="wa-color-trigger" x-ref="color" :aria-label="'Vybrať farbu pre ' + row.name + ' · ' + (colorIndex + 1)"><span aria-hidden="true">▾</span></button></span>
                                </template>
                            </div>
                        </div>
                        <button type="button" :aria-label="'Odstrániť CSS riadok ' + (index + 1)" @click="removeStyleRow(index)" class="wa-css-remove">×</button>
                        <div class="wa-css-pseudos" x-data="waCssPseudo(row)">
                            <div class="wa-css-pseudo-heading"><span>Stav / pseudo</span><button type="button" @click="copyStyleRow(row)" title="Skopírovať vlastnosť pre iný stav" aria-label="Skopírovať CSS vlastnosť pre iný stav"><i class="fas fa-copy" aria-hidden="true"></i></button></div>
                            <select x-ref="pseudo" :aria-label="'Pseudo stav pre ' + (row.name || 'novú vlastnosť')"></select>
                        </div>
                    </div>
                </template>

                <p class="wa-project-muted wa-pseudo-help">Každý riadok platí pre jeden vybraný stav. Pre ďalší stav pridajte alebo skopírujte vlastnosť ikonou kopírovania. ::before a ::after vyžadujú aj vlastnosť content.</p>
                <p class="wa-project-note">Riadok bez názvu vlastnosti sa neuloží. CSS sa pridá do štýlu vybraného prvku.</p>
            </fieldset>
        </div>
    </div>
</template>
