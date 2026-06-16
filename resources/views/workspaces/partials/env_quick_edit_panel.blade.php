{{-- Env Quick-Edit Right Sidebar Panel --}}
<div x-show="envEditPanelOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="transform translate-x-full opacity-0"
     x-transition:enter-end="transform translate-x-0 opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="transform translate-x-0 opacity-100"
     x-transition:leave-end="transform translate-x-full opacity-0"
     class="fixed right-0 top-0 h-full w-[400px] bg-sidebar border-l border-border-theme z-[60] flex flex-col shadow-2xl"
     @keydown.escape.window="envEditPanelOpen = false">

    {{-- Header --}}
    <div class="flex items-center justify-between px-4 py-3 border-b border-border-theme shrink-0">
        <div class="min-w-0">
            <h3 class="text-sm font-semibold text-text-main">Edit Environment</h3>
            <p class="text-xs text-text-dim truncate mt-0.5"
               x-text="environments.find(e => e.id == currentEnvironmentId)?.name || ''"></p>
        </div>
        <button @click="envEditPanelOpen = false"
                class="text-text-dim hover:text-text-main p-1 ml-3 shrink-0 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Column Headers --}}
    <div class="grid grid-cols-[1fr_1fr_28px] gap-2 text-[10px] font-semibold text-text-dim uppercase tracking-wide px-4 py-2 border-b border-border-theme shrink-0">
        <span>Variable</span>
        <span>Value</span>
        <span></span>
    </div>

    {{-- Variable Rows --}}
    <div class="flex-1 overflow-y-auto px-4 py-3 space-y-1.5">
        <template x-for="(v, i) in envEditVars" :key="i">
            <div class="grid grid-cols-[1fr_1fr_28px] gap-2 items-center">
                <input type="text"
                       x-model="v.key"
                       placeholder="variable_name"
                       @keydown.enter="$nextTick(() => $el.closest('.grid').nextElementSibling?.querySelector('input')?.focus())"
                       class="bg-app text-xs text-text-main border border-border-theme rounded px-2 py-1.5 focus:outline-none focus:border-accent w-full"/>
                <input :type="v.is_secret ? 'password' : 'text'"
                       x-model="v.value"
                       placeholder="value"
                       class="bg-app text-xs text-text-main border border-border-theme rounded px-2 py-1.5 focus:outline-none focus:border-accent w-full"/>
                <button @click="removeEnvEditRow(i)"
                        class="flex items-center justify-center w-7 h-7 text-text-dim hover:text-red-400 transition-colors rounded hover:bg-red-400/10"
                        title="Remove">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </template>

        {{-- Add Variable Row button --}}
        <button @click="addEnvEditRow()"
                class="mt-2 flex items-center gap-1.5 text-xs text-accent hover:text-accent/80 transition-colors py-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add Variable
        </button>
    </div>

    {{-- Footer --}}
    <div class="px-4 py-3 border-t border-border-theme flex items-center justify-end gap-2 shrink-0">
        <button @click="envEditPanelOpen = false"
                class="px-3 py-1.5 text-xs rounded border border-border-theme bg-card text-text-dim hover:text-text-main hover:border-accent transition-colors">
            Cancel
        </button>
        <button @click="saveEnvEditPanel()"
                :disabled="envEditSaving"
                class="px-4 py-1.5 text-xs rounded bg-accent text-white hover:bg-accent/80 disabled:opacity-50 transition-colors flex items-center gap-1.5">
            <template x-if="envEditSaving">
                <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
            </template>
            <span x-text="envEditSaving ? 'Saving…' : 'Save'"></span>
        </button>
    </div>
</div>

{{-- Backdrop (click away to close) --}}
<div x-show="envEditPanelOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="envEditPanelOpen = false"
     class="fixed inset-0 bg-black/30 z-[59]">
</div>
