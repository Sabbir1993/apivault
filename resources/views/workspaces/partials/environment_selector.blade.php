<div class="absolute top-2 right-4 z-10 flex items-center gap-1.5" x-show="activeActivity === 'collections'">
    <select x-model="currentEnvironmentId" class="block rounded border-border-theme bg-card text-text-dim shadow-sm focus:border-accent focus:ring focus:ring-accent focus:ring-opacity-50 text-xs py-1 pl-2 pr-6">
        <option value="" class="bg-card">No Environment</option>
        <template x-for="env in environments" :key="env.id">
            <option :value="env.id" x-text="env.name" class="bg-card"></option>
        </template>
    </select>
    <template x-if="currentEnvironmentId">
        <button @click="openEnvEditPanel()"
                class="flex items-center justify-center w-7 h-7 rounded border border-border-theme bg-card text-text-dim hover:text-accent hover:border-accent transition-colors"
                title="Edit Environment Variables">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
        </button>
    </template>
</div>
