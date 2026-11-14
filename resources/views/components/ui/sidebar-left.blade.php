@props(['layout' => [], 'components' => [], 'savedTab' => 'native'])

@php
    $projects = app(\App\Services\Cms\ProjectTree::class);
    $sections = app(\App\Services\Cms\SectionLibrary::class);
    $projectsData = $projects->read(auth()->user());
    $layoutsData = $sections->read(auth()->user());
    $projectsRevision = $projects->revision(auth()->user());
    $layoutsRevision = $sections->revision(auth()->user());

    $projectsTreeState = [
        'selectedProject' => null,
        'selectedDomain' => null,
        'selectedPage' => null,
    ];

    if (auth()->check()) {
        $savedTreeState = \DB::table('user_settings')
            ->where('user_id', auth()->id())
            ->where('name', 'sidebar_projects_tree_position')
            ->value('value');

        if (is_string($savedTreeState) && $savedTreeState !== '') {
            $decodedTreeState = json_decode($savedTreeState, true);
            if (is_array($decodedTreeState)) {
                $projectsTreeState['selectedProject'] = $decodedTreeState['selectedProject'] ?? null;
                $projectsTreeState['selectedDomain'] = $decodedTreeState['selectedDomain'] ?? null;
                $projectsTreeState['selectedPage'] = $decodedTreeState['selectedPage'] ?? null;
            }
        }
    }
@endphp

{{-- Globálny JavaScript objekt mimo PHP bloku --}}
<script>
    window.sidebarProjectsRevision = @js($projectsRevision);
    window.sidebarLayoutsRevision = @js($layoutsRevision);
    window.sidebarDomainIds = @js(\App\Models\Cms\Domain::whereHas('project', fn ($q) => $q->where('user_id', auth()->id()))->get(['id','project_id','legacy_id'])->groupBy('project_id')->map(fn ($domains) => $domains->pluck('id','legacy_id')));
    window.sidebarPageIds = @js(\App\Models\Cms\Page::where('user_id', auth()->id())->pluck('id', 'legacy_id'));
    window.sidebarProjectIds = @js(\App\Models\Cms\Project::where('user_id', auth()->id())->pluck('id', 'legacy_id'));
    window.sidebarProjectsData = @js($projectsData);
    window.sidebarLayoutsData = @js($layoutsData);
    window.sidebarProjectsTreeState = @js($projectsTreeState);
</script>

<aside class="advanced-sidebar wa-left-sidebar" aria-label="Nástroje a projekty"
       x-data="{
           pinned: true,
           drawerOpen: false,
           railSection: null,
           get editorSection() {
               if (this.$store.componentEditor.current) return 'components';
               if (this.$store.layoutEditor.current) return 'layouts';
               if (this.$store.pagePreview.current) return 'projects';
               return null;
           },
           pinKey: @js('wa.sidebar.left.pinned.' . auth()->id()),
           init() {
               try { this.pinned = localStorage.getItem(this.pinKey) !== 'false'; } catch {}
           },
           togglePin() {
               this.pinned = !this.pinned;
               this.drawerOpen = false;
               try { localStorage.setItem(this.pinKey, String(this.pinned)); } catch {}
               if (this.pinned && this.editorSection) this.$dispatch('wa-sidebar-open', this.editorSection);
           },
           collapseAfterSelection() {
               const restoreFocus = this.$el.contains(document.activeElement);
               if (this.pinned) this.togglePin();
               else this.drawerOpen = false;
               if (restoreFocus) this.$nextTick(() => this.$refs.rail.querySelector('[aria-current=true]')?.focus());
           },
           toggleDrawer(section) {
               if (this.drawerOpen && this.railSection === section) {
                   this.drawerOpen = false;
                   return;
               }
               this.$dispatch('wa-sidebar-open', section);
           }
       }"
       :class="{'is-unpinned': !pinned}"
       @wa-sidebar-open.window="if (!pinned) drawerOpen = true"
       @wa-sidebar-dismiss.window="if (!pinned) drawerOpen = false"
       @wa-sidebar-collapse.window="collapseAfterSelection()"
       @pointerdown.window="if (!pinned && drawerOpen && !$el.contains($event.target) && !$event.target.closest('[role=dialog], .wa-canvas-tab')) drawerOpen = false"
       @keydown.escape.window="if (!pinned && drawerOpen && !$event.defaultPrevented && !$event.target.closest('[role=dialog]')) { drawerOpen = false; $refs.rail.querySelector('[aria-expanded=true]')?.focus(); }">
    <nav class="wa-left-sidebar-rail" x-ref="rail" x-show="!pinned" x-cloak aria-label="Sekcie ľavého panela">
        @foreach(['components' => ['Komponenty', 'fa-puzzle-piece'], 'layouts' => ['Layouty', 'fa-columns'], 'projects' => ['Projekty', 'fa-folder-open']] as $section => [$label, $icon])
            <button type="button" class="btn wa-sidebar-icon" title="{{ $label }}" aria-label="{{ $label }}"
                    aria-controls="wa-left-sidebar-panel" :aria-expanded="drawerOpen && railSection === '{{ $section }}'"
                    :aria-current="editorSection === '{{ $section }}' ? 'true' : null"
                    @click="toggleDrawer('{{ $section }}')">
                <i class="fas {{ $icon }}" aria-hidden="true"></i>
            </button>
        @endforeach
    </nav>
    <div id="wa-left-sidebar-panel" class="wa-left-sidebar-panel" x-show="pinned || drawerOpen">
        <x-ui.sidebar-accordion id="left" initial="components" :sections="['components', 'layouts', 'projects']">
            <x-ui.sidebar-left.components :layout="$layout" :components="$components" :saved-tab="$savedTab" />
            <x-ui.sidebar-left.layouts :layout="$layout" />
            <x-ui.sidebar-left.projects :layout="$layout" :projects-data="$projectsData" />
        </x-ui.sidebar-accordion>
    </div>
    <div class="wa-left-sidebar-pin">
        <button type="button" class="btn wa-sidebar-icon" aria-label="Pripnutie ľavého panela" :aria-pressed="pinned"
                :title="pinned ? 'Odopnúť ľavý panel' : 'Pripnúť ľavý panel'" @click="togglePin()">
            <i class="fas fa-thumbtack" aria-hidden="true"></i>
        </button>
    </div>
</aside>
