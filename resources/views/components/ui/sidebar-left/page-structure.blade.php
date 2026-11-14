<div class="wa-tree-structure" :id="'wa-page-structure-' + page.id"
     x-data="{
         get pages() { return this.$store.pagePreview; },
         get draftKey() { return pageDraftKey(page); },
         get draft() { return this.pages.drafts[this.draftKey]; },
         get canEdit() { return this.draftKey === this.pages.activeKey && this.pages.canInsert(this.draft); }
     }">
    <button type="button" class="btn wa-tree-structure-label" x-show="!draft"
            @click="selectPage(page, domain, project, $event)">Otvoriť stránku</button>
    <p class="wa-project-muted" x-show="draft && (draft.loading || !draft.loaded) && !draft.error">Načítavam štruktúru…</p>
    <p class="wa-project-muted" x-show="draft?.error && !draft.loaded" x-text="draft?.error"></p>
    <p class="wa-project-muted" x-show="draft?.loaded && !draft.form.document.nodes.length">Prázdna stránka</p>
    <template x-for="row in pages.rows(draftKey)" :key="row.id">
        <div class="wa-tree-structure-row" :class="{'is-current': draft.selectedIds.includes(row.id)}"
             :style="{'--wa-layer-depth': Math.min(row.depth, 8)}">
            <button type="button" class="btn wa-tree-structure-label" :title="row.label"
                    :aria-pressed="draft.selectedIds.includes(row.id)" :disabled="!canEdit"
                    @click="pages.select(draftKey, row.id, $event.metaKey || $event.ctrlKey)">
                <span x-text="row.label"></span>
            </button>
            <div class="wa-tree-structure-actions" x-show="canEdit && draft.selectedId === row.id">
                <button type="button" class="btn wa-sidebar-icon" title="Posunúť vyššie" aria-label="Posunúť vyššie"
                        :disabled="!pages.sibling(draftKey, row.id, -1)" @click="pages.reorder(draftKey, row.id, -1)">
                    <i class="fas fa-chevron-up" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn wa-sidebar-icon" title="Posunúť nižšie" aria-label="Posunúť nižšie"
                        :disabled="!pages.sibling(draftKey, row.id, 1)" @click="pages.reorder(draftKey, row.id, 1)">
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </template>
</div>
