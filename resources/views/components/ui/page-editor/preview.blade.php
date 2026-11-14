<div class="wa-project-editor wa-page-designer" x-data="waPageForm(tab.id,tab.pageId)">
    <header class="wa-builder-toolbar">
        <div class="wa-builder-page-title">
            <p class="wa-builder-breadcrumb" x-text="[draft.data.project_name, draft.data.domain_name].filter(Boolean).join(' / ')"></p>
            <h1 x-text="draft.form.name || tab.title"></h1>
        </div>
        <span class="wa-builder-status" role="status" x-show="draft.loaded" :class="{'is-dirty': store.dirty(key)}" x-text="draft.saving ? 'Ukladám…' : store.dirty(key) ? 'Neuložené zmeny' : 'Uložené'"></span>
        <div class="wa-builder-actions">
            <button type="button" class="btn wa-project-secondary" :aria-pressed="draft.cleanPreview" @click="togglePreview()" :disabled="!draft.loaded || !draft.form.document.nodes.length">
                <i class="fas fa-eye" aria-hidden="true"></i> <span x-text="draft.cleanPreview ? 'Upravovať' : 'Náhľad'"></span>
            </button>
            <a class="btn wa-project-secondary" :href="draft.loaded ? '/api/cms/page-designer/'+draft.id+'/html' : null" target="_blank" rel="noopener" title="Otvoriť poslednú uloženú verziu">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i> Uložená stránka
            </a>
            <a class="btn wa-project-secondary" :href="draft.loaded ? '/api/cms/page-designer/'+draft.id+'/html?download=1' : null" title="Stiahnuť poslednú uloženú verziu">
                <i class="fas fa-download" aria-hidden="true"></i> HTML
            </a>
            <button type="button" class="btn wa-project-save" @click="store.save(key)" :disabled="!draft.loaded || draft.loading || draft.saving">
                <i class="fas fa-check" aria-hidden="true"></i> Uložiť stránku
            </button>
        </div>
    </header>

    <div class="wa-builder-messages" x-show="draft.error || draft.previewError">
        <p x-show="draft.error" class="wa-project-message is-error" role="alert" x-text="draft.error"></p>
        <p x-show="draft.previewError" class="wa-project-message is-error" role="alert" x-text="draft.previewError"></p>
        <button x-show="draft.error && !draft.loaded" type="button" class="btn wa-project-secondary" @click="store.load(key)" :disabled="draft.loading">Načítať uloženú stránku</button>
        <button x-show="draft.error && draft.loaded" type="button" class="btn wa-project-secondary" @click="if(store.dirty(key)) draft.reloadOpen=true; else store.load(key)" :disabled="draft.loading || draft.saving">Načítať uloženú verziu</button>
    </div>

    <div class="wa-builder-workspace">
        <div class="wa-builder-stage">
            <div class="wa-builder-stage-tools">
                <div class="wa-builder-stage-edit">
                    <div class="btn-group" role="group" aria-label="História úprav">
                        <button type="button" class="btn wa-builder-icon" title="Krok späť" aria-label="Krok späť" @click="store.restoreHistory(key,'undo')" :disabled="draft.loading || draft.saving || !draft.history.past.length"><i class="fas fa-undo" aria-hidden="true"></i></button>
                        <button type="button" class="btn wa-builder-icon" title="Krok dopredu" aria-label="Krok dopredu" @click="store.restoreHistory(key,'redo')" :disabled="draft.loading || draft.saving || !draft.history.future.length"><i class="fas fa-redo" aria-hidden="true"></i></button>
                    </div>
                    <button type="button" class="btn wa-project-secondary wa-builder-text" @click="store.addPageText(key)" :disabled="!store.canInsert(draft)">
                        <i class="fas fa-plus" aria-hidden="true"></i> Vložiť text
                    </button>
                </div>
                <div class="btn-group wa-builder-devices" role="group" aria-label="Šírka náhľadu">
                    <button type="button" class="btn wa-builder-icon" title="Počítač" aria-label="Počítač" :aria-pressed="draft.viewport === 'desktop'" @click="draft.viewport='desktop'"><i class="fas fa-desktop" aria-hidden="true"></i></button>
                    <button type="button" class="btn wa-builder-icon" title="Tablet, 768 px" aria-label="Tablet" :aria-pressed="draft.viewport === 'tablet'" @click="draft.viewport='tablet'"><i class="fas fa-tablet-alt" aria-hidden="true"></i></button>
                    <button type="button" class="btn wa-builder-icon" title="Mobil, 390 px" aria-label="Mobil" :aria-pressed="draft.viewport === 'mobile'" @click="draft.viewport='mobile'"><i class="fas fa-mobile-alt" aria-hidden="true"></i></button>
                    <span class="wa-builder-size" x-text="viewportWidth ? viewportWidth+' px' : 'Dostupná šírka'"></span>
                </div>
            </div>
            <div class="wa-builder-frame-area">
                <p class="wa-builder-loading" x-show="draft.loading && !draft.loaded" role="status">Načítavam stránku…</p>
                <div class="wa-builder-empty" x-show="draft.loaded && !draft.form.document.nodes.length">
                    <h2>Prázdna stránka</h2>
                    <div class="wa-builder-start-options">
                        <button type="button" class="btn wa-builder-start" @click="$dispatch('wa-sidebar-open', 'components')">
                            <i class="fas fa-th-large" aria-hidden="true"></i><strong>Začať komponentom</strong><span>Vložte prvý prvok stránky.</span>
                        </button>
                        <button type="button" class="btn wa-builder-start" @click="$dispatch('wa-sidebar-open', 'layouts')">
                            <i class="fas fa-columns" aria-hidden="true"></i><strong>Vybrať layout</strong><span>Použite hotové rozloženie.</span>
                        </button>
                    </div>
                </div>
                <div class="wa-builder-viewport wa-component-preview" x-show="draft.loaded && draft.form.document.nodes.length" :style="viewportWidth ? {width: viewportWidth+'px'} : {}">
                    <iframe x-ref="preview" :data-wa-preview="tab.id" @load="syncSelection()" title="Náhľad stránky" sandbox="allow-scripts" referrerpolicy="no-referrer" :srcdoc="draft.preview"></iframe>
                </div>
            </div>
            <div class="wa-builder-stage-footer">
                <span x-text="draft.cleanPreview ? 'Náhľad rozpracovanej stránky' : 'Kliknutím na objekt otvoríte jeho vlastnosti.'"></span>
                <button type="button" class="btn wa-builder-link" x-show="draft.selectedIds.length && !draft.cleanPreview" @click="draft.selectedId=null; draft.selectedIds=[]">Zrušiť výber</button>
            </div>
        </div>
    </div>
</div>
