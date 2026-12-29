@props(['label' => 'More actions'])

{{-- "⋯" menu for secondary row actions; items use class="row-menu-item" (add "is-danger" for destructive ones). --}}
<div x-data="rowMenu" @keydown.escape.stop="close()" @click.outside="close()" @scroll.window.capture="close()" @resize.window="close()">
    <button type="button" x-ref="trigger" @click="toggle()" :aria-expanded="open.toString()" aria-haspopup="menu"
        aria-label="{{ __($label) }}" data-compact
        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-slate-800">
        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
    </button>
    <div x-cloak x-show="open" role="menu" :style="position" @click="close()"
        class="fixed z-[60] w-56 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl">
        {{ $slot }}
    </div>
</div>
