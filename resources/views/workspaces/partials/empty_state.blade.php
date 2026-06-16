<!-- Request Empty State -->
<template x-if="!currentRequest && activeMainView === 'request'">
    <div class="flex flex-col items-center justify-center h-full text-text-dim/40 select-none">
        <svg class="w-20 h-20 mb-6 opacity-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        <h3 class="text-lg font-medium text-text-dim/60 mb-1">No Request Selected</h3>
        <p class="text-sm">Select a request from the sidebar or click <span class="bg-accent/10 px-1.5 py-0.5 rounded text-accent text-[10px] font-bold">+</span> to create one</p>
    </div>
</template>

<!-- Environment Empty State -->
<template x-if="!editingEnvironment && activeMainView === 'environment_settings'">
    <div class="flex flex-col items-center justify-center h-full text-text-dim/40 select-none">
        <svg class="w-20 h-20 mb-6 opacity-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
        </svg>
        <h3 class="text-lg font-medium text-text-dim/60 mb-1">No Environment Selected</h3>
        <p class="text-sm">Manage your variables by selecting an environment</p>
    </div>
</template>

<!-- Mock Server Empty State -->
<template x-if="!currentMockServer && activeMainView === 'mock-server'">
    <div class="flex flex-col items-center justify-center h-full text-text-dim/40 select-none">
        <svg class="w-20 h-20 mb-6 opacity-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path>
        </svg>
        <h3 class="text-lg font-medium text-text-dim/60 mb-1">No Mock Server Selected</h3>
        <p class="text-sm">Select a mock server to view its endpoints and logs</p>
    </div>
</template>

<!-- Flow Empty State -->
<template x-if="!currentFlow && activeMainView === 'flow-editor'">
    <div class="flex flex-col items-center justify-center h-full text-text-dim/40 select-none">
        <svg class="w-20 h-20 mb-6 opacity-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <rect x="3" y="10" width="5" height="5" rx="1" stroke-width="1"></rect>
            <rect x="16" y="5" width="5" height="5" rx="1" stroke-width="1"></rect>
            <rect x="16" y="15" width="5" height="5" rx="1" stroke-width="1"></rect>
            <path d="M8 12.5h3c1.5 0 2-1 2-2.5v-2c0-1.5 0.5-2.5 2-2.5h1" stroke-width="1" stroke-linecap="round"></path>
            <path d="M8 12.5h3c1.5 0 2 1 2 2.5v2c0 1.5 0.5 2.5 2 2.5h1" stroke-width="1" stroke-linecap="round"></path>
        </svg>
        <h3 class="text-lg font-medium text-text-dim/60 mb-1">No Flow Selected</h3>
        <p class="text-sm">Select a flow to start orchestrating your API calls</p>
    </div>
</template>
