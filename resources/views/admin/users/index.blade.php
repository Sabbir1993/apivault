<x-app-layout>
    <div class="w-full flex flex-col p-6 bg-app" x-data="{ showResetModal: false, resetUser: null, resetUserName: '' }">
        <h1 class="text-2xl font-bold text-text-main mb-6">User Management</h1>

        @if(session('success'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 3000)" x-show="show" x-transition class="bg-green-600 text-white p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-600 text-white p-4 rounded mb-4">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Card -->
        <div class="bg-card border border-border-theme rounded-lg p-4 mb-6">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="block text-xs font-medium text-text-dim mb-1">Name</label>
                    <input type="text" name="name" value="{{ request('name') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by name">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-dim mb-1">Email</label>
                    <input type="text" name="email" value="{{ request('email') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by email">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-dim mb-1">Role</label>
                    <select name="role" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0">
                        <option value="">All Roles</option>
                        <option value="User" {{ request('role') === 'User' ? 'selected' : '' }}>User</option>
                        <option value="Super Admin" {{ request('role') === 'Super Admin' ? 'selected' : '' }}>Super Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-dim mb-1">Status</label>
                    <select name="status" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0">
                        <option value="">All Statuses</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-accent hover:bg-accent-hover text-white text-sm font-medium rounded px-4 py-2 transition-colors">
                        Filter
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-card border border-border-theme rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border-theme">
                    <thead class="bg-app">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-theme">
                        @foreach($users as $user)
                            <tr class="border-b border-border-theme last:border-b-0 hover:bg-accent/5 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main border-r border-border-theme last:border-r-0">{{ $user->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main border-r border-border-theme last:border-r-0">{{ $user->email }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main border-r border-border-theme last:border-r-0">
                                    <form action="{{ route('admin.users.updateRole', $user) }}" method="POST" class="flex items-center space-x-2">
                                        @csrf
                                        @method('PUT')
                                        <select name="role" onchange="this.form.submit()" class="bg-app border border-border-theme text-text-main text-xs rounded px-2 py-1 focus:ring-0 focus:border-accent">
                                            <option value="User" {{ $user->role === 'User' ? 'selected' : '' }}>User</option>
                                            <option value="Super Admin" {{ $user->role === 'Super Admin' ? 'selected' : '' }}>Super Admin</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm border-r border-border-theme last:border-r-0">
                                    @if($user->is_approved)
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-900 text-green-200">Approved</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-900 text-yellow-200">Pending</span>
                                    @endif

                                    @if($user->is_active)
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-900 text-blue-200">Active</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-900 text-red-200">Deactivated</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex items-center space-x-3">
                                    @if(!$user->is_approved)
                                        <form action="{{ route('admin.users.approve', $user) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="text-accent hover:text-accent-hover font-medium">Approve</button>
                                        </form>
                                    @endif

                                    @if($user->id !== auth()->id())
                                        <form action="{{ route('admin.users.toggleStatus', $user) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="{{ $user->is_active ? 'text-red-500 hover:text-red-400' : 'text-green-500 hover:text-green-400' }} font-medium">
                                                {{ $user->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.users.activity', $user) }}" class="text-gray-400 hover:text-white inline-flex items-center space-x-1" title="Analysis">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                    </a>
                                    <button @click="resetUser = {{ $user->id }}; resetUserName = '{{ $user->name }}'; showResetModal = true" class="text-yellow-400 hover:text-yellow-300" title="Reset Password">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            @if($users->hasPages())
                <div class="bg-app px-4 py-3 border-t border-border-theme">
                    {{ $users->withQueryString()->links('vendor.pagination.custom') }}
                </div>
            @endif
        </div>

        <!-- Reset Password Modal -->
        <div x-show="showResetModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showResetModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 transition-opacity" aria-hidden="true">
                    <div class="absolute inset-0 bg-black opacity-75"></div>
                </div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="showResetModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme">
                    <form :action="'{{ url('admin/users') }}/' + resetUser + '/reset-password'" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <h3 class="text-lg leading-6 font-medium text-text-main mb-4">
                                Reset Password for <span x-text="resetUserName" class="text-accent"></span>
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-text-dim mb-1">New Password</label>
                                    <input type="password" name="password" required class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-text-dim mb-1">Confirm New Password</label>
                                    <input type="password" name="password_confirmation" required class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0">
                                </div>
                                <div class="text-xs text-gray-500 italic">
                                    Policy: Min 8 chars, 1 uppercase, 1 lowercase, 1 special char, no sequences.
                                </div>
                            </div>
                        </div>
                        <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app border-t border-border-theme">
                            <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                                Reset Password
                            </button>
                            <button @click="showResetModal = false" type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:text-text-main sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
