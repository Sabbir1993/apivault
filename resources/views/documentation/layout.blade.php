<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'API Documentation' }} - {{ config('app.name') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('/assets/images/logo.png') }}">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- Scripts -->
    <script src="https://cdn.tailwindcss.com?plugins=typography"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css">
    <script>
        // Check for saved theme preference or use system preference
        const savedTheme = localStorage.getItem('theme') || 
                          (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        
        document.documentElement.setAttribute('data-theme', savedTheme);
        
        // Tailwind dark mode relies on 'dark' class
        if (savedTheme === 'dark' || savedTheme === 'official') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            let newTheme;
            
            if (currentTheme === 'light') {
                newTheme = 'dark';
            } else if (currentTheme === 'dark') {
                newTheme = 'official';
            } else {
                newTheme = 'light';
            }
            
            localStorage.setItem('theme', newTheme);
            document.documentElement.setAttribute('data-theme', newTheme);
            
            if (newTheme === 'dark' || newTheme === 'official') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
    </script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        app: 'rgb(var(--color-app) / <alpha-value>)',
                        card: 'rgb(var(--color-card) / <alpha-value>)',
                        sidebar: 'rgb(var(--color-sidebar) / <alpha-value>)',
                        border: {
                            theme: 'rgb(var(--color-border) / <alpha-value>)'
                        },
                        text: {
                            main: 'rgb(var(--color-text-main) / <alpha-value>)',
                            dim: 'rgb(var(--color-text-dim) / <alpha-value>)'
                        },
                        accent: {
                            DEFAULT: '#6366f1',
                            hover: '#4f46e5'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --color-app: 255 255 255;
            --color-card: 243 244 246;
            --color-sidebar: 249 250 251;
            --color-border: 229 231 235;
            --color-text-main: 17 24 39;
            --color-text-dim: 107 114 128;
        }
        .dark {
            --color-app: 30 30 30;
            --color-card: 37 37 38;
            --color-sidebar: 37 37 38;
            --color-border: 51 51 51;
            --color-text-main: 225 225 225;
            --color-text-dim: 156 163 175;
        }
        
        /* Official Theme Overrides */
        [data-theme='official'] {
            --color-app: 12 13 33;
            --color-card: 30 31 60;
            --color-sidebar: 19 20 50;
            --color-border: 255 255 255; 
            --color-text-main: 255 255 255;
            --color-text-dim: 148 163 184;
            --bg-gradient: radial-gradient(at 0% 0%, rgba(79, 70, 229, 0.2) 0px, transparent 50%), 
                           radial-gradient(at 100% 0%, rgba(139, 92, 246, 0.2) 0px, transparent 50%),
                           radial-gradient(at 50% 50%, rgba(99, 102, 241, 0.1) 0px, transparent 50%);
        }

        body[data-theme='official'] {
            background-image: var(--bg-gradient);
            background-attachment: fixed;
        }
        
        /* Enforce specific opacities for Official theme that tailwind config might miss */
        [data-theme='official'] .border-border-theme {
            border-color: rgba(255, 255, 255, 0.08); /* Matches app.blade.php */
        }
        [data-theme='official'] .bg-card {
            background-color: rgba(30, 31, 60, 0.8); /* Matches app.blade.php */
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08); /* Ensure card border matches exactly */
        }
        [data-theme='official'] .bg-sidebar {
            background-color: #131432; /* Matches app.blade.php */
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
        }

        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgb(var(--color-app)); }
        ::-webkit-scrollbar-thumb { background: rgb(var(--color-text-dim)); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgb(var(--color-text-dim)); }
        
        [data-theme='official'] ::-webkit-scrollbar-track { background: rgba(0,0,0,0.3); }
        [data-theme='official'] ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); }
        
        /* Method Colors */
        .method-GET { color: #10b981; }
        .method-POST { color: #f59e0b; }
        .method-PUT { color: #3b82f6; }
        .method-DELETE { color: #ef4444; }
        .method-PATCH { color: #8b5cf6; }
        
        .bg-method-GET { background-color: rgba(16, 185, 129, 0.1); color: #10b981; border-color: rgba(16, 185, 129, 0.2); }
        .bg-method-POST { background-color: rgba(245, 158, 11, 0.1); color: #f59e0b; border-color: rgba(245, 158, 11, 0.2); }
        .bg-method-PUT { background-color: rgba(59, 130, 246, 0.1); color: #3b82f6; border-color: rgba(59, 130, 246, 0.2); }
        .bg-method-DELETE { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; border-color: rgba(239, 68, 68, 0.2); }
        .bg-method-PATCH { background-color: rgba(139, 92, 246, 0.1); color: #8b5cf6; border-color: rgba(139, 92, 246, 0.2); }
    </style>
</head>
<body class="bg-app text-text-main font-sans antialiased h-screen overflow-hidden flex">
    @yield('content')
</body>
</html>
