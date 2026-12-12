@props(['submit' => ''])

<div class="modal" @keydown.escape.stop.prevent="show = false" @click.self="show = false" tabindex="-1" role="dialog" aria-modal="true" aria-label="Úprava položky"
     x-init="const modal = new bootstrap.Modal($el); $watch('show', value => { if(value) modal.show(); else modal.hide(); }); $el.addEventListener('shown.bs.modal', () => { if (!show) modal.hide(); }); $el.addEventListener('hidden.bs.modal', () => { show = false; returnFocus?.focus(); });"
>
    <!-- Absolútne poziciovanie do presného stredu obrazovky, ktoré prebije Bootstrap vplyvy -->
    <div class="modal-dialog" style="pointer-events:auto;margin:0;position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #1e222d; border: 1px solid #2d3345; width: min(400px, calc(100vw - 32px)); border-radius: 6px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.5);">
        
        <!-- Hlavička -->
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background: #242936; border-bottom: 1px solid #2d3345;">
            <h5 class="modal-title" style="font-size: 14px; font-weight: 600; color: #3bc0c3; margin: 0;" x-text="{{ $attributes->get('title') ?? 'title' }}"></h5>
            <button type="button" aria-label="Zavrieť" class="btn-close btn-close-white" style="background: none; border: none; color: #fff; cursor: pointer; font-size: 12px;" @click="{{ $attributes->get('show') ?? 'show' }} = false">✕</button>
        </div>

        <!-- Obsah -->
        <div style="padding: 20px; color: #fff;">
            {{ $slot }}
        </div>

        <!-- Päta -->
        <div style="display: flex; justify-content: flex-end; gap: 10px; padding: 15px 20px; background: #242936; border-top: 1px solid #2d3345;">
            <button type="button" class="btn btn-sm" style="background: #31364a; border: 1px solid #4e566d; font-size: 12px; color: #fff; padding: 5px 15px; cursor: pointer; border-radius: 4px;" @click="{{ $attributes->get('show') ?? 'show' }} = false">Zrušiť</button>
            <button type="button" class="btn btn-sm" style="background: #3bc0c3; border: none; font-size: 12px; color: #1e222d; font-weight: 600; padding: 5px 15px; cursor: pointer; border-radius: 4px;" @click="{{ $submit }}">Uložiť</button>
        </div>

    </div>
</div>
