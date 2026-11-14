@props(['id', 'initial', 'sections' => []])

<div class="sidebar-accordion"
     x-data="{
         activeSection: @js($initial),
         storageKey: @js('wa.sidebar.' . $id . '.section'),
         allowedSections: @js($sections),
         init() {
             try {
                 const saved = window.localStorage.getItem(this.storageKey);
                 if (saved === '' || this.allowedSections.includes(saved)) {
                     this.activeSection = saved || null;
                 }
             } catch (e) {}
             if (@js($id) === 'left') {
                 this.$watch(() => {
                     const {componentEditor, layoutEditor, pagePreview} = this.$store;
                     return [componentEditor.activeKey, componentEditor.current?.path,
                         layoutEditor.activeKey, layoutEditor.current?.id, pagePreview.activeKey, pagePreview.current?.id];
                 }, () => {
                     if ((this.pinned || this.drawerOpen) && this.editorSection) this.openSection(this.editorSection);
                 });
             }
         },
         rememberSection() {
             try { window.localStorage.setItem(this.storageKey, this.activeSection || ''); } catch (e) {}
         },
         openSection(section) {
             if (!this.allowedSections.includes(section)) return;
             this.activeSection = section;
             this.rememberSection();
             if (@js($id) === 'left') this.revealSection(section);
         },
         toggleSection(section) {
             if (this.activeSection !== section) {
                 this.openSection(section);
                 return;
             }
             this.activeSection = null;
             this.rememberSection();
         },
         revealSection(section) {
             this.$dispatch('wa-sidebar-reveal', section);
             this.$nextTick(() => requestAnimationFrame(() => {
                 if (this.activeSection !== section) return;
                 const list = this.$el.querySelector('#accordion-' + section + '-content');
                 const item = list?.querySelector('[aria-current=true]');
                 if (item?.getClientRects().length) item.scrollIntoView({block: 'nearest', inline: 'nearest'});
             }));
         }
     }"
     @project-editor-focused.window="if (@js($id) === 'right') openSection('properties')"
     @if($id === 'left')
     x-effect="railSection = activeSection"
     @wa-sidebar-open.window="openSection($event.detail)"
     @endif
     @sidebar-accordion-reset.window="openSection(@js($initial))">
    {{ $slot }}
</div>
