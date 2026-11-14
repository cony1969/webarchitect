@props(['layout' => []])
<section class="sidebar-block block-middle" :class="{ 'is-open': activeSection === 'layouts' }"
    x-data="{
        expanded: {},
        get library() { return this.$store.layoutEditor; },
        get layouts() { return this.library.catalog.layouts; },
        get groups() {
            const groups = new Map();
            for (const item of this.layouts) {
                const key = item.legacy_id || item.id;
                if (!groups.has(key)) groups.set(key, {key, name: item.name, items: []});
                groups.get(key).items.push(item);
            }
            return [...groups.values()];
        },
        get page() { return this.$store.pagePreview.current; },
        async init() {
            await this.library.loadCatalog();
            if (this.activeSection === 'layouts') this.revealActiveLayout();
        },
        revealActiveLayout() {
            const id = this.library.current?.id;
            const item = this.layouts.find(layout => layout.id === id);
            if (item) this.expanded[item.legacy_id || item.id] = true;
        },
        variantLabel(group, item) {
            if (group.items.length === 1) return item.name;
            const scope = item.shared ? 'Spoločná' : 'Moja';
            return item.name + ' · ' + scope + ' · v' + item.revision;
        },
        selectLayout(item) {
            if (!this.page) {
                this.openLayout(item);
                return;
            }
            if (this.$store.pagePreview.applyLibraryLayout(item.id)) this.$dispatch('wa-sidebar-dismiss');
        },
        openLayout(item) {
            this.$dispatch('add-new-tab', { title: item.name, mode: 'layout', layoutId: item.id });
            this.$dispatch('wa-sidebar-collapse');
        },
        triggerModal() { this.$dispatch('add-new-tab', { title: 'Nový layout', mode: 'layout', layoutNew: true }); }
    }"
    @wa-sidebar-reveal.window="if ($event.detail === 'layouts') revealActiveLayout()"
    @layout-catalog-updated.window="revealActiveLayout()">
    <x-ui.accordion-header section="layouts" :title="$layout['blocks']['block_2']['title'] ?? 'Layouts'" action-label="Pridať layout" action="triggerModal()" />
    <div class="block-content sidebar-accordion-content" id="accordion-layouts-content" role="region" aria-labelledby="accordion-layouts-toggle" x-show="activeSection === 'layouts'" x-cloak style="padding:0 15px;flex:1;overflow-y:auto;color:#fff">
        <p x-show="library.catalogError" class="wa-project-message is-error"><span x-text="library.catalogError"></span> <button type="button" @click="library.loadCatalog().then(() => revealActiveLayout())">Skúsiť znova</button></p>
        <template x-for="group in groups" :key="group.key">
            <div>
                <template x-if="group.items.length > 1">
                    <button type="button" class="wa-layout-library-item"
                            :aria-expanded="!!expanded[group.key]" :aria-controls="'wa-layout-variants-' + group.key"
                            @click="expanded[group.key] = !expanded[group.key]">
                        <i class="fas fa-chevron-right wa-layout-library-chevron" aria-hidden="true"></i>
                        <span x-text="group.name"></span>
                    </button>
                </template>
                <div :id="'wa-layout-variants-' + group.key" :class="{'wa-layout-library-variants': group.items.length > 1}"
                     x-show="group.items.length === 1 || expanded[group.key]">
                    <template x-for="item in group.items" :key="item.id">
                        <div class="wa-layout-library-row">
                            <button type="button" class="wa-layout-library-item"
                                    :aria-label="page ? 'Použiť layout ' + variantLabel(group, item) + ' na stránke' : 'Otvoriť layout ' + variantLabel(group, item)"
                                    :disabled="!!page && !$store.pagePreview.canInsert(page)"
                                    :aria-current="library.current?.id === item.id ? 'true' : null"
                                    @click="selectLayout(item)">
                                <span aria-hidden="true">📐</span> <span x-text="variantLabel(group, item)"></span>
                            </button>
                            <button type="button" class="btn wa-sidebar-icon"
                                    x-show="page"
                                    :title="'Upraviť predlohu ' + variantLabel(group, item)"
                                    :aria-label="'Upraviť predlohu ' + variantLabel(group, item)"
                                    @click="openLayout(item)">
                                <i class="fas fa-pen" aria-hidden="true"></i>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </template>
        <p x-show="!layouts.length && !$store.layoutEditor.catalogError" class="wa-project-muted mt-3">Kliknite na + pre vytvorenie layoutu.</p>
    </div>
</section>
