<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel Postman') }}</title>
    <link rel="icon" href="{{ asset('assets/images/logo.png') }}" type="image/png">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Toastr -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Prism.js -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-json.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/handlebars@latest/dist/handlebars.js"></script>

    <!-- Scripts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//unpkg.com/alpinejs" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/jerosoler/Drawflow/dist/drawflow.min.css">
    <script src="https://cdn.jsdelivr.net/gh/jerosoler/Drawflow/dist/drawflow.min.js"></script>
    <!-- <link rel="stylesheet" href="https://unpkg.com/drawflow@x.x.xx/dist/drawflow.min.css" /> -->
    <!-- <script src="https://unpkg.com/drawflow@x.x.xx/dist/drawflow.min.js"></script> -->
    <script>
        // Immediate theme initialization to prevent flash
        (function() {
            const savedTheme = localStorage.getItem('app-theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <style>
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        [data-theme='dark'] ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 4px;
        }
        [data-theme='dark'] ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.3);
        }
        [data-theme='dark'] ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }
    </style>
    <script>

        document.addEventListener('alpine:init', () => {
            Alpine.store('passwordModal', {
                open: {{ $errors->has('password') || $errors->has('current_password') ? 'true' : 'false' }},
                toggle() { this.open = ! this.open }
            });

            Alpine.store('theme', {
                current: localStorage.getItem('app-theme') || 'dark',
                set(theme) {
                    this.current = theme;
                    localStorage.setItem('app-theme', theme);
                    document.documentElement.setAttribute('data-theme', theme);
                }
            });

            Alpine.store('notifications', {
                list: [],
                soundEnabled: {{ Auth::user() && Auth::user()->notification_sound_enabled ? 'true' : 'false' }},
                recentlyUpdatedIds: [],
                
                init() {
                    this.load();
                },
                load() {
                    axios.get('/api/notifications').then(res => {
                        this.list = res.data;
                    });
                },
                get unreadCount() {
                    return this.list.filter(n => !n.is_read).length;
                },
                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    axios.post('/api/user/preferences', { notification_sound_enabled: this.soundEnabled });
                },
                markAllAsRead() {
                    if (this.unreadCount > 0) {
                        axios.post('/api/notifications/mark-read').then(() => {
                            this.list.forEach(n => n.is_read = true);
                        });
                    }
                },
                add(notification) {
                    this.list.unshift(notification);
                    if (notification.auditable_id && notification.type !== 'deleted') {
                        this.recentlyUpdatedIds.push(notification.auditable_id);
                    }
                    window.dispatchEvent(new CustomEvent('notification-received', { detail: notification }));
                },
                clear() {
                    axios.delete('/api/notifications').then(() => {
                        this.list = [];
                    });
                },
                handleClick(notif) {
                    if (notif.type === 'deleted') return;
                    
                    if (notif.auditable_type.includes('Collection')) {
                        window.location.href = `/workspaces/${notif.workspace_id}?collection=${notif.auditable_id}`;
                    } else if (notif.auditable_type.includes('Request')) {
                        window.location.href = `/workspaces/${notif.workspace_id}?request=${notif.auditable_id}`;
                    } else if (notif.auditable_type.includes('MockServer')) {
                        window.location.href = `/workspaces/${notif.workspace_id}?mock=${notif.auditable_id}`;
                    }
                },
                formatTime(time) {
                    const date = new Date(time);
                    const now = new Date();
                    const diffMs = now - date;
                    const diffMins = Math.floor(diffMs / 60000);
                    const diffHours = Math.floor(diffMs / 3600000);
                    
                    // Show relative time if within 6 hours
                    if (diffMins < 1) return 'Just now';
                    if (diffMins < 60) return diffMins + ' min ago';
                    if (diffHours < 6) return diffHours + ' hr ago';
                    
                    // Show date and time for older notifications
                    return date.toLocaleDateString([], { month: 'short', day: 'numeric' }) + 
                           ' ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                }
            });
        });

        // Toastr Configuration
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "toast-bottom-left",
            "timeOut": "3000"
        };

        @if(session('status'))
            toastr.success("{{ session('status') }}");
        @endif

        // Axios Configuration
        axios.defaults.timeout = 120000; // 2 minutes
        axios.defaults.baseURL = '{{ config("app.url") }}';
        axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // Add Bearer Token if present (for Desktop App)
        const authToken = localStorage.getItem('auth_token');
        if (authToken) {
            axios.defaults.headers.common['Authorization'] = `Bearer ${authToken}`;
        }

        // Global interceptor for 401 Unauthorized
        axios.interceptors.response.use(
            response => response,
            error => {
                if (error.response && error.response.status === 401) {
                    window.location.href = '{{ url('/login') }}';
                }
                return Promise.reject(error);
            }
        );

        window.IS_NATIVE = typeof window.apiVaultNative !== 'undefined';

        window.Pusher = Pusher;
        // window.Pusher.logToConsole = true; // Enable logging for debugging
        @php
            $reverbScheme = env('REVERB_SCHEME', 'https');
            $forceTLS = $reverbScheme === 'https';
        @endphp
        const echoConfig = {
            broadcaster: 'reverb',
            key: '{{ env("REVERB_APP_KEY") }}',
            wsHost: '{{ env("REVERB_HOST", "localhost") }}',
            wsPort: {{ env("REVERB_PORT", 80) }},
            wssPort: {{ env("REVERB_PORT", 443) }},
            forceTLS: {{ $forceTLS ? 'true' : 'false' }},
            enabledTransports: ['{{ $forceTLS ? "wss" : "ws" }}'],
            disableStats: true,
            authEndpoint: '{{ config("app.url") }}/broadcasting/auth',
        };
        window.Echo = new Echo(echoConfig);

        window.APP_URL = "{{ config('app.url') }}";
    </script>

    <style>
        [x-cloak] { display: none !important; }
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        :root {
            /* Dark (Default) */
            --bg-app: #1e1e1e;
            --bg-nav: #252526;
            --bg-card: #252526;
            --bg-sidebar: #252526;
            --border-color: #333333;
            --text-main: #ffffff;
            --text-dim: #d1d5db;
            --accent: #6366f1;
            --accent-rgb: 99, 102, 241;
            --accent-hover: #4f46e5;
            --nav-text: #d1d5db;
            --nav-text-hover: #ffffff;
        }

        [data-theme='light'] {
            --bg-app: #ffffff;
            --bg-nav: #ffffff;
            --bg-card: #ffffff;
            --bg-sidebar: #f9f9f9;
            --border-color: rgba(0, 0, 0, 0.05);
            --text-main: #212121;
            --text-dim: #6b6b6b;
            --accent: #0060df;
            --accent-rgb: 0, 96, 223;
            --accent-hover: #0050bc;
            --nav-text: #6b6b6b;
            --nav-text-hover: #212121;
        }

        [data-theme='official'] {
            --bg-app: #0c0d21;
            --bg-nav: #131432;
            --bg-card: rgba(30, 31, 60, 0.8);
            --bg-sidebar: #131432;
            --border-color: rgba(255, 255, 255, 0.08);
            --text-main: #ffffff;
            --text-dim: #94a3b8;
            --accent: #ec3336;
            --accent-rgb: 236, 51, 54;
            --accent-purple: #8b5cf6;
            --accent-purple-rgb: 139, 92, 246;
            --accent-hover: #d32f2f;
            --nav-text: #94a3b8;
            --nav-text-hover: #ffffff;
            --bg-gradient: radial-gradient(at 0% 0%, rgba(79, 70, 229, 0.2) 0px, transparent 50%), 
                           radial-gradient(at 100% 0%, rgba(139, 92, 246, 0.2) 0px, transparent 50%),
                           radial-gradient(at 50% 50%, rgba(99, 102, 241, 0.1) 0px, transparent 50%);
        }

        body {
            background-color: var(--bg-app);
            background-image: var(--bg-gradient, none);
            background-attachment: fixed;
            color: var(--text-dim);
            transition: background 0.3s ease;
        }

        .bg-glass {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
        }

        .text-main { color: var(--text-main); }
        .bg-app { background-color: var(--bg-app); }
        .bg-nav { background-color: var(--bg-nav); }
        .bg-card { background-color: var(--bg-card); }
        .bg-sidebar { background-color: var(--bg-sidebar); }
        .border-theme { border-color: var(--border-color); }
        .accent-bg { background-color: var(--accent); }
        .accent-text { color: var(--accent); }

        /* Official Theme Specific Overrides */
        [data-theme='official'] .bg-sidebar {
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
        }

        /* Global Soft Focus for Inputs */
        input:focus, textarea:focus, select:focus {
            outline: none !important;
            border-color: var(--accent) !important;
            box-shadow: 0 0 0 3px rgba(var(--accent-rgb), 0.1) !important;
        }

        /* Sidebar Item States */
        .hover-bg:hover { background-color: rgba(var(--accent-rgb), 0.05); }
        .active-bg { background-color: rgba(var(--accent-purple-rgb), 0.15); color: var(--text-main); }

        [data-theme='official'] .border-accent {
            box-shadow: 0 0 10px rgba(var(--accent-rgb), 0.4);
        }
        [data-theme='official'] .border-accent-purple {
            box-shadow: 0 0 10px rgba(var(--accent-purple-rgb), 0.4);
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        app: 'var(--bg-app)',
                        nav: 'var(--bg-nav)',
                        card: 'var(--bg-card)',
                        sidebar: 'var(--bg-sidebar)',
                        'border-theme': 'var(--border-color)',
                        'text-main': 'var(--text-main)',
                        'text-dim': 'var(--text-dim)',
                        accent: 'rgba(var(--accent-rgb), <alpha-value>)',
                        'accent-hover': 'var(--accent-hover)',
                        'accent-purple': 'var(--accent-purple)',
                        'accent-purple-hover': 'var(--accent-purple-hover)',
                        'nav-text': 'var(--nav-text)',
                        'nav-hover': 'var(--nav-text-hover)',
                    }
                }
            },
            // Softer focus rings across the app
            variants: {
                extend: {
                    ringColor: ['focus'],
                    ringWidth: ['focus'],
                }
            }
        }

        // Theme Initialization is already handled in the head
    </script>
</head>
<body class="font-sans antialiased bg-app text-text-dim h-screen flex flex-col overflow-hidden" oncontextmenu="return false;">
    <!-- Navigation -->
        <nav x-data="{ open: false }" class="bg-nav border-b border-border-theme shrink-0 relative z-50">
            <div class="w-full px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-14">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="shrink-0 flex items-center gap-3">
                            <a href="{{ route('dashboard') }}" class="font-bold text-lg text-text-main flex items-center gap-2">
                                <img src="{{ asset('assets/images/ssl-wireless.png') }}" alt="SSL Wireless" class="h-8 brightness-0 invert" :class="$store.theme.current === 'light' ? 'brightness-100 invert-0' : ''">
                                <span>ApiVault</span>
                            </a>
                            <template x-if="window.IS_NATIVE">
                                <span class="bg-green-500/10 text-green-500 text-[10px] px-2 py-0.5 rounded-full border border-green-500/20 font-bold uppercase tracking-wider">
                                    Native
                                </span>
                            </template>
                        </div>

                        <!-- Navigation Links -->
                        <div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 text-nav-text hover:text-nav-hover hover:border-accent focus:outline-none focus:text-nav-hover focus:border-accent transition duration-150 ease-in-out {{ request()->routeIs('dashboard') ? 'border-accent text-nav-hover' : 'border-transparent' }}">
                                Dashboard
                            </a>
                            @if(Auth::user()->role === 'Super Admin')
                                <a href="{{ route('admin.dashboard.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 text-nav-text hover:text-nav-hover hover:border-accent focus:outline-none focus:text-nav-hover focus:border-accent transition duration-150 ease-in-out {{ request()->routeIs('admin.dashboard.*') ? 'border-accent text-nav-hover' : 'border-transparent' }}">
                                    System Dashboard
                                </a>
                                <a href="{{ url('log-viewer') }}" x-show="!window.IS_NATIVE" target="_blank" class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 text-nav-text hover:text-nav-hover hover:border-accent focus:outline-none focus:text-nav-hover focus:border-accent transition duration-150 ease-in-out border-transparent">
                                    Logs <svg xmlns="http://www.w3.org/2000/svg" class="ml-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                </a>
                            @endif
                            <button @click="$dispatch('open-analytics')" class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 text-nav-text hover:text-nav-hover hover:border-accent focus:outline-none focus:text-nav-hover focus:border-accent transition duration-150 ease-in-out border-transparent">
                                Analytics
                            </button>
                            <a href="{{ route('full-checks.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 text-nav-text hover:text-nav-hover hover:border-accent focus:outline-none focus:text-nav-hover focus:border-accent transition duration-150 ease-in-out {{ request()->routeIs('full-checks.*') ? 'border-accent text-nav-hover' : 'border-transparent' }}">
                                Web Check
                            </a>
                        </div>
                    </div>

                    <!-- Notifications, Settings & Theme Dropdown -->
                    <div class="hidden sm:flex sm:items-center sm:ml-6 gap-4 relative">
                        <!-- Notifications -->
                        <div class="relative" x-data="{ open: false }" @notification-received.window="if($store.notifications.soundEnabled) $refs.notifSound.play()">
                            <audio x-ref="notifSound" src="{{ asset('assets/sounds/notification.mp3') }}" preload="auto"></audio>
                            <button @click="open = ! open; if(open) $store.notifications.markAllAsRead()" class="relative p-2 text-nav-text hover:text-nav-hover focus:outline-none transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                                <template x-if="$store.notifications.unreadCount > 0">
                                    <span class="absolute top-1.5 right-1.5 flex h-4 w-4">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-accent opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-4 w-4 bg-accent text-[10px] items-center justify-center text-white font-bold" x-text="$store.notifications.unreadCount"></span>
                                    </span>
                                </template>
                            </button>

                            <!-- Notification Dropdown -->
                            <div x-show="open" @click.away="open = false" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" class="origin-top-right absolute right-0 mt-2 w-80 rounded-xl shadow-2xl py-1 bg-card ring-1 ring-black ring-opacity-5 border border-border-theme z-50 overflow-hidden" x-cloak>
                                <div class="px-4 py-3 border-b border-border-theme flex justify-between items-center bg-accent/5">
                                    <span class="text-sm font-bold text-text-main">Notifications</span>
                                    <button @click="$store.notifications.clear()" class="text-[10px] text-accent hover:text-accent-hover font-medium underline">Clear all</button>
                                </div>
                                <div class="max-h-96 overflow-y-auto scrollbar-hide divide-y divide-border-theme/50">
                                    <template x-if="$store.notifications.list.length === 0">
                                        <div class="px-4 py-8 text-center text-text-dim/60 italic text-xs">No new notifications</div>
                                    </template>
                                    <template x-for="notif in $store.notifications.list" :key="notif.id">
                                        <div class="px-4 py-3 bg-card border-b border-border-theme/30" 
                                             :class="{'bg-accent/5': !notif.is_read}">
                                            <div class="flex gap-3">
                                                <div class="shrink-0 mt-1">
                                                    <div class="w-8 h-8 rounded-full bg-accent/10 flex items-center justify-center text-accent">
                                                        <template x-if="notif.type === 'created'"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg></template>
                                                        <template x-if="notif.type === 'updated'"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg></template>
                                                         <template x-if="notif.type === 'deleted'"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></template>
                                                        <template x-if="notif.type === 'comment_created'"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg></template>
                                                    </div>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-xs text-text-main leading-tight mb-1" x-text="notif.data.message"></p>
                                                    <span class="text-[10px] text-text-dim/60" x-text="$store.notifications.formatTime(notif.created_at)"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Theme Switcher -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = ! open" class="flex items-center text-sm font-medium text-nav-text hover:text-nav-hover focus:outline-none transition duration-150 ease-in-out">
                                <div class="flex items-center gap-2">
                                    <template x-if="$store.theme.current === 'dark'">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                                    </template>
                                    <template x-if="$store.theme.current === 'light'">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 5a7 7 0 100 14 7 7 0 000-14z"></path></svg>
                                    </template>
                                    <template x-if="$store.theme.current === 'official'">
                                        <svg class="w-4 h-4 text-[#ec3336]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L1 21h22L12 2z"></path></svg>
                                    </template>
                                    <span class="capitalize" x-text="$store.theme.current"></span>
                                </div>
                                <div class="ml-1 opacity-50">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>

                            <div x-show="open" @click.away="open = false" class="origin-top-right absolute right-0 mt-2 w-36 rounded-md shadow-lg py-1 bg-card ring-1 ring-black ring-opacity-5 border border-border-theme z-50 overflow-hidden" x-cloak>
                                <button @click="$store.theme.set('dark'); open = false" 
                                    class="w-full text-left px-4 py-2 text-sm transition-colors flex items-center justify-between"
                                    :class="$store.theme.current === 'dark' ? 'bg-accent/10 text-accent font-semibold' : 'text-text-dim hover:bg-accent/5'">
                                    <span>Dark</span>
                                    <template x-if="$store.theme.current === 'dark'">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                    </template>
                                </button>
                                <button @click="$store.theme.set('light'); open = false" 
                                    class="w-full text-left px-4 py-2 text-sm transition-colors flex items-center justify-between"
                                    :class="$store.theme.current === 'light' ? 'bg-accent/10 text-accent font-semibold' : 'text-text-dim hover:bg-accent/5'">
                                    <span>Light</span>
                                    <template x-if="$store.theme.current === 'light'">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                    </template>
                                </button>
                                <button @click="$store.theme.set('official'); open = false" 
                                    class="w-full text-left px-4 py-2 text-sm transition-colors flex items-center justify-between"
                                    :class="$store.theme.current === 'official' ? 'bg-accent/10 text-accent font-semibold' : 'text-text-dim hover:bg-accent/5'">
                                    <span>Official</span>
                                    <template x-if="$store.theme.current === 'official'">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                    </template>
                                </button>
                            </div>
                        </div>

                        <div class="ml-3 relative" x-data="{ open: false }">
                            <div>
                                <button @click="open = ! open" class="flex items-center text-sm font-medium text-nav-text hover:text-nav-hover focus:outline-none transition duration-150 ease-in-out">
                                    <div>{{ Auth::user()->name }}</div>

                                    <div class="ml-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </div>

                            <div x-show="open" @click.away="open = false" class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-card ring-1 ring-black ring-opacity-5 border border-border-theme z-50 px-2" x-cloak>
                                <div class="px-3 py-2 border-b border-border-theme/50 mb-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-text-dim/60">Notifications</span>
                                        <button @click="$store.notifications.toggleSound()" class="text-accent transition-colors">
                                            <template x-if="$store.notifications.soundEnabled">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path></svg>
                                            </template>
                                            <template x-if="!$store.notifications.soundEnabled">
                                                <svg class="w-4 h-4 text-text-dim/40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" opacity=".5"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"></path></svg>
                                            </template>
                                        </button>
                                    </div>
                                </div>
                                <button @click="$store.passwordModal.toggle(); open = false" class="block w-full text-left px-2 py-2 text-sm text-text-dim hover:bg-accent/5 rounded-md transition duration-150 ease-in-out">
                                    Change Password
                                </button>
                                <form method="POST" action="{{ route('logout') }}" onsubmit="localStorage.removeItem('auth_token');">
                                    @csrf
                                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-text-dim hover:bg-accent/5 focus:outline-none transition duration-150 ease-in-out">
                                        Log Out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto min-h-0">
            {{ $slot }}
        </main>

        <!-- Password Change Modal -->
        <div x-data="{ 
            newPassword: '', 
            get hasMinLength() { return this.newPassword.length >= 8 },
            get hasUpper() { return /[A-Z]/.test(this.newPassword) },
            get hasLower() { return /[a-z]/.test(this.newPassword) },
            get hasSymbol() { return /[!@#$%^&*(),.?&quot;:{}|<>]/.test(this.newPassword) },
            get hasNoSequence() {
                if (this.newPassword.length < 3) return false;
                const seqs = ['0123456789', '9876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihfedcba'];
                const val = this.newPassword.toLowerCase();
                for (let seq of seqs) {
                    for (let i = 0; i <= seq.length - 3; i++) {
                        if (val.includes(seq.substring(i, i + 3))) return false;
                    }
                }
                return true;
            },
            showCurrent: false, showNew: false,
            suggestedPassword: '',
            showSuggestion: false,
            usedSuggestion: false,
            generateStrongPassword() {
                const lower = 'abcdefghijklmnopqrstuvwxyz';
                const upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                const numbers = '0123456789';
                const symbols = '!@#$%^&*()?{}|<>';
                const all = lower + upper + numbers + symbols;
                
                let password = '';
                password += lower.charAt(Math.floor(Math.random() * lower.length));
                password += upper.charAt(Math.floor(Math.random() * upper.length));
                password += numbers.charAt(Math.floor(Math.random() * numbers.length));
                password += symbols.charAt(Math.floor(Math.random() * symbols.length));
                
                for (let i = 0; i < 12; i++) {
                    password += all.charAt(Math.floor(Math.random() * all.length));
                }
                
                this.suggestedPassword = password.split('').sort(() => 0.5 - Math.random()).join('');
            },
            useStrongPassword() {
                this.newPassword = this.suggestedPassword;
                this.showSuggestion = false;
                this.usedSuggestion = true;
                // Update confirm password field if it exists
                document.getElementsByName('password_confirmation').forEach(el => el.value = this.suggestedPassword);
            }
         }" x-init="generateStrongPassword()" x-show="$store.passwordModal.open" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="$store.passwordModal.open" class="fixed inset-0 transition-opacity pointer-events-none" aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-900 opacity-75 pointer-events-auto" @click="$store.passwordModal.open = false"></div>
                </div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="$store.passwordModal.open" @click.away="$store.passwordModal.open = false" class="inline-block align-bottom bg-[#252526] rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-[#333333] relative z-10">
                    <form method="POST" action="{{ route('password.change') }}">
                        @csrf
                        <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <h3 class="text-lg leading-6 font-medium text-white mb-4">Change Password</h3>
                            
                            <!-- Current Password -->
                            <div class="mb-4">
                                <!-- Accessibility: Hidden Username Field -->
                                <input type="text" name="username" autocomplete="username" class="hidden" style="display:none;">
                                
                                <label for="current_password" class="block text-sm font-medium text-gray-400">Current Password</label>
                                <div class="relative">
                                    <input :type="showCurrent ? 'text' : 'password'" name="current_password" id="current_password" autocomplete="current-password" class="mt-1 block w-full bg-[#1e1e1e] border border-[#444] rounded-md shadow-sm py-2 px-3 text-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm pr-10" required>
                                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="showCurrent = !showCurrent">
                                        <svg x-show="!showCurrent" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <svg x-show="showCurrent" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                                @error('current_password')
                                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- New Password -->
                            <div class="mb-4">
                                <label for="password" class="block text-sm font-medium text-gray-400">New Password</label>
                                <div class="relative" @click.away="showSuggestion = false">
                                    <input x-model="newPassword" :type="showNew ? 'text' : 'password'" name="password" id="password" autocomplete="new-password" 
                                           @focus="if(!newPassword && !usedSuggestion) showSuggestion = true"
                                           class="mt-1 block w-full bg-[#1e1e1e] border border-[#444] rounded-md shadow-sm py-2 px-3 text-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm pr-10" required>
                                    
                                    <!-- Strong Password Suggestion Popup -->
                                    <div x-show="showSuggestion" 
                                         x-transition:enter="transition ease-out duration-200"
                                         x-transition:enter-start="opacity-0 translate-y-2"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-150"
                                         x-transition:leave-start="opacity-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 translate-y-2"
                                         class="absolute bottom-full left-0 mb-2 w-full bg-[#2d2d2d] border border-[#444] rounded-lg shadow-2xl p-4 z-50 text-sm">
                                        
                                        <div class="flex items-start gap-3 mb-3">
                                            <div class="mt-1 text-blue-400">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                                                    <path fill-rule="evenodd" d="M15.75 1.5a6.75 6.75 0 00-6.651 7.906c.067.39-.032.717-.221.906l-6.5 6.499a3 3 0 00-.878 2.121v2.818c0 .414.336.75.75.75h2.818a3 3 0 002.121-.878l.572-.572a3 3 0 011.578-.853l.04-.008a3 3 0 001.643-.993.75.75 0 00.106-.547l-.5-2.25a.75.75 0 00-.518-.558l-1.44-.36a.75.75 0 01-.58-.696V10.25a.75.75 0 00-.75-.75h-.75a.75.75 0 00-.75.75v1.25H9a.75.75 0 00.75.75h1.25a.75.75 0 00.75-.75V11.25a.75.75 0 00-.75-.75h-.75a.75.75 0 00-.75.75v.07l.215.054a2.25 2.25 0 011.554 1.673l.5 2.25a2.25 2.25 0 01-.318 1.639c-.118.163-.152.342-.126.5.029.17.159.297.33.313l.04.004a4.5 4.5 0 002.367 1.28l.572.571a4.5 4.5 0 003.181 1.318h2.818c1.243 0 2.25-1.007 2.25-2.25v-2.818a4.5 4.5 0 00-1.318-3.182l-5.325-5.325A6.75 6.75 0 0015.75 1.5zM9 13.5v-2.25a2.25 2.25 0 012.25-2.25h2.25a2.25 2.25 0 012.25 2.25v2.25a2.25 2.25 0 01-2.25 2.25h-2.25A2.25 2.25 0 019 13.5z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                            <div class="flex-1">
                                                <h3 class="font-semibold text-gray-200 mb-1">Use a strong password?</h3>
                                                <p class="text-gray-400 text-xs mb-3">
                                                    The browser can create a strong password for you.
                                                </p>
                                                <div class="bg-[#1e1e1e] border border-[#444] rounded p-2 mb-3 font-mono text-center text-indigo-400 select-all" x-text="suggestedPassword"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="showSuggestion = false" class="px-3 py-1.5 text-xs font-medium text-gray-300 hover:text-white border border-[#444] rounded hover:bg-[#333] transition-colors">
                                                Choose my own
                                            </button>
                                            <button type="button" @click="useStrongPassword()" class="px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded hover:bg-indigo-700 transition-colors shadow-lg shadow-indigo-500/30">
                                                Use strong password
                                            </button>
                                        </div>

                                        <!-- Arrow -->
                                        <div class="absolute w-3 h-3 bg-[#2d2d2d] border-b border-r border-[#444] transform rotate-45 left-6 -bottom-1.5"></div>
                                    </div>
                                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="showNew = !showNew">
                                        <svg x-show="!showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <svg x-show="showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror

                                <!-- Password Policy Checklist -->
                                <div class="mt-3 grid grid-cols-2 gap-2 text-[10px]">
                                    <div :class="hasMinLength ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                        Min 8 Characters
                                    </div>
                                    <div :class="hasUpper ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                        1 Uppercase
                                    </div>
                                    <div :class="hasLower ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                        1 Lowercase
                                    </div>
                                    <div :class="hasSymbol ? 'text-green-500' : 'text-gray-500'" class="flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                        1 Special Char
                                    </div>
                                    <div :class="newPassword.length === 0 ? 'text-gray-500' : (hasNoSequence ? 'text-green-500' : 'text-red-500')" class="flex items-center gap-1 col-span-2">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                        No Sequential Chars (e.g. 123, abc)
                                    </div>
                                </div>
                            </div>

                            <!-- Confirm Password -->
                            <div class="mb-4">
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-400">Confirm Password</label>
                                <div class="relative">
                                    <input :type="showNew ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" autocomplete="new-password" class="mt-1 block w-full bg-[#1e1e1e] border border-[#444] rounded-md shadow-sm py-2 px-3 text-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm pr-10" required>
                                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200" @click="showNew = !showNew">
                                        <svg x-show="!showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <svg x-show="showNew" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="display: none;">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="bg-[#1e1e1e] px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-[#333333]">
                            <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm">
                                Update
                            </button>
                            <button type="button" @click="$store.passwordModal.open = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-[#444] shadow-sm px-4 py-2 bg-[#252526] text-base font-medium text-gray-300 hover:text-white hover:bg-[#333] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Analytics Modal -->
        <div x-data="{ 
            open: false, 
            requests: [], 
            loading: false,
            viewMode: 'asc', // 'asc' = Most Vulnerable (lowest score), 'desc' = Most Secure (highest score)
            sortCol: 'min_score',
            sortAsc: true,
            async load() {
                this.loading = true;
                try {
                    const res = await axios.get('/api/stats/top-requests?sort=' + this.viewMode);
                    this.requests = res.data;
                } catch (e) {
                    console.error(e);
                    if(window.toastr) toastr.error('Failed to load analytics');
                } finally {
                    this.loading = false;
                }
            },
            get sortedRequests() {
                return this.requests.sort((a, b) => {
                    let valA = a[this.sortCol];
                    let valB = b[this.sortCol];
                    
                    // Specific handling for Grade/Score if needed, but they are strings/numbers
                    if (typeof valA === 'string') valA = valA.toLowerCase();
                    if (typeof valB === 'string') valB = valB.toLowerCase();
                    
                    if (valA < valB) return this.sortAsc ? -1 : 1;
                    if (valA > valB) return this.sortAsc ? 1 : -1;
                    return 0;
                });
            },
            gradeColor(grade) {
                if(grade === 'A') return 'text-green-500 border-green-500';
                if(grade === 'B') return 'text-blue-500 border-blue-500';
                if(grade === 'C') return 'text-yellow-500 border-yellow-500';
                if(grade === 'D') return 'text-orange-500 border-orange-500';
                return 'text-red-500 border-red-500';
            },
            severityColor(count, type) {
                if (count === 0) return 'text-gray-600 border-gray-700 opacity-50';
                if (type === 'Critical') return 'text-red-500 border-red-500 font-bold';
                if (type === 'High') return 'text-orange-500 border-orange-500';
                if (type === 'Medium') return 'text-yellow-500 border-yellow-500';
                return 'text-blue-500 border-blue-500';
            }
        }" @open-analytics.window="open = true; load()" x-show="open" style="display: none;" class="fixed inset-0 z-[100] overflow-hidden" x-cloak>
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div x-show="open" 
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     class="fixed inset-0 transition-opacity pointer-events-none" aria-hidden="true" @click="open = false">
                    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm pointer-events-auto"></div>
                </div>

                <div x-show="open"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="relative inline-block align-middle bg-[#1e1e1e] rounded-xl text-left shadow-2xl transform transition-all w-full sm:w-[95%] lg:max-w-7xl border border-[#333] flex flex-col max-h-[90vh] z-10">
                    
                    <div class="px-6 py-4 border-b border-[#333] flex justify-between items-center bg-[#252526] shrink-0 rounded-t-xl">
                        <div class="flex items-center gap-4">
                            <h3 class="text-lg leading-6 font-medium text-white">Top 15 Security Metrics</h3>
                            <div class="flex bg-[#1e1e1e] p-1 rounded-lg border border-[#333]">
                                <button @click="viewMode = 'asc'; load()" 
                                        :class="viewMode === 'asc' ? 'bg-indigo-600 text-white' : 'text-gray-400 hover:text-white'"
                                        class="px-3 py-1 text-xs rounded-md transition-all font-medium">
                                    Most Vulnerable
                                </button>
                                <button @click="viewMode = 'desc'; load()" 
                                        :class="viewMode === 'desc' ? 'bg-indigo-600 text-white' : 'text-gray-400 hover:text-white'"
                                        class="px-3 py-1 text-xs rounded-md transition-all font-medium ml-1">
                                    Most Secure
                                </button>
                            </div>
                        </div>
                        <button @click="open = false" class="text-gray-400 hover:text-white focus:outline-none p-1 hover:bg-white/10 rounded-full transition-colors">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="px-6 py-4 bg-[#1e1e1e] overflow-y-auto overflow-x-hidden flex-1">
                        <div x-show="loading" class="flex justify-center items-center h-40">
                            <svg class="animate-spin h-8 w-8 text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </div>
                        <div x-show="!loading" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#333]">
                                <thead>
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='method'; sortAsc=!sortAsc">Method</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='url'; sortAsc=!sortAsc">URL</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='score'; sortAsc=!sortAsc">Score</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='avg_score'; sortAsc=!sortAsc">Avg Score</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='total_tests'; sortAsc=!sortAsc">Total Tests</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='user_name'; sortAsc=!sortAsc">User</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='collection_name'; sortAsc=!sortAsc">Collection</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider cursor-pointer hover:text-white" @click="sortCol='workspace_name'; sortAsc=!sortAsc">Workspace</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Breakdown</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#333]">
                                    <template x-for="req in sortedRequests" :key="req.url + req.method">
                                        <tr class="hover:bg-[#2a2a2a] transition-colors">
                                            <td class="px-3 py-2 whitespace-nowrap text-xs">
                                                <span class="font-bold" :class="{
                                                    'text-green-500': req.method === 'GET',
                                                    'text-yellow-500': req.method === 'POST',
                                                    'text-blue-500': req.method === 'PUT',
                                                    'text-red-500': req.method === 'DELETE',
                                                    'text-purple-500': req.method === 'PATCH'
                                                }" x-text="req.method"></span>
                                            </td>
                                            <td class="px-3 py-2 text-xs text-gray-300 break-all max-w-[200px]" x-text="req.url" :title="req.url"></td>
                                            
                                            <!-- Score and Grade -->
                                            <td class="px-3 py-2 text-center">
                                                <div class="flex items-center justify-center gap-2">
                                                    <span class="w-8 h-8 flex items-center justify-center rounded-full border text-xs font-bold bg-[#1e1e1e]" 
                                                          :class="gradeColor(req.grade)" x-text="req.grade"></span>
                                                    <span class="text-xs font-mono text-gray-400" x-text="req.score"></span>
                                                </div>
                                            </td>
                                            
                                            <td class="px-3 py-2 text-xs font-bold text-gray-500 text-center" x-text="req.avg_score"></td>
                                            <td class="px-3 py-2 text-xs font-bold text-purple-400 text-center" x-text="req.total_tests"></td>
                                            <td class="px-3 py-2 text-xs text-gray-400" x-text="req.user_name"></td>
                                            <td class="px-3 py-2 text-xs text-gray-400 break-words max-w-[150px]" x-text="req.collection_name" :title="req.collection_name"></td>
                                            <td class="px-3 py-2 text-xs text-gray-500" x-text="req.workspace_name"></td>
                                            
                                            <!-- Breakdown -->
                                            <td class="px-3 py-2 text-xs">
                                                <div class="flex gap-2 flex-wrap max-w-[200px]">
                                                    <template x-for="(count, type) in req.breakdown" :key="type">
                                                        <span class="px-1.5 py-0.5 rounded bg-[#333] border text-[10px] min-w-[30px] text-center" 
                                                              :class="severityColor(count, type)">
                                                            <span x-text="type.substring(0,1)"></span>: <span class="font-bold" x-text="count"></span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="requests.length === 0">
                                        <tr><td colspan="7" class="px-6 py-4 text-center text-gray-500 text-sm">No security scan history found.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="px-6 py-3 bg-[#252526] text-right shrink-0 border-t border-[#333] rounded-b-xl">
                        <button type="button" @click="open = false" class="inline-flex justify-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
</body>
</html>
