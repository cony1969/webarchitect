<template x-teleport="body"><div>
<x-ui.modal show="!!components.current?.menu" title="'Položky menu'" submit="components.applyMenu(components.activeKey)" submit-label="Použiť položky" cancel="components.current.menu=null" busy="!!components.current?.saving" modal-id="component-menu-modal">
    <template x-if="components.current?.menu"><div>
        <label class="wa-project-field mb-3">Ponuka<select data-wa-select2 x-wa-select2="components.current.menu.targetId" x-model="components.current.menu.targetId" @change="components.openMenu(components.activeKey,components.current.menu.targetId)"><template x-for="menu in components.menuTargets(components.activeKey)" :key="menu.id"><option :value="menu.id" x-text="menu.label"></option></template></select></label>
        <p class="wa-project-message is-error" x-show="components.current.menu.error" x-text="components.current.menu.error"></p>
        <div style="max-height:50vh;overflow:auto"><template x-for="(item,index) in components.current.menu.items" :key="item.id"><div class="mb-3">
            <div class="wa-menu-row"><label class="wa-project-field">Text<input type="text" x-model="item.label" maxlength="200"></label><label class="wa-project-field">Adresa<input type="text" x-model="item.href" maxlength="2000" placeholder="#kontakt alebo /kontakt"></label>
                <div><button class="btn wa-project-secondary" type="button" title="Vyššie" @click="components.moveMenuItem(components.activeKey,index,-1)" :disabled="index===0">↑</button><button class="btn wa-project-secondary" type="button" title="Nižšie" @click="components.moveMenuItem(components.activeKey,index,1)" :disabled="index===components.current.menu.items.length-1">↓</button><button class="btn wa-project-secondary" type="button" title="Odstrániť položku" @click="components.current.menu.items.splice(index,1)">×</button></div>
            </div><label class="form-check"><input class="form-check-input" type="checkbox" x-model="item.newTab"><span class="form-check-label">Otvoriť v novej karte</span></label>
        </div></template></div>
        <button class="btn wa-project-secondary" type="button" @click="components.addMenuItem(components.activeKey)" :disabled="components.current.menu.items.length>=100">+ Pridať položku</button>
        <p class="wa-project-muted mt-3">Po potvrdení vyberte položky v náhľade a upravte Bootstrap alebo CSS. Cmd/Ctrl+klik umožní upraviť viac položiek naraz.</p>
    </div></template>
</x-ui.modal>
</div></template>
