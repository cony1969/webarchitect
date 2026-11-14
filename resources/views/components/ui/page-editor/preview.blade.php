<div class="wa-project-editor wa-page-designer" x-data="waPageForm(tab.id,tab.pageId)" @cms-project-tree-updated.window="projectTree=$event.detail.projects || []">
    <header class="wa-builder-toolbar">
        <div class="wa-builder-page-title">
            <p class="wa-builder-breadcrumb" x-text="[draft.data.project_name, draft.data.domain_name].filter(Boolean).join(' / ')"></p>
            <h1 x-text="draft.form.name || tab.title"></h1>
        </div>
        <span class="wa-builder-status" role="status" x-show="draft.loaded" :class="{'is-dirty': store.dirty(key)}" x-text="draft.saving ? 'Ukladám…' : store.dirty(key) ? 'Neuložené zmeny' : 'Uložené'"></span>
        <div class="wa-builder-actions">
            <button type="button" class="btn wa-project-secondary" :aria-pressed="draft.focusMode" @click="draft.focusMode=!draft.focusMode" title="Širšie plátno">
                <i class="fas fa-expand" aria-hidden="true"></i> <span x-text="draft.focusMode ? 'Zobraziť navigáciu' : 'Širšie plátno'"></span>
            </button>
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
        <nav class="wa-builder-rail" aria-label="Nástroje stránky">
            <button type="button" class="btn wa-builder-tool" title="Komponenty" :aria-expanded="draft.panel === 'components'" @click="store.setPanel(key,'components')" :disabled="!draft.loaded">
                <i class="fas fa-th-large" aria-hidden="true"></i><span>Komponenty</span>
            </button>
            <button type="button" class="btn wa-builder-tool" title="Layouty" :aria-expanded="draft.panel === 'layouts'" @click="store.setPanel(key,'layouts')" :disabled="!draft.loaded">
                <i class="fas fa-columns" aria-hidden="true"></i><span>Layouty</span>
            </button>
            <button type="button" class="btn wa-builder-tool" title="Štruktúra" :aria-expanded="draft.panel === 'structure'" @click="store.setPanel(key,'structure')" :disabled="!draft.loaded">
                <i class="fas fa-layer-group" aria-hidden="true"></i><span>Štruktúra</span>
            </button>
            <button type="button" class="btn wa-builder-tool" title="Stránky" :aria-expanded="draft.panel === 'pages'" @click="store.setPanel(key,'pages')" :disabled="!draft.loaded">
                <i class="fas fa-file-alt" aria-hidden="true"></i><span>Stránky</span>
            </button>
        </nav>

        <section class="wa-builder-panel" x-show="draft.panel" aria-label="Nástroje na skladanie stránky">
            <div class="wa-builder-panel-heading">
                <h2 x-text="({components:'Komponenty',layouts:'Layouty',structure:'Štruktúra',pages:'Stránky'})[draft.panel] || ''"></h2>
                <button type="button" class="btn wa-builder-icon" title="Zavrieť panel" aria-label="Zavrieť panel" @click="store.setPanel(key,draft.panel)"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="wa-builder-panel-body">
                <label class="wa-builder-search" x-show="draft.panel === 'components' || draft.panel === 'layouts'">
                    <span class="visually-hidden">Hľadať v knižnici</span>
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" placeholder="Hľadať v knižnici" x-model="draft.search">
                </label>
                <div x-show="draft.panel === 'components'">
                    <div class="wa-builder-insertion">
                        <span x-text="store.insertionPoint(key)?.label"></span>
                        <button type="button" class="btn wa-builder-icon" title="Vkladať na koniec stránky" aria-label="Vkladať na koniec stránky" x-show="draft.selectedId" @click="draft.selectedIds=[]; draft.selectedId=null"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>
                    <button type="button" class="btn wa-project-secondary wa-builder-add-text" @click="store.addPageText(key)" :disabled="draft.loading || draft.saving || draft.cleanPreview"><i class="fas fa-plus" aria-hidden="true"></i> Vložiť text</button>
                    <p class="wa-project-muted" x-show="!store.library(key,'components').length">Žiadne zodpovedajúce komponenty.</p>
                    <template x-for="group in store.componentGroups(key)" :key="group.name">
                        <section class="wa-builder-library-group">
                            <h3 x-text="group.name"></h3>
                            <template x-for="item in group.items" :key="item.id">
                                <button type="button" class="btn wa-builder-item" @click="store.insertComponent(key,item.id)" :disabled="draft.loading || draft.saving || draft.cleanPreview">
                                    <i class="fas fa-puzzle-piece" aria-hidden="true"></i><span x-text="item.name"></span><i class="fas fa-plus wa-builder-item-action" aria-hidden="true"></i>
                                </button>
                            </template>
                        </section>
                    </template>
                </div>
                <div x-show="draft.panel === 'layouts'">
                    <p class="wa-project-muted">Vyberte rozloženie pre túto stránku.</p>
                    <p class="wa-project-muted" x-show="!store.library(key,'layouts').length">Žiadne zodpovedajúce layouty.</p>
                    <template x-for="item in store.library(key,'layouts')" :key="item.id">
                        <button type="button" class="btn wa-builder-item" :class="{'is-current': draft.form.layout_id === item.id}" @click="draft.layoutChoice=item.id; draft.layoutOpen=true" :disabled="draft.loading || draft.saving || draft.cleanPreview">
                            <i class="fas fa-columns" aria-hidden="true"></i><span x-text="item.name"></span><i class="fas fa-arrow-right wa-builder-item-action" aria-hidden="true"></i>
                        </button>
                    </template>
                </div>
                <div x-show="draft.panel === 'structure'">
                    <p class="wa-project-muted" x-show="!draft.form.document.nodes.length">Stránka zatiaľ nemá objekty.</p>
                    <template x-for="row in store.rows(key)" :key="row.id">
                        <div class="wa-builder-layer" :class="{'is-current': draft.selectedIds.includes(row.id)}" :style="{'--wa-layer-depth': Math.min(row.depth,8)}">
                            <button type="button" class="btn wa-builder-layer-label" :aria-pressed="draft.selectedIds.includes(row.id)" :title="row.label" @click="store.select(key,row.id,$event.metaKey || $event.ctrlKey)" :disabled="draft.cleanPreview"><span x-text="row.label"></span></button>
                            <div class="wa-builder-layer-actions" x-show="draft.selectedId === row.id">
                                <button type="button" class="btn wa-builder-icon" title="Posunúť vyššie" aria-label="Posunúť vyššie" @click="store.reorder(key,row.id,-1)" :disabled="draft.loading || draft.saving || draft.cleanPreview || !store.sibling(key,row.id,-1)"><i class="fas fa-chevron-up" aria-hidden="true"></i></button>
                                <button type="button" class="btn wa-builder-icon" title="Posunúť nižšie" aria-label="Posunúť nižšie" @click="store.reorder(key,row.id,1)" :disabled="draft.loading || draft.saving || draft.cleanPreview || !store.sibling(key,row.id,1)"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </template>
                </div>
                <div x-show="draft.panel === 'pages'">
                    <p class="wa-project-muted" x-show="!pageGroups.length">Projekt nemá ďalšie dostupné stránky.</p>
                    <template x-for="group in pageGroups" :key="group.id">
                        <section class="wa-builder-library-group">
                            <h3 x-text="group.name"></h3>
                            <template x-for="item in group.pages" :key="item.id">
                                <button type="button" class="btn wa-builder-item" :class="{'is-current': draft.id === item.id}" :aria-current="draft.id === item.id ? 'page' : null" @click="openProjectPage(item)" :disabled="draft.id === item.id">
                                    <i class="fas fa-file-alt" aria-hidden="true"></i><span x-text="item.name"></span><i class="fas fa-arrow-right wa-builder-item-action" aria-hidden="true"></i>
                                </button>
                            </template>
                        </section>
                    </template>
                </div>
            </div>
        </section>

        <div class="wa-builder-stage">
            <div class="wa-builder-stage-tools">
                <div class="btn-group" role="group" aria-label="História úprav">
                    <button type="button" class="btn wa-builder-icon" title="Krok späť" aria-label="Krok späť" @click="store.restoreHistory(key,'undo')" :disabled="draft.loading || draft.saving || !draft.history.past.length"><i class="fas fa-undo" aria-hidden="true"></i></button>
                    <button type="button" class="btn wa-builder-icon" title="Krok dopredu" aria-label="Krok dopredu" @click="store.restoreHistory(key,'redo')" :disabled="draft.loading || draft.saving || !draft.history.future.length"><i class="fas fa-redo" aria-hidden="true"></i></button>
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
                        <button type="button" class="btn wa-builder-start" @click="draft.panel='components'; draft.search=''">
                            <i class="fas fa-th-large" aria-hidden="true"></i><strong>Začať komponentom</strong><span>Vložte prvý prvok stránky.</span>
                        </button>
                        <button type="button" class="btn wa-builder-start" @click="draft.panel='layouts'; draft.search=''">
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
