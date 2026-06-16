<x-app-layout>
    @include('workspaces.partials.styles')
    <div class="flex h-full w-full bg-app text-text-dim" x-data="workspaceApp({{ $workspace->id }}, '{{ config('app.url') }}')"
         @mousemove.window="if(isResizingSidebar) { sidebarWidth = Math.max(200, Math.min(600, $event.clientX - $el.offsetLeft - 64)); } else if(isResizing) { responseHeight = Math.max(100, Math.min($el.clientHeight - 100, $el.clientHeight - $event.clientY + $el.getBoundingClientRect().top)); }"
         @mouseup.window="if(isResizingSidebar) { isResizingSidebar = false; document.body.style.userSelect = ''; document.body.style.cursor = ''; } isResizing = false"
         @keydown.window="handleGlobalKeydown($event)">
        
        @include('workspaces.partials.activity_bar')
        @include('workspaces.partials.sidebar')

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0 bg-app relative">
            @include('workspaces.partials.environment_selector')
            @include('workspaces.partials.request_view')
            @include('workspaces.partials.environment_settings')
            @include('workspaces.partials.mock_server_view')
            @include('workspaces.partials.flow_view')
            @include('workspaces.partials.monitor_dashboard')
            @include('workspaces.partials.empty_state')
        </div>

        @include('workspaces.partials.overlays')
        @include('workspaces.partials.modals')
        @include('workspaces.partials.env_quick_edit_panel')

    </div>

    @include('workspaces.partials.scripts')
</x-app-layout>
