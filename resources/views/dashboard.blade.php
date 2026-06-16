<x-app-layout>
    <div class="h-full w-full overflow-y-auto bg-app p-6" x-data="dashboardApp()">
        <div class="max-w-7xl mx-auto space-y-6">
            
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-text-main">Welcome back, {{ auth()->user()->name }}</h1>
                    <p class="text-text-dim text-sm mt-1 opacity-70">Here's what's happening in your workspaces.</p>
                </div>
            </div>

            <!-- Analytics Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Total Requests -->
                <div class="bg-card border border-border-theme rounded-lg p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-medium text-text-dim">Total Requests</h3>
                        <div class="p-2 bg-blue-500/10 rounded-lg">
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-baseline">
                        <span class="text-3xl font-bold text-white">{{ number_format($totalRequests) }}</span>
                    </div>
                </div>

                <!-- Total Workspaces -->
                <div class="bg-card border border-border-theme rounded-lg p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-medium text-text-dim">Total Workspaces</h3>
                        <div class="p-2 bg-purple-500/10 rounded-lg">
                            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-baseline">
                        <span class="text-3xl font-bold text-white">{{ number_format($totalWorkspaces) }}</span>
                    </div>
                </div>

                <!-- Total Environments -->
                <div class="bg-card border border-border-theme rounded-lg p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-medium text-text-dim">Total Environments</h3>
                        <div class="p-2 bg-green-500/10 rounded-lg">
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-baseline">
                        <span class="text-3xl font-bold text-white">{{ number_format($totalEnvironments) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content: Workspaces -->
                <div class="lg:col-span-2 space-y-6">
                    @foreach($teams as $team)
                        <div class="bg-card border border-border-theme rounded-lg overflow-hidden">
                            <div class="px-6 py-4 border-b border-border-theme flex justify-between items-center">
                                <h3 class="text-lg font-semibold text-text-main">{{ $team->name }}</h3>
                                <span class="bg-app text-text-dim text-xs px-2 py-1 rounded border border-border-theme">{{ $team->workspaces->count() }} Workspaces</span>
                            </div>
                            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($team->workspaces as $workspace)
                                    <a href="{{ route('workspaces.show', $workspace) }}" class="group block bg-app border border-border-theme rounded-lg p-4 hover:border-accent hover:bg-accent/5 transition duration-200">
                                        <div class="flex items-start justify-between">
                                            <div class="p-2 bg-indigo-500/10 rounded-md group-hover:bg-indigo-500/20 transition-colors">
                                                <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                            </div>
                                            @if($workspace->visibility === 'public')
                                                <span class="text-[10px] uppercase tracking-wider text-green-400 bg-green-400/10 px-1.5 py-0.5 rounded">Public</span>
                                            @endif
                                        </div>
                                        <h4 class="mt-3 font-semibold text-text-main group-hover:text-accent transition-colors">{{ $workspace->name }}</h4>
                                        <p class="mt-1 text-sm text-text-dim opacity-70 line-clamp-2">{{ $workspace->description ?? 'No description provided.' }}</p>
                                        <div class="mt-4 pt-3 border-t border-border-theme flex items-center text-xs text-text-dim opacity-60">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                            <span>{{ $workspace->member_count }} members</span>
                                        </div>
                                    </a>
                                @endforeach
                                
                                <button @click="openCreateModal({{ $team->id }})" class="block bg-app border border-dashed border-border-theme rounded-lg p-4 hover:border-accent hover:bg-accent/5 transition duration-200 flex flex-col items-center justify-center text-center h-full min-h-[140px]">
                                    <div class="p-3 bg-card border border-border-theme rounded-full mb-2 group-hover:border-accent">
                                        <svg class="w-5 h-5 text-text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                                    </div>
                                    <span class="text-sm font-medium text-text-dim">Create New Workspace</span>
                                </button>
                            </div>
                        </div>
                    @endforeach

                    @if(isset($sharedWorkspaces))
                        <div class="bg-card border border-border-theme rounded-lg overflow-hidden mt-6">
                             <div class="px-6 py-4 border-b border-border-theme flex justify-between items-center">
                                <h3 class="text-lg font-semibold text-text-main">Shared With You</h3>
                            </div>
                            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @forelse($sharedWorkspaces as $workspace)
                                    <a href="{{ route('workspaces.show', $workspace) }}" class="group block bg-app border border-border-theme rounded-lg p-4 hover:border-accent hover:bg-accent/5 transition duration-200">
                                        <div class="flex items-start justify-between">
                                            <div class="p-2 bg-pink-500/10 rounded-md group-hover:bg-pink-500/20 transition-colors">
                                                <svg class="w-5 h-5 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path></svg>
                                            </div>
                                            <span class="text-[10px] uppercase tracking-wider text-indigo-400 bg-indigo-400/10 px-1.5 py-0.5 rounded">Shared</span>
                                        </div>
                                        <h4 class="mt-3 font-semibold text-text-main group-hover:text-accent transition-colors">{{ $workspace->name }}</h4>
                                        <p class="mt-1 text-sm text-text-dim opacity-70 line-clamp-2">Owner: {{ $workspace->team->name }}</p>
                                    </a>
                                @empty
                                    <div class="col-span-full text-center py-6 text-text-dim opacity-60 text-sm italic">
                                        No shared workspaces found.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Sidebar: Recent Activity -->
                <div class="col-span-1">
                    <div class="bg-card border border-border-theme rounded-lg overflow-hidden sticky top-6">
                        <div class="px-6 py-4 border-b border-border-theme">
                            <h3 class="text-lg font-semibold text-text-main">Recent Activity</h3>
                        </div>
                        <div class="p-0">
                            @if($recentActivity->count() > 0)
                                <ul class="divide-y divide-border-theme">
                                    @foreach($recentActivity as $activity)
                                        <li class="px-6 py-4 hover:bg-accent/5 transition-colors">
                                            <div class="flex flex-col">
                                                <div class="flex items-center justify-between mb-1">
                                                     @php
                                                        $methodColors = [
                                                            'GET' => 'text-green-400 bg-green-400/10',
                                                            'POST' => 'text-yellow-400 bg-yellow-400/10',
                                                            'PUT' => 'text-blue-400 bg-blue-400/10',
                                                            'DELETE' => 'text-red-400 bg-red-400/10',
                                                            'PATCH' => 'text-purple-400 bg-purple-400/10',
                                                        ];
                                                        $colorClass = $methodColors[$activity->method] ?? 'text-text-dim bg-text-dim/10';
                                                    @endphp
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $colorClass }}">{{ $activity->method }}</span>
                                                    <span class="text-xs text-text-dim opacity-70">{{ $activity->created_at->diffForHumans() }}</span>
                                                </div>
                                                <p class="text-sm text-text-main opacity-90 font-mono truncate mb-1" title="{{ $activity->url }}">{{ Str::limit($activity->url, 30) }}</p>
                                                <div class="flex items-center justify-between text-xs">
                                                    <span class="text-text-dim">
                                                        {{ $activity->workspace->name ?? 'Unknown Workspace' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="px-6 py-8 text-center">
                                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-app border border-border-theme mb-3">
                                        <svg class="w-6 h-6 text-text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    </div>
                                    <p class="text-text-dim text-sm">No recent activity found.</p>
                                    <p class="text-text-dim opacity-60 text-xs mt-1">Start making requests to see them here.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Workspace Modal -->
        <div x-show="showModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity pointer-events-none" aria-hidden="true" @click="showModal = false">
                    <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
                </div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                    <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <h3 class="text-lg leading-6 font-medium text-text-main mb-4">Create New Workspace</h3>
                        <div class="mb-4">
                            <label class="block text-text-dim text-sm font-medium mb-2">Name</label>
                            <input type="text" x-model="newWorkspaceName" @keydown.enter="submitWorkspace" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Workspace Name">
                        </div>
                        <div class="mb-4">
                            <label class="block text-text-dim text-sm font-medium mb-2">Description</label>
                            <textarea x-model="newWorkspaceDescription" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Optional description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="bg-app px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-border-theme">
                        <button @click="submitWorkspace" type="button" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                            Create Workspace
                        </button>
                        <button @click="showModal = false" type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:text-text-main sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dashboardApp() {
            return {
                showModal: false,
                targetTeamId: null,
                newWorkspaceName: '',
                newWorkspaceDescription: '',

                openCreateModal(teamId) {
                    this.targetTeamId = teamId;
                    this.newWorkspaceName = '';
                    this.newWorkspaceDescription = '';
                    this.showModal = true;
                },

                submitWorkspace() {
                    if (!this.newWorkspaceName) {
                        toastr.error('Please enter a workspace name');
                        return;
                    }

                    axios.post('/api/workspaces', {
                        team_id: this.targetTeamId,
                        name: this.newWorkspaceName,
                        description: this.newWorkspaceDescription,
                        visibility: 'team'
                    })
                    .then(response => {
                        toastr.success('Workspace created successfully');
                        window.location.href = `${window.APP_URL}/workspaces/${response.data.id}`;
                    })
                    .catch(error => {
                        toastr.error('Error creating workspace: ' + (error.response?.data?.message || error.message));
                    });
                }
            }
        }
    </script>
</x-app-layout>
