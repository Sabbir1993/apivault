<div class="w-12 flex flex-col items-center py-4 border-r border-border-theme bg-sidebar shrink-0 z-20">
    <button @click="switchActivity('collections')" :class="{'text-text-main border-l-2 border-accent': activeActivity === 'collections', 'text-text-dim opacity-50 hover:text-text-main hover:opacity-100': activeActivity !== 'collections'}" class="w-full py-3 flex justify-center mb-2" title="Collections">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
    </button>
    <button @click="switchActivity('environments')" :class="{'text-text-main border-l-2 border-accent': activeActivity === 'environments', 'text-text-dim opacity-50 hover:text-text-main hover:opacity-100': activeActivity !== 'environments'}" class="w-full py-3 flex justify-center mb-2" title="Environments">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path></svg>
    </button>
    <button @click="switchActivity('history')" :class="{'text-text-main border-l-2 border-accent': activeActivity === 'history', 'text-text-dim opacity-50 hover:text-text-main hover:opacity-100': activeActivity !== 'history'}" class="w-full py-3 flex justify-center mb-2" title="History">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    </button>
    <button @click="switchActivity('flows')" :class="{'text-text-main border-l-2 border-accent': activeActivity === 'flows', 'text-text-dim opacity-50 hover:text-text-main hover:opacity-100': activeActivity !== 'flows'}" class="w-full py-3 flex justify-center mb-2" title="Flows">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <rect x="3" y="10" width="5" height="5" rx="1" stroke-width="2"></rect>
            <rect x="16" y="5" width="5" height="5" rx="1" stroke-width="2"></rect>
            <rect x="16" y="15" width="5" height="5" rx="1" stroke-width="2"></rect>
            <path d="M8 12.5h3c1.5 0 2-1 2-2.5v-2c0-1.5 0.5-2.5 2-2.5h1" stroke-width="2" stroke-linecap="round"></path>
            <path d="M8 12.5h3c1.5 0 2 1 2 2.5v2c0 1.5 0.5 2.5 2 2.5h1" stroke-width="2" stroke-linecap="round"></path>
        </svg>
    </button>
    <button @click="switchActivity('mock-servers')" :class="{'text-text-main border-l-2 border-accent': activeActivity === 'mock-servers', 'text-text-dim opacity-50 hover:text-text-main hover:opacity-100': activeActivity !== 'mock-servers'}" class="w-full py-3 flex justify-center mb-2" title="Mock Servers">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v1m-4 8l-4-4m0 0l-4 4m4-4v12"></path></svg>
    </button>
    <button @click="switchActivity('monitors'); activeMainView = 'monitors'; fetchMonitors(); fetchMonitorDashboard()" :class="{'text-text-main border-l-2 border-accent': activeActivity === 'monitors', 'text-text-dim opacity-50 hover:text-text-main hover:opacity-100': activeActivity !== 'monitors'}" class="w-full py-3 flex justify-center mb-2" title="API Monitors">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
            <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
        </svg>
    </button>
</div>
