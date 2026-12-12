@php $listSchema = app(\App\Services\UserUiState::class)->schema('projects'); @endphp
@props(['layout' => [], 'projectsData' => []])
{{-- @dd($projectsData, 'Projects data passed to sidebar-left/projects.blade.php'); --}}
<section class="sidebar-block block-bottom" 
         style="flex: 1; display: flex; flex-direction: column; overflow: hidden;"
         x-data="{
             ...window.workspaceListMethods('projects'),
             projects: window.sidebarProjectsData || [],
             selectedProject: window.sidebarProjectsTreeState && window.sidebarProjectsTreeState.selectedProject ? window.sidebarProjectsTreeState.selectedProject : null,
             selectedDomain: window.sidebarProjectsTreeState && window.sidebarProjectsTreeState.selectedDomain ? window.sidebarProjectsTreeState.selectedDomain : null,
             selectedPage: window.sidebarProjectsTreeState && window.sidebarProjectsTreeState.selectedPage ? window.sidebarProjectsTreeState.selectedPage : null,
             modalMode: 'project',

             normalizeId(prefix, value) {
                 const raw = String(value ?? '').trim();
                 if (raw === '') {
                     return prefix + '-' + Date.now();
                 }
                 if (raw.startsWith(prefix + '-')) {
                     return raw;
                 }
                 const digits = raw.replace(/[^0-9]/g, '');
                 return prefix + '-' + (digits !== '' ? digits : Date.now());
             },

             normalizeProjects(items) {
                 return (items || []).map((project) => ({
                     ...project,
                     id: this.normalizeId('project', project && project.id),
                     domains: (project && project.domains ? project.domains : []).map((domain) => ({
                         ...domain,
                         id: this.normalizeId('domain', domain && domain.id),
                         pages: (domain && domain.pages ? domain.pages : []).map((page) => ({
                             ...page,
                             id: this.normalizeId('page', page && page.id)
                         }))
                     }))
                 }));
             },

             // Zavolá globálny modal z engine.blade.php
             triggerModal() {
                 if (!window.workspaceListSchemas.projects.actions.includes('create')) return;
                 this.editingItem = null;
                 let title = 'Pridat nový projekt';
                 this.modalMode = 'project';

                 if (this.selectedDomain !== null && this.selectedProject !== null) {
                     title = 'Pridať novú stránku';
                     this.modalMode = 'page';
                 } else if (this.selectedProject !== null) {
                     title = 'Pridať novú doménu';
                     this.modalMode = 'domain';
                 }

                 // Vyvolanie globálnej udalosti, ktorú modal zachytí
                 window.dispatchEvent(new CustomEvent('open-engine-modal', {
                     detail: { title: title, callback: 'project-modal-submit', field: window.workspaceListSchemas[this.modalMode === 'project' ? 'projects' : this.modalMode === 'domain' ? 'domains' : 'pages'].fields[0] }
                 }));
             },

             // Spracovanie dát po kliknutí na Uložiť v modale
             handleInflow(name) {
                 if (this.editingItem) {
                     this.editingItem.name = name;
                     this.editingItem = null;
                     this.saveToDb();
                     return;
                 }
                 if (this.modalMode === 'page') {
                     let proj = this.projects.find(p => p.id === this.selectedProject);
                     if (proj) {
                         let dom = proj.domains.find(d => d.id === this.selectedDomain);
                         if (dom) dom.pages.push({ id: this.normalizeId('page', Date.now()), name: name });
                     }
                 } else if (this.modalMode === 'domain') {
                     let proj = this.projects.find(p => p.id === this.selectedProject);
                     if (proj) proj.domains.push({ id: this.normalizeId('domain', Date.now()), name: name, pages: [] });
                 } else if (this.modalMode === 'project') {
                     this.projects.push({ id: this.normalizeId('project', Date.now()), name: name, domains: [] });
                 }

                 this.saveToDb();
             },

             selectProject(id) {
                 this.selectedProject = (this.selectedProject === id) ? null : id;
                 this.selectedDomain = null;
                 this.selectedPage = null;
                 this.saveTreePosition();

                 // Nájdeme vybraný projekt podľa ID
                 const projectData = this.projects.find(p => p.id === id);

                 // Odoslanie udalosti pre panel vlastností (ak sa projekt zrušil, posielame null)
                 window.dispatchEvent(new CustomEvent('project-selected', {
                     detail: this.selectedProject ? projectData : null
                 }));

                 window.dispatchEvent(new CustomEvent('domain-selected', {
                     detail: null
                 }));

                 window.dispatchEvent(new CustomEvent('page-selected', {
                     detail: null
                 }));
             },

             selectDomain(id, e) {
                 e.stopPropagation();
                 this.selectedDomain = (this.selectedDomain === id) ? null : id;
                 this.selectedPage = null;
                 this.saveTreePosition();

                 let projectData = this.projects.find(p => p.id === this.selectedProject);
                 let domainData = null;

                 if (projectData && this.selectedDomain) {
                     domainData = projectData.domains.find(d => d.id === this.selectedDomain) || null;
                 }

                 window.dispatchEvent(new CustomEvent('domain-selected', {
                     detail: domainData ? {
                         domain: domainData,
                         project: projectData
                     } : null
                 }));

                 window.dispatchEvent(new CustomEvent('page-selected', {
                     detail: null
                 }));
             },

             selectPage(page, domain, project, e) {
                 e.stopPropagation();
                 this.selectedProject = project && project.id ? project.id : this.selectedProject;
                 this.selectedDomain = domain && domain.id ? domain.id : this.selectedDomain;
                 this.selectedPage = page && page.id ? page.id : null;
                 this.saveTreePosition();

                 window.dispatchEvent(new CustomEvent('page-selected', {
                     detail: {
                         page: page,
                         domain: domain,
                         project: project
                     }
                 }));

                 window.dispatchEvent(new CustomEvent('add-new-tab', {
                     detail: {
                         title: page.name,
                         type: 'page',
                         mode: 'page',
                         route: page && (page.route || page.url || page.path) ? (page.route || page.url || page.path) : null,
                         page: page,
                         domain: domain,
                         project: project
                     }
                 }));
             },

             saveTreePosition() {
                 fetch('/sidebar/save-setting', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'X-CSRF-TOKEN': '{{ csrf_token() }}'
                     },
                     body: JSON.stringify({
                         name: 'sidebar_projects_tree_position',
                         value: {
                             selectedProject: this.selectedProject,
                             selectedDomain: this.selectedDomain,
                             selectedPage: this.selectedPage
                         }
                     })
                 }).catch(() => {
                     // Keep UI responsive even if persistence fails.
                 });
             },

             saveToDb() {
                 for (const project of this.projects) {
                     project.id = this.normalizeId('project', project.id);
                     for (const domain of project.domains) {
                         domain.id = this.normalizeId('domain', domain.id);
                         for (const page of domain.pages) page.id = this.normalizeId('page', page.id);
                     }
                 }

                 window.workspaceFetch('/api/ui/save-projects', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'X-CSRF-TOKEN': '{{ csrf_token() }}'
                     },
                     body: JSON.stringify({
                         projects: this.projects
                     })
                 }).catch(() => {
                     // Keep UI responsive even if persistence fails.
                 });
             }
         }"
         @project-modal-submit.window="handleInflow($event.detail.value)"
         @project-properties-save.window="saveToDb()"
>
    <!-- Plusko plynule odpáli globálny vycentrovaný modal -->
    <x-ui.block-header :title="$listSchema['title']" click="triggerModal()" />
    
    <div class="d-flex justify-content-end p-2" data-filter-section aria-keyshortcuts="Meta+Shift+E">
        <input type="search" class="form-control form-control-sm" aria-label="Vyhľadať položku" placeholder="Hľadať" x-model="search" style="max-width:180px">
    </div>
    <div class="block-content" style="padding: 10px 15px; flex: 1; overflow-y: auto; color: #fff; font-size: 13px; user-select: none;">
        <template x-for="project in visibleItems(projects)" :key="project.id">
            <div style="margin-bottom: 8px;">
                <!-- 1. ÚROVEŇ: PROJEKT -->
                <div role="button" tabindex="0" @keydown.enter.self="selectProject(project.id)" @keydown.space.prevent.self="selectProject(project.id)" @click="selectProject(project.id)"
                     :style="{ color: selectedProject === project.id ? '#3bc0c3' : '#fff' }"
                     style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: bold; padding: 4px 0;">
                    <span x-text="selectedProject === project.id ? '▼' : '►'" style="font-size: 9px; width: 10px;"></span>
                    <span>📁</span>
                    <button type="button" class="btn btn-sm p-0 text-info" aria-label="Upraviť položku" @click.stop="editItem(project, 'projects')">✎</button>
                    <span x-text="project.name"></span>
                    <button type="button" class="btn btn-sm p-0 text-danger ms-auto" aria-label="Odstrániť položku" @click.stop="deleteItem(project)">✕</button>
                </div>

                <!-- 2. ÚROVEŇ: DOMÉNY -->
                <div x-show="selectedProject === project.id" style="padding-left: 18px; margin-top: 2px;">
                    <template x-for="domain in project.domains.filter(item => !item.deleted_at)" :key="domain.id">
                        <div style="margin-bottom: 4px;">
                            <div role="button" tabindex="0" @keydown.enter.self="selectDomain(domain.id, $event)" @keydown.space.prevent.self="selectDomain(domain.id, $event)" @click="selectDomain(domain.id, $event)"
                                 :style="{ color: selectedDomain === domain.id ? '#3bc0c3' : '#8a94ad' }"
                                 style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600; padding: 2px 0;">
                                <span x-text="selectedDomain === domain.id ? '▼' : '►'" style="font-size: 9px; width: 10px;"></span>
                                <span>🌐</span>
                                <button type="button" class="btn btn-sm p-0 text-info" aria-label="Upraviť položku" @click.stop="editItem(domain, 'domains')">✎</button>
                    <span x-text="domain.name"></span>
                                <button type="button" class="btn btn-sm p-0 text-danger ms-auto" aria-label="Odstrániť položku" @click.stop="deleteItem(domain)">✕</button>
                            </div>

                            <!-- 3. ÚROVEŇ: STRÁNKY -->
                            <div x-show="selectedDomain === domain.id" style="padding-left: 18px; margin-top: 2px; display: flex; flex-direction: column; gap: 4px;">
                                <template x-for="page in domain.pages.filter(item => !item.deleted_at)" :key="page.id">
                                    <div :style="{ background: selectedPage === page.id ? '#3b82f6' : '#2a2e3d' }"
                                         style="display: flex; align-items: center; gap: 8px; padding: 3px 6px; border-radius: 3px; font-size: 12px; color: #fff; cursor: pointer;"
                                         role="button" tabindex="0" @keydown.enter.self="selectPage(page, domain, project, $event)" @keydown.space.prevent.self="selectPage(page, domain, project, $event)" @click="selectPage(page, domain, project, $event)"
                                    >
                                        <span>📄</span>
                                        <button type="button" class="btn btn-sm p-0 text-info" aria-label="Upraviť položku" @click.stop="editItem(page, 'pages')">✎</button>
                    <span x-text="page.name"></span>
                                        <button type="button" class="btn btn-sm p-0 text-danger ms-auto" aria-label="Odstrániť položku" @click.stop="deleteItem(page)">✕</button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <template x-if="projects.length === 0">
            <div style="color: #4e566d; text-align: center; padding-top: 20px; font-style: italic;">
                Kliknite na + pre vytvorenie projektu.
            </div>
        </template>
    </div>
</section>
