<x-app-layout>
    <div class="w-full flex flex-col md:flex-row p-6 bg-app h-full overflow-hidden" x-data="{ mobileMenuOpen: false }">
        
        <!-- Mobile menu button -->
        <div class="md:hidden flex justify-between items-center mb-4">
            <h1 class="text-2xl font-bold text-text-main">System Dashboard</h1>
            <button @click="mobileMenuOpen = !mobileMenuOpen" class="text-text-dim hover:text-text-main focus:outline-none">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
        </div>

        <!-- Dashboard Sidebar -->
        <div :class="{'hidden': !mobileMenuOpen, 'block': mobileMenuOpen}" class="md:block w-full md:w-64 bg-card border border-border-theme shrink-0 flex flex-col transition-all duration-300 rounded-lg mb-6 md:mb-0 md:mr-6 h-fit shrink-0">
            <div class="p-4 border-b border-border-theme hidden md:block">
                <h2 class="text-lg font-bold text-text-main">System Dashboard</h2>
            </div>
            <nav class="flex-1 overflow-y-auto py-2">
                <a href="{{ route('admin.dashboard.index') }}" class="flex items-center px-4 py-3 text-sm font-medium transition-colors border-l-2 {{ request()->routeIs('admin.dashboard.index') ? 'bg-accent/10 border-accent text-accent' : 'border-transparent text-text-dim hover:bg-accent/5 hover:text-text-main' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    User List
                </a>
                <a href="{{ route('admin.dashboard.collections') }}" class="flex items-center px-4 py-3 text-sm font-medium transition-colors border-l-2 {{ request()->routeIs('admin.dashboard.collections') ? 'bg-accent/10 border-accent text-accent' : 'border-transparent text-text-dim hover:bg-accent/5 hover:text-text-main' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Collection List
                </a>
                <a href="{{ route('admin.dashboard.usage') }}" class="flex items-center px-4 py-3 text-sm font-medium transition-colors border-l-2 {{ request()->routeIs('admin.dashboard.usage') ? 'bg-accent/10 border-accent text-accent' : 'border-transparent text-text-dim hover:bg-accent/5 hover:text-text-main' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    Usage Matrix
                </a>
            </nav>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 overflow-x-hidden overflow-y-auto">
            @yield('dashboard_content')
        </div>
    </div>
</x-app-layout>
