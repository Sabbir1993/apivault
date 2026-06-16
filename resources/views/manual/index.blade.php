<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApiVault User Manual</title>
    <link rel="icon" href="{{ asset('assets/images/logo.png') }}" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        // Immediate theme initialization to prevent flash
        (function() {
            const savedTheme = localStorage.getItem('app-theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <style>
        :root, [data-theme='dark'] {
            --bg-primary: #0a0a0a;
            --bg-secondary: #111111;
            --bg-tertiary: #1a1a1a;
            --bg-sidebar: #0d0d0d;
            --text-primary: #f5f5f5;
            --text-secondary: #888888;
            --text-dim: #555555;
            --accent: #6366f1;
            --accent-hover: #818cf8;
            --border: #222222;
            --success: #22c55e;
            --warning: #eab308;
            --error: #ef4444;
            --sidebar-width: 280px;
        }

        [data-theme='light'] {
            --bg-primary: #ffffff;
            --bg-secondary: #f9f9f9;
            --bg-tertiary: #f0f0f0;
            --bg-sidebar: #ffffff;
            --text-primary: #1a1a1a;
            --text-secondary: #4a4a4a;
            --text-dim: #717171;
            --accent: #0060df;
            --accent-hover: #0050bc;
            --border: #e5e5e5;
        }

        [data-theme='official'] {
            --bg-primary: #0c0d21;
            --bg-secondary: rgba(30, 31, 60, 0.8);
            --bg-tertiary: #131432;
            --bg-sidebar: #131432;
            --text-primary: #ffffff;
            --text-secondary: #94a3b8;
            --text-dim: #64748b;
            --accent: #ec3336;
            --accent-hover: #d32f2f;
            --border: rgba(255, 255, 255, 0.08);
        }

        /* Logo Inversion Logic */
        [data-theme='dark'] .logo, [data-theme='official'] .logo {
            filter: brightness(0) invert(1);
        }
        [data-theme='light'] .logo {
            filter: none;
        }

        /* Theme Segmented Control */
        .theme-switcher-container {
            padding: 0 20px 20px;
            border-bottom: 1px solid var(--border);
        }

        .theme-segmented-control {
            display: flex;
            background: var(--bg-tertiary);
            border-radius: 12px;
            padding: 4px;
            border: 1px solid var(--border);
            gap: 4px;
        }

        .theme-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .theme-btn:hover {
            color: var(--text-primary);
            background: rgba(255, 255, 255, 0.05);
        }

        [data-theme='light'] .theme-btn:hover {
            background: rgba(0, 0, 0, 0.05);
        }

        .theme-btn.active {
            background: var(--bg-secondary);
            color: var(--accent);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        [data-theme='light'] .theme-btn.active {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .theme-btn svg {
            width: 18px;
            height: 18px;
        }

        .theme-btn .tooltip {
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%) translateY(-8px);
            background: var(--bg-tertiary);
            color: var(--text-primary);
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.2s;
            border: 1px solid var(--border);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .theme-btn:hover .tooltip {
            opacity: 1;
            transform: translateX(-50%) translateY(-12px);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 20px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.7;
            font-size: 15px;
        }

        /* Layout */
        .docs-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
            display: flex;
            flex-direction: column;
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 4px;
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-header .logo {
            width: 36px;
            height: auto;
        }

        .sidebar-header .brand {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .sidebar-header .version {
            font-size: 0.7rem;
            color: var(--accent);
            background: rgba(99, 102, 241, 0.15);
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: auto;
        }

        .sidebar-nav {
            flex: 1;
            padding: 16px 0;
        }

        .nav-section {
            margin-bottom: 8px;
        }

        .nav-section-title {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-dim);
            padding: 8px 20px;
            margin-top: 16px;
        }

        .nav-link {
            display: block;
            padding: 10px 20px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.15s;
            border-left: 2px solid transparent;
            position: relative;
        }

        .nav-link:hover {
            color: var(--text-primary);
            background: rgba(255, 255, 255, 0.02);
        }

        .nav-link.active {
            color: var(--accent);
            background: rgba(99, 102, 241, 0.08);
            border-left-color: var(--accent);
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--accent);
        }

        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            font-size: 0.75rem;
            color: var(--text-dim);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            min-width: 0;
        }

        .content-wrapper {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 50px;
        }

        /* Header */
        .doc-header {
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 1px solid var(--border);
        }

        .doc-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 12px;
            background: linear-gradient(135deg, var(--text-primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .doc-header .meta {
            color: var(--text-dim);
            font-size: 0.85rem;
        }

        .doc-header .meta span {
            margin-right: 20px;
        }

        /* Sections */
        .section {
            margin-bottom: 60px;
            scroll-margin-top: 30px;
        }

        .section h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }

        .section h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 32px 0 16px;
        }

        .section h4 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--accent);
            margin: 24px 0 12px;
        }

        .section p {
            color: var(--text-secondary);
            margin-bottom: 16px;
        }

        /* Lists */
        .section ul, .section ol {
            margin: 16px 0 16px 24px;
            color: var(--text-secondary);
        }

        .section li {
            margin-bottom: 10px;
        }

        .section li strong {
            color: var(--text-primary);
        }

        /* Tables */
        .table-wrapper {
            overflow-x: auto;
            margin: 20px 0;
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-secondary);
        }

        th {
            background: var(--bg-tertiary);
            color: var(--text-secondary);
            font-weight: 600;
            text-align: left;
            padding: 12px 16px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 12px 16px;
            border-top: 1px solid var(--border);
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        td:first-child {
            color: var(--text-primary);
            font-weight: 500;
        }

        /* Code blocks */
        code {
            background: var(--bg-tertiary);
            padding: 3px 8px;
            border-radius: 4px;
            font-family: 'SF Mono', 'Fira Code', 'Consolas', monospace;
            font-size: 0.85em;
            color: var(--accent-hover);
        }

        pre {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 16px 20px;
            overflow-x: auto;
            margin: 20px 0;
        }

        pre code {
            background: transparent;
            padding: 0;
            color: #a5d6ff;
            font-size: 0.85rem;
        }

        /* Notes/Alerts */
        .note {
            background: rgba(99, 102, 241, 0.08);
            border-left: 3px solid var(--accent);
            padding: 16px 20px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
            font-size: 0.9rem;
        }

        .note strong {
            color: var(--accent);
        }

        /* Images */
        .image-container {
            margin: 24px 0;
        }

        .image-container img {
            max-width: 100%;
            border-radius: 10px;
            border: 1px solid var(--border);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.4);
        }

        .image-container .caption {
            margin-top: 10px;
            font-size: 0.8rem;
            color: var(--text-dim);
            font-style: italic;
            text-align: center;
        }

        /* Feature list */
        .features {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin: 24px 0;
        }

        .feature-item {
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 16px;
            transition: all 0.2s;
        }

        .feature-item:hover {
            border-color: var(--accent);
        }

        .feature-item strong {
            color: var(--accent);
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
        }

        .feature-item {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        /* Footer */
        .doc-footer {
            text-align: center;
            padding: 40px 0;
            border-top: 1px solid var(--border);
            margin-top: 60px;
            color: var(--text-dim);
            font-size: 0.85rem;
        }

        /* Mobile menu toggle */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 16px;
            left: 16px;
            z-index: 200;
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            color: var(--text-primary);
            padding: 10px 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        /* Print button */
        .print-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: var(--accent);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.85rem;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(99, 102, 241, 0.3);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 50;
        }

        .print-btn:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
        }

        /* Back to top button */
        .back-to-top {
            position: fixed;
            bottom: 24px;
            right: 140px;
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border);
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
        }

        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            background: var(--accent);
            border-color: var(--accent);
        }

        @media print {
            .sidebar, .print-btn, .menu-toggle, .back-to-top {
                display: none !important;
            }
            .main-content {
                margin-left: 0;
            }
            body {
                background: white;
                color: black;
            }
        }

        @media (max-width: 1024px) {
            .features {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }

            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .content-wrapper {
                padding: 80px 20px 40px;
            }

            .doc-header h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>

    <div class="docs-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Logo" class="logo">
                <span class="brand">ApiVault</span>
                <span class="version">v1.0</span>
            </div>

            <div class="theme-switcher-container">
                <div class="theme-segmented-control">
                    <button onclick="setTheme('dark')" class="theme-btn" id="theme-dark">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <span class="tooltip">Dark Mode</span>
                    </button>
                    <button onclick="setTheme('light')" class="theme-btn" id="theme-light">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 5a7 7 0 100 14 7 7 0 000-14z"></path></svg>
                        <span class="tooltip">Light Mode</span>
                    </button>
                    <button onclick="setTheme('official')" class="theme-btn" id="theme-official">
                        <svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L1 21h22L12 2z"></path></svg>
                        <span class="tooltip">Official Theme</span>
                    </button>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Getting Started</div>
                    <a href="#introduction" class="nav-link active">Introduction</a>
                    <a href="#getting-started" class="nav-link">Getting Started</a>
                    <a href="#dashboard" class="nav-link">Dashboard</a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Core Features</div>
                    <a href="#workspaces" class="nav-link">Workspaces</a>
                    <a href="#collections" class="nav-link">Collections</a>
                    <a href="#requests" class="nav-link">API Requests</a>
                    <a href="#graphql" class="nav-link">GraphQL</a>
                    <a href="#websocket" class="nav-link">WebSocket & SSE</a>
                    <a href="#environments" class="nav-link">Environments</a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Advanced</div>
                    <a href="#runner" class="nav-link">Collection Runner</a>
                    <a href="#flows" class="nav-link">Flow Editor</a>
                    <a href="#mock-servers" class="nav-link">Mock Servers</a>
                    <a href="#monitoring" class="nav-link">API Monitoring</a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Other</div>
                    <a href="#history" class="nav-link">History</a>
                    <a href="#shortcuts" class="nav-link">Keyboard Shortcuts</a>
                    <a href="#theme" class="nav-link">Theme</a>
                    <a href="#security" class="nav-link">Security</a>
                    <a href="#troubleshooting" class="nav-link">Troubleshooting</a>
                    <a href="#faqs" class="nav-link">FAQs</a>
                    <a href="#downloads" class="nav-link">Downloads</a>
                </div>
            </nav>

            <div class="sidebar-footer">
                © 2026 SSL Wireless
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-wrapper">
                <!-- Header -->
                <header class="doc-header">
                    <h1>ApiVault User Manual</h1>
                    <div class="meta">
                        <span>Last updated: January 29, 2026</span>
                        <span>By SSL Wireless</span>
                    </div>
                </header>

                <!-- Introduction -->
                <section class="section" id="introduction">
                    <h2>Introduction</h2>
                    <p><strong>ApiVault</strong> is a powerful API testing and development platform designed for teams to collaborate on API requests, manage environments, run automated tests, create mock servers, and orchestrate complex API flows. Built with real-time collaboration features, ApiVault streamlines your API development workflow.</p>
                    
                    <h3>Key Features</h3>
                    <div class="features">
                        <div class="feature-item">
                            <strong>Collections & Requests</strong>
                            Organize your API requests into collections and folders
                        </div>
                        <div class="feature-item">
                            <strong>Environment Management</strong>
                            Manage multiple environments with variables
                        </div>
                        <div class="feature-item">
                            <strong>Collection Runner</strong>
                            Run automated tests with load testing capabilities
                        </div>
                        <div class="feature-item">
                            <strong>Flow Editor</strong>
                            Create visual API orchestration workflows
                        </div>
                        <div class="feature-item">
                            <strong>Mock Servers</strong>
                            Create mock API endpoints for development and testing
                        </div>
                        <div class="feature-item">
                            <strong>Real-time Collaboration</strong>
                            Changes are synchronized across team members instantly
                        </div>
                        <div class="feature-item">
                            <strong>History Tracking</strong>
                            View and restore previous API requests
                        </div>
                        <div class="feature-item">
                            <strong>Import/Export</strong>
                            Compatible with Postman collection formats
                        </div>
                    </div>
                </section>

                <!-- Getting Started -->
                <section class="section" id="getting-started">
                    <h2>Getting Started</h2>
                    
                    <h3>System Requirements</h3>
                    <ul>
                        <li>Modern web browser (Chrome, Firefox, Edge, Safari)</li>
                        <li>Stable internet connection</li>
                        <li>Valid SSL Wireless email account</li>
                    </ul>

                    <h3>Logging In</h3>
                    <ol>
                        <li>Open your web browser and navigate to the ApiVault application URL</li>
                        <li>Enter your email address (without <code>@sslwireless.com</code> - it's automatically appended)</li>
                        <li>Enter your password</li>
                        <li>Optionally check "Remember me" to stay logged in</li>
                        <li>Click <strong>Sign In</strong></li>
                    </ol>

                    <div class="image-container">
                        <img src="{{ asset('assets/userManual/login.png') }}" alt="Login Screen">
                        <div class="caption">Login Screen</div>
                    </div>

                    <h3>User Registration</h3>
                    <ol>
                        <li>Click <strong>"Don't have an account? Register"</strong> on the login page</li>
                        <li>Fill in your details: Name, Email address, Password</li>
                        <li>Click <strong>Register</strong></li>
                        <li>Wait for an administrator to approve your account</li>
                        <li>You will receive a notification once approved</li>
                    </ol>

                    <div class="note">
                        <strong>Note:</strong> New accounts require administrator approval before access is granted.
                    </div>

                    <div class="image-container">
                        <img src="{{ asset('assets/userManual/registration.png') }}" alt="Registration Screen">
                        <div class="caption">Registration Screen</div>
                    </div>
                </section>

                <!-- Dashboard -->
                <section class="section" id="dashboard">
                    <h2>Dashboard Overview</h2>
                    <p>Upon logging in, you'll be greeted with the Dashboard, which provides an overview of your workspaces and recent activity.</p>

                    <h3>Dashboard Components</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Component</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Analytics Stats</td>
                                    <td>Displays total requests, workspaces, and environments</td>
                                </tr>
                                <tr>
                                    <td>Workspaces Grid</td>
                                    <td>Lists all your workspaces organized by team</td>
                                </tr>
                                <tr>
                                    <td>Recent Activity</td>
                                    <td>Shows your latest API request history</td>
                                </tr>
                                <tr>
                                    <td>Create Workspace Button</td>
                                    <td>Quick access to create new workspaces</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="image-container">
                        <img src="{{ asset('assets/userManual/dashboard.png') }}" alt="Dashboard">
                        <div class="caption">Dashboard Overview</div>
                    </div>
                </section>

                <!-- Workspaces -->
                <section class="section" id="workspaces">
                    <h2>Workspaces</h2>
                    <p>Workspaces are containers that organize your API projects. Each workspace can contain multiple collections, environments, mock servers, and flows.</p>

                    <h3>Creating a Workspace</h3>
                    <ol>
                        <li>From the Dashboard, locate your team section</li>
                        <li>Click the <strong>"+ Create New Workspace"</strong> card</li>
                        <li>Enter a workspace name</li>
                        <li>Add an optional description</li>
                        <li>Click <strong>Create Workspace</strong></li>
                    </ol>

                    <h3>Managing Workspaces</h3>
                    <p>Once inside a workspace, you'll see:</p>
                    <ul>
                        <li><strong>Activity Bar</strong> (left sidebar): Navigate between Collections, Environments, Mock Servers, Flows, and History</li>
                        <li><strong>Sidebar</strong>: Lists items based on the selected activity</li>
                        <li><strong>Main View</strong>: Displays the request editor, flow canvas, or mock server details</li>
                    </ul>
                </section>

                <!-- Collections -->
                <section class="section" id="collections">
                    <h2>Collections</h2>
                    <p>Collections are groups of API requests organized for a specific project or API.</p>

                    <h3>Creating Collections</h3>
                    <ol>
                        <li>Navigate to your workspace</li>
                        <li>Ensure <strong>Collections</strong> is selected in the Activity Bar</li>
                        <li>Click the <strong>+</strong> icon in the sidebar header</li>
                        <li>Enter a collection name</li>
                        <li>Click <strong>Create</strong></li>
                    </ol>

                    <div class="image-container">
                        <img src="{{ asset('assets/userManual/collection_tab.png') }}" alt="Collections Tab">
                        <div class="caption">Collections Tab</div>
                    </div>

                    <h3>Importing Collections</h3>
                    <p>ApiVault supports importing Postman Collection v2.1 format:</p>
                    <ol>
                        <li>Click the <strong>Import</strong> icon (upload arrow) in the Collections sidebar</li>
                        <li>Select a JSON file or drag and drop</li>
                        <li>The collection and all its requests will be imported</li>
                    </ol>

                    <h3>Exporting Collections</h3>
                    <ol>
                        <li>Right-click on a collection in the sidebar</li>
                        <li>Select <strong>Export</strong></li>
                        <li>The collection will be downloaded as a JSON file</li>
                    </ol>

                    <h3>Managing Folders</h3>
                    <ol>
                        <li>Right-click on a collection</li>
                        <li>Select <strong>Add Folder</strong></li>
                        <li>Enter the folder name</li>
                        <li>Drag and drop requests into folders</li>
                    </ol>
                </section>

        <!-- API Requests -->
        <section class="section" id="requests">
            <h2>API Requests</h2>

            <h3>Creating Requests</h3>
            <ol>
                <li>Right-click on a collection or folder</li>
                <li>Select <strong>Add Request</strong></li>
                <li>Enter the request name</li>
                <li>Click <strong>Create</strong></li>
            </ol>

            <h3>Request Editor</h3>
            <p>The Request Editor is the main interface for building and sending API requests.</p>

            <h4>Request Bar Components</h4>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Component</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Method Selector</td>
                            <td>Choose HTTP method (GET, POST, PUT, PATCH, DELETE)</td>
                        </tr>
                        <tr>
                            <td>URL Field</td>
                            <td>Enter the request URL</td>
                        </tr>
                        <tr>
                            <td>Send Button</td>
                            <td>Execute the request</td>
                        </tr>
                        <tr>
                            <td>Save Button</td>
                            <td>Save changes to the request</td>
                        </tr>
                        <tr>
                            <td>Code Snippet</td>
                            <td>
                                Generated code in various languages
                                <div class="mt-2">
                                    <img src="{{ asset('assets/userManual/code_snippet_modal.png') }}" alt="Code Generation" class="rounded border border-border-theme shadow-sm" style="max-width: 200px;">
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3>Query Parameters</h3>
            <p>Add query parameters to your requests:</p>
            <ol>
                <li>Click the <strong>Params</strong> tab</li>
                <li>Add key-value pairs in the table</li>
                <li>Use checkboxes to enable/disable parameters</li>
                <li>Parameters are automatically appended to the URL</li>
            </ol>
            <p><strong>Features:</strong> Enable/disable individual parameters, Bulk edit mode, Variables support with <code>@{{variable_name}}</code> syntax</p>

            <h3>Headers</h3>
            <p>Configure request headers:</p>
            <ol>
                <li>Click the <strong>Headers</strong> tab</li>
                <li>Add header key-value pairs</li>
                <li>Use the checkbox to enable/disable headers</li>
                <li>Variables are supported in both keys and values</li>
            </ol>
            <p><strong>Auto-complete Feature:</strong> Type <code>&#123;&#123;</code> to get suggestions for available environment variables.</p>

            <h3>Request Body</h3>
            <p>Configure the request body for POST, PUT, and PATCH requests:</p>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Body Type</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>None</td>
                            <td>No request body</td>
                        </tr>
                        <tr>
                            <td>JSON</td>
                            <td>Raw JSON data with syntax highlighting</td>
                        </tr>
                        <tr>
                            <td>Form Data</td>
                            <td>Key-value form data with file upload support</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3>Pre-request & Post-response Scripts</h3>
            <p>Write JavaScript to execute before or after requests:</p>
            <ol>
                <li>Click the <strong>Scripts</strong> tab</li>
                <li>Select <strong>Pre-request</strong> or <strong>Post-response</strong></li>
                <li>Write your JavaScript code</li>
            </ol>

            <h4>Available Objects</h4>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Object</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>pm.environment.get(key)</code></td>
                            <td>Get an environment variable</td>
                        </tr>
                        <tr>
                            <td><code>pm.environment.set(key, value)</code></td>
                            <td>Set an environment variable</td>
                        </tr>
                        <tr>
                            <td><code>pm.response</code></td>
                            <td>Access response data (post-response only)</td>
                        </tr>
                        <tr>
                            <td><code>pm.response.json()</code></td>
                            <td>Parse response as JSON</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h4>Example Pre-request Script</h4>
            <pre><code>// Set a timestamp before the request
pm.environment.set('timestamp', Date.now());</code></pre>

            <h4>Example Post-response Script</h4>
            <pre><code>// Extract and save a token from response
let data = pm.response.json();
pm.environment.set('token', data.access_token);</code></pre>

            <h3>Viewing Responses</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Tab</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Body</td>
                            <td>Response content (Pretty, Raw, or Preview modes)</td>
                        </tr>
                        <tr>
                            <td>Headers</td>
                            <td>Response headers</td>
                        </tr>
                        <tr>
                            <td>Cookies</td>
                            <td>Response cookies</td>
                        </tr>
                        <tr>
                            <td>Test Results</td>
                            <td>Script test results</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- GraphQL Support -->
        <section class="section" id="graphql">
            <h2>GraphQL Support</h2>
            <p>ApiVault provides dedicated support for GraphQL APIs with a specialized request editor.</p>
            
            <h3>Features</h3>
            <ul>
                <li><strong>Schema Introspection:</strong> Automatically fetches and explores the GraphQL schema.</li>
                <li><strong>Auto-complete & Syntax Highlighting:</strong> Intelligent editor for writing queries, mutations, and subscriptions.</li>
                <li><strong>Variables Panel:</strong> Easily pass JSON variables to your queries.</li>
            </ul>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/graphQl.png') }}" alt="GraphQL Support">
                <div class="caption">GraphQL Request Editor</div>
            </div>
        </section>

        <!-- WebSocket & SSE Testing -->
        <section class="section" id="websocket">
            <h2>WebSocket & SSE Testing</h2>
            <p>Test real-time streams and protocols directly from ApiVault.</p>
            
            <h3>Features</h3>
            <ul>
                <li><strong>WebSocket:</strong> Connect, disconnect, and send bidirectional messages.</li>
                <li><strong>Server-Sent Events (SSE):</strong> Subscribe to event streams and view pushed data in real-time.</li>
                <li><strong>Message Log:</strong> Color-coded timestamps for sent, received, and system events.</li>
            </ul>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/web_socket.png') }}" alt="WebSocket & SSE Testing">
                <div class="caption">WebSocket Connection Interface</div>
            </div>
        </section>

        <!-- Environments -->
        <section class="section" id="environments">
            <h2>Environments & Variables</h2>
            <p>Environments allow you to store and reuse variables across requests.</p>

            <h3>Creating Environments</h3>
            <ol>
                <li>Click the <strong>Environments</strong> icon in the Activity Bar</li>
                <li>Click the <strong>+</strong> icon in the sidebar header</li>
                <li>Enter the environment name</li>
                <li>Click <strong>Create</strong></li>
            </ol>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/env_screenshot.png') }}" alt="Environment Tab">
                <div class="caption">Environment Tab</div>
            </div>

            <h3>Managing Variables</h3>
            <ol>
                <li>Select an environment from the sidebar</li>
                <li>Add variables in the main panel:
                    <ul>
                        <li><strong>Key:</strong> Variable name</li>
                        <li><strong>Initial Value:</strong> Default value (shared with team)</li>
                        <li><strong>Current Value:</strong> Your local override</li>
                        <li><strong>Secret:</strong> Toggle for sensitive data (encrypted)</li>
                    </ul>
                </li>
            </ol>

            <h3>mTLS & Certificates</h3>
            <p>If you are connecting to an API that requires Mutual TLS (mTLS) or custom CA certificates, you can configure them per environment:</p>
            <ul>
                <li><strong>Enable SSL Verification:</strong> Toggle whether strict SSL checking is enforced for requests using this environment.</li>
                <li><strong>Client Certificate:</strong> Upload a `.pem`, `.crt`, or `.pfx` file containing your client certificate.</li>
                <li><strong>Private Key:</strong> Upload the private key (e.g., `.key`, `.pem`) if it is separate from the certificate file.</li>
                <li><strong>CA Bundle:</strong> Upload custom Certificate Authority certificates to verify the server against internal CAs.</li>
                <li><strong>Passphrase:</strong> Provide the decryption passphrase if your certificate or key is password-protected.</li>
            </ul>

            <h3>Using Variables</h3>
            <p>Use variables in any text field with double curly braces:</p>
            <pre><code>@{{base_url}}/api/users/@{{user_id}}</code></pre>

            <p><strong>Where Variables Work:</strong></p>
            <ul>
                <li>Request URL</li>
                <li>Query parameters</li>
                <li>Headers (keys and values)</li>
                <li>Request body</li>
            </ul>
        </section>

        <!-- Collection Runner -->
        <section class="section" id="runner">
            <h2>Collection Runner</h2>
            <p>The Collection Runner executes all requests in a collection with load testing capabilities.</p>

            <h3>Running Collections</h3>
            <ol>
                <li>Right-click on a collection in the sidebar</li>
                <li>Select <strong>Run</strong> (or hover and click the play icon)</li>
                <li>Configure run settings</li>
                <li>Select an environment (optional)</li>
                <li>Click <strong>START RUN</strong></li>
            </ol>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Setting</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Iterations</td>
                            <td>Number of times to run the collection</td>
                        </tr>
                        <tr>
                            <td>VUs (Virtual Users)</td>
                            <td>Concurrent request threads</td>
                        </tr>
                        <tr>
                            <td>Delay</td>
                            <td>Milliseconds between requests</td>
                        </tr>
                        <tr>
                            <td>Success If</td>
                            <td>JavaScript assertion expression</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/reqeust_runner.png') }}" alt="Collection Runner">
                <div class="caption">Collection Runner Interface</div>
            </div>

            <h3>Load Testing</h3>
            <p>For performance testing:</p>
            <ol>
                <li>Set <strong>Iterations</strong> to a high number (e.g., 100+)</li>
                <li>Set <strong>VUs</strong> for concurrent execution (max 50)</li>
                <li>Set custom assertions in "Success If" field</li>
            </ol>

            <h4>Assertion Examples</h4>
            <pre><code>res.status === 200
body.code === 200
data.success === true</code></pre>

            <h3>Viewing Results</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Metric</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Total Requests</td>
                            <td>Completed vs. expected requests</td>
                        </tr>
                        <tr>
                            <td>TPS</td>
                            <td>Transactions per second</td>
                        </tr>
                        <tr>
                            <td>Avg Latency</td>
                            <td>Average response time</td>
                        </tr>
                        <tr>
                            <td>p95 Latency</td>
                            <td>95th percentile response time</td>
                        </tr>
                        <tr>
                            <td>Error Rate</td>
                            <td>Percentage of failed requests</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Flow Editor -->
        <section class="section" id="flows">
            <h2>Flow Editor</h2>
            <p>The Flow Editor enables visual API orchestration, allowing you to chain multiple requests with data passing and conditional logic.</p>

            <h3>Creating Flows</h3>
            <ol>
                <li>Click the <strong>Flows</strong> icon in the Activity Bar</li>
                <li>Click the <strong>+</strong> icon to create a new flow</li>
                <li>Enter the flow name</li>
                <li>Click <strong>Create</strong></li>
            </ol>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/api_flow_tab.png') }}" alt="Flow Editor">
                <div class="caption">Flow Editor Canvas</div>
            </div>

            <h3>Adding Nodes</h3>
            <ol>
                <li>Open a flow by clicking it in the sidebar</li>
                <li>Click <strong>+ Add Node</strong> in the toolbar</li>
                <li>A new API node appears on the canvas</li>
            </ol>

            <h3>Connecting Nodes</h3>
            <ol>
                <li>Click and drag from an output port (right side) to an input port (left side)</li>
                <li>Connections define the execution order</li>
                <li>Data flows along connections</li>
            </ol>

            <p><strong>Port Colors:</strong></p>
            <ul>
                <li><span style="color: #22c55e;">●</span> <strong>Green:</strong> Success path</li>
                <li><span style="color: #ef4444;">●</span> <strong>Red:</strong> Failure path</li>
                <li><span style="color: #eab308;">●</span> <strong>Yellow:</strong> Alternative/Else path</li>
            </ul>

            <h3>Configuring Nodes</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Setting</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Node Name</td>
                            <td>Display name for the node</td>
                        </tr>
                        <tr>
                            <td>Starting Node</td>
                            <td>Mark as the first node to execute</td>
                        </tr>
                        <tr>
                            <td>Wait for All</td>
                            <td>Wait for all incoming connections before executing</td>
                        </tr>
                        <tr>
                            <td>API Request</td>
                            <td>Select a request from your collections</td>
                        </tr>
                        <tr>
                            <td>Pre-Script</td>
                            <td>JavaScript to run before the request</td>
                        </tr>
                        <tr>
                            <td>Parameter Mapping</td>
                            <td>Map data from parent nodes</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h4>Parameter Mapping Example</h4>
            <pre><code>target_param: user_id
source_path: parent.body.id</code></pre>

            <h3>Running Flows</h3>
            <ol>
                <li>Select an environment from the dropdown (optional)</li>
                <li>Click <strong>Run Flow</strong></li>
                <li>Watch nodes execute with status indicators:
                    <ul>
                        <li><span style="color: #eab308;">●</span> Yellow (pulsing): Running</li>
                        <li><span style="color: #22c55e;">●</span> Green: Success</li>
                        <li><span style="color: #ef4444;">●</span> Red: Failed</li>
                    </ul>
                </li>
                <li>View detailed results in the report modal</li>
            </ol>
        </section>

        <!-- Mock Servers -->
        <section class="section" id="mock-servers">
            <h2>Mock Servers</h2>
            <p>Mock Servers allow you to create fake API endpoints for testing and development.</p>

            <h3>Creating Mock Servers</h3>
            <ol>
                <li>Click the <strong>Mock Servers</strong> icon in the Activity Bar</li>
                <li>Click the <strong>+</strong> icon in the sidebar</li>
                <li>Enter the server name</li>
                <li>Toggle <strong>Public</strong> if the mock should be accessible without authentication</li>
                <li>Click <strong>Create</strong></li>
            </ol>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/mock_server_tab.png') }}" alt="Mock Server Tab">
                <div class="caption">Mock Servers Tab</div>
            </div>

            <h3>Adding Endpoints</h3>
            <ol>
                <li>Select a mock server from the sidebar</li>
                <li>Right-click and select <strong>Add Endpoint</strong> (or use the menu)</li>
                <li>Configure: Method (GET, POST, PUT, DELETE, etc.) and Path (e.g., <code>/users/:id</code>)</li>
                <li>Click <strong>Create</strong></li>
            </ol>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/add_mock_server_end_point.png') }}" alt="Add Endpoint">
                <div class="caption">Add Mock Server Endpoint</div>
            </div>

            <h3>Configuring Responses</h3>
            <p>Each endpoint can have multiple responses:</p>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Name</td>
                            <td>Response name</td>
                        </tr>
                        <tr>
                            <td>Status Code</td>
                            <td>HTTP status code</td>
                        </tr>
                        <tr>
                            <td>Body</td>
                            <td>Response body content</td>
                        </tr>
                        <tr>
                            <td>Delay</td>
                            <td>Simulated latency (ms)</td>
                        </tr>
                        <tr>
                            <td>Is Default</td>
                            <td>Use this response by default</td>
                        </tr>
                        <tr>
                            <td>Conditions</td>
                            <td>Rules to determine when to return this response</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/add_end_point_response.png') }}" alt="Add Response">
                <div class="caption">Configure Endpoint Response</div>
            </div>

            <h3>Using Mock URLs</h3>
            <ol>
                <li>Find the <strong>Base URL</strong> displayed at the top of the mock server view</li>
                <li>Copy the URL using the copy button</li>
                <li>Use this URL in your applications or requests</li>
            </ol>

            <p><strong>URL Format:</strong></p>
            <pre><code>{app_url}/api/mock/{server-uuid}/{path}</code></pre>
        </section>

        <!-- API Monitoring -->
        <section class="section" id="monitoring">
            <h2>API Monitoring & Uptime Dashboard</h2>
            <p>Schedule recurring API health checks to ensure your services stay online and responsive.</p>
            
            <h3>Features</h3>
            <ul>
                <li><strong>Visual Dashboard:</strong> View overall uptime, average latency, and active alerts.</li>
                <li><strong>Configurable Intervals:</strong> Set checks to run every 1, 5, 15, or 60 minutes.</li>
                <li><strong>Latency Charts:</strong> Interactive sparklines showing historical response times.</li>
                <li><strong>Alerts:</strong> Receive notifications via Email, Webhook, or Slack on check failure.</li>
            </ul>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/api_monitoring.png') }}" alt="API Monitoring">
                <div class="caption">API Monitoring Dashboard</div>
            </div>
        </section>

        <!-- History -->
        <section class="section" id="history">
            <h2>History</h2>
            <p>View and restore previous API requests:</p>
            <ol>
                <li>Click the <strong>History</strong> icon in the Activity Bar</li>
                <li>Browse your request history with:
                    <ul>
                        <li>Method and URL</li>
                        <li>Status code with color indicator</li>
                        <li>Response time</li>
                        <li>Timestamp</li>
                    </ul>
                </li>
                <li>Click any history item to load it in the request editor</li>
            </ol>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/history_tab.png') }}" alt="History Tab">
                <div class="caption">History Tab</div>
            </div>
        </section>

        <!-- Keyboard Shortcuts -->
        <section class="section" id="shortcuts">
            <h2>Keyboard Shortcuts</h2>
            <p>Speed up your workflow using power-user keyboard shortcuts.</p>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Shortcut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>Ctrl + Enter</code></td>
                            <td>Send Request</td>
                        </tr>
                        <tr>
                            <td><code>Ctrl + S</code></td>
                            <td>Save Request</td>
                        </tr>
                        <tr>
                            <td><code>Ctrl + E</code></td>
                            <td>Switch Environment Focus</td>
                        </tr>
                        <tr>
                            <td><code>Ctrl + L</code></td>
                            <td>Focus URL Bar</td>
                        </tr>
                        <tr>
                            <td><code>Ctrl + /</code></td>
                            <td>Toggle Shortcuts Cheat Sheet Modal</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/key_board_short_cut.png') }}" alt="Keyboard Shortcuts">
                <div class="caption">Keyboard Shortcuts Cheat Sheet</div>
            </div>
        </section>

        <!-- Theme -->
        <section class="section" id="theme">
            <h2>Theme Customization</h2>
            <p>ApiVault supports multiple color themes to personalize your workspace:</p>
            <ol>
                <li>Click the <strong>Theme</strong> icon in the header (palette icon)</li>
                <li>Choose from available themes:
                    <ul>
                        <li>Dark themes (default)</li>
                        <li>Light themes</li>
                        <li>Custom color schemes</li>
                    </ul>
                </li>
                <li>The theme is applied immediately and saved to your preferences</li>
            </ol>

            <div class="image-container">
                <img src="{{ asset('assets/userManual/theme.png') }}" alt="Theme Customization">
                <div class="caption">Theme Customization Options</div>
            </div>
        </section>


        <!-- Security -->
        <section class="section" id="security">
            <h2>Security Features</h2>
            <p>ApiVault includes several security features:</p>
            <ul>
                <li><strong>Password Expiry:</strong> Passwords must be changed periodically</li>
                <li><strong>Password History:</strong> Cannot reuse recent passwords</li>
                <li><strong>Account Approval:</strong> New registrations require admin approval</li>
                <li><strong>Encrypted Secrets:</strong> Environment variables marked as secrets are encrypted</li>
                <li><strong>Session Management:</strong> Secure session handling with optional "Remember Me"</li>
            </ul>
        </section>

        <!-- Troubleshooting -->
        <section class="section" id="troubleshooting">
            <h2>Troubleshooting</h2>

            <h3>Request Fails to Send</h3>
            <ol>
                <li>Check your internet connection</li>
                <li>Verify the URL is correct</li>
                <li>Check that the target server is running</li>
                <li>Look for CORS issues in browser console</li>
            </ol>

            <h3>Variables Not Substituting</h3>
            <ol>
                <li>Ensure an environment is selected</li>
                <li>Check the variable name matches exactly</li>
                <li>Verify the variable has a value set</li>
            </ol>

            <h3>Mock Server Not Responding</h3>
            <ol>
                <li>Verify the mock server is public (or you're authenticated)</li>
                <li>Check the endpoint path matches your request</li>
                <li>Ensure at least one response is configured</li>
            </ol>

            <h3>Collection Import Fails</h3>
            <ol>
                <li>Verify the file is valid JSON</li>
                <li>Ensure it's in Postman Collection v2.1 format</li>
                <li>Check file size limits</li>
            </ol>
        </section>

        <!-- FAQs -->
        <section class="section" id="faqs">
            <h2>FAQs</h2>

            <h4>Q: Can I export my data to use elsewhere?</h4>
            <p>A: Yes, collections can be exported in Postman-compatible format, and environments can be exported as JSON.</p>

            <h4>Q: Can I import Postman collections?</h4>
            <p>A: Yes, ApiVault supports importing Postman Collection v2.1 format. Go to your workspace, click the import button, and select your exported Postman JSON file.</p>

            <h4>Q: Why am I getting CORS errors in the browser?</h4>
            <p>A: Browsers enforce CORS policies that can block requests to APIs on different domains. To avoid this, use the native desktop app which bypasses CORS restrictions entirely, or configure the target server to include proper CORS headers.</p>

            <h4>Q: What is the difference between the web version and the native desktop app?</h4>
            <p>A: The web version runs in your browser and is subject to browser limitations like CORS and no access to local files. The native desktop app runs as a standalone application with full networking capabilities, mTLS support, and no CORS restrictions.</p>

            <h4>Q: How do I use environment variables in my requests?</h4>
            <p>A: Wrap variable names in double curly braces like <code>@{{variable_name}}</code>. Make sure you have an environment selected and the variable is defined in that environment with a value.</p>

            <h4>Q: Can I use mTLS (client certificates) with ApiVault?</h4>
            <p>A: Yes, but only through the native desktop app. Upload your client certificate (.crt), private key (.key), and optionally a CA bundle in the environment settings. Then enable the SSL lock icon on individual requests to attach those certificates.</p>

            <h4>Q: How do pre-request and post-response scripts work?</h4>
            <p>A: Pre-request scripts run before the request is sent, allowing you to set variables or modify request data dynamically. Post-response scripts run after the response is received, letting you extract values, run assertions, or set variables for subsequent requests.</p>

            <h4>Q: Can multiple team members work on the same workspace?</h4>
            <p>A: Yes, workspaces support collaboration. You can invite team members to a workspace, and all collections, requests, and environments within it will be shared among the team.</p>

            <h4>Q: What is the Collection Runner used for?</h4>
            <p>A: The Collection Runner lets you execute all requests in a collection sequentially or in a specific order. It's useful for automated testing, data seeding, or running a series of API calls as a workflow.</p>

            <h4>Q: How do Mock Servers work?</h4>
            <p>A: Mock Servers allow you to simulate API responses without needing a real backend. You define endpoints and their expected responses, and ApiVault generates a URL you can use during development or testing.</p>

            <h4>Q: What is the Flow Editor?</h4>
            <p>A: The Flow Editor is a visual tool for chaining multiple API requests together. You can connect requests in a drag-and-drop interface, pass data between them, and build complex API workflows without writing code.</p>

            <h4>Q: Is my data secure?</h4>
            <p>A: Yes. Environment variables marked as secrets are encrypted at rest. ApiVault also supports password expiry policies, password history enforcement, and admin-controlled account approval for new registrations.</p>
        </section>

        <!-- Native Desktop Apps -->
        <section class="section" id="downloads">
            <h2>Native Desktop Apps</h2>
            <p>For a more seamless experience and access to low-level networking features, you can download the native ApiVault desktop application for your operating system.</p>
            <p style="margin-top: 8px; font-size: 0.85rem; color: #94a3b8;">Current Version: <strong>v{{ config('apivault.native.version', '1.0.0') }}</strong></p>
            
            <div class="features" style="grid-template-columns: repeat(3, 1fr); margin-top: 32px;">
                <div class="feature-item" style="text-align: center; padding: 32px 24px;">
                    <div style="font-size: 2.5rem; margin-bottom: 16px;">🪟</div>
                    <strong style="font-size: 1.1rem; margin-bottom: 12px;">Windows</strong>
                    <p style="font-size: 0.85rem; margin-bottom: 24px;">Native executable for Windows 10 & 11</p>
                    <a href="{{ config('apivault.native.base_url') }}/{{ config('apivault.native.files.windows') }}" target="_blank" class="print-btn" style="position: static; display: inline-flex; width: 100%; justify-content: center; text-decoration: none;">
                        Download for Windows
                    </a>
                </div>

                <div class="feature-item" style="text-align: center; padding: 32px 24px;">
                    <div style="font-size: 2.5rem; margin-bottom: 16px;">🍎</div>
                    <strong style="font-size: 1.1rem; margin-bottom: 12px;">macOS</strong>
                    <p style="font-size: 0.85rem; margin-bottom: 24px;">Universal binary for Intel & Apple Silicon</p>
                    <a href="{{ config('apivault.native.base_url') }}/{{ config('apivault.native.files.mac') }}" target="_blank" class="print-btn" style="position: static; display: inline-flex; width: 100%; justify-content: center; text-decoration: none;">
                        Download for macOS
                    </a>
                </div>

                <div class="feature-item" style="text-align: center; padding: 32px 24px;">
                    <div style="font-size: 2.5rem; margin-bottom: 16px;">🐧</div>
                    <strong style="font-size: 1.1rem; margin-bottom: 12px;">Linux</strong>
                    <p style="font-size: 0.85rem; margin-bottom: 24px;">AppImage for most Linux distributions</p>
                    <a href="{{ config('apivault.native.base_url') }}/{{ config('apivault.native.files.linux') }}" target="_blank" class="print-btn" style="position: static; display: inline-flex; width: 100%; justify-content: center; text-decoration: none;">
                        Download for Linux
                    </a>
                </div>
            </div>
            
            <div class="note" style="margin-top: 32px;">
                <strong>💡 Tip:</strong> The desktop app auto-updates itself after installation. You only need to download manually for the first install.
            </div>
        </section>

                <!-- Footer -->
                <footer class="doc-footer">
                    <p>For technical support or feature requests, please contact: <strong>sabbir.hosain@sslwireless.com</strong></p>
                    <p style="margin-top: 10px;">© 2026 SSL Wireless. All rights reserved.</p>
                </footer>
            </div>
        </main>
    </div>

    <!-- Print Button -->
    <button class="print-btn" onclick="window.print()">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        Save PDF
    </button>

    <!-- Back to Top Button -->
    <button class="back-to-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" title="Back to Top">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
        </svg>
    </button>

    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }

        // Close sidebar when clicking a link on mobile
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    document.getElementById('sidebar').classList.remove('open');
                }
            });
        });

        // Active section highlighting on scroll
        const sections = document.querySelectorAll('.section');
        const navLinks = document.querySelectorAll('.nav-link');

        function highlightActiveSection() {
            let scrollPos = window.scrollY + 100;

            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.offsetHeight;
                const sectionId = section.getAttribute('id');

                if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
                    navLinks.forEach(link => {
                        link.classList.remove('active');
                        if (link.getAttribute('href') === '#' + sectionId) {
                            link.classList.add('active');
                        }
                    });
                }
            });
        }

        window.addEventListener('scroll', highlightActiveSection);
        window.addEventListener('load', highlightActiveSection);

        // Back to top button visibility
        const backToTopBtn = document.querySelector('.back-to-top');
        
        function toggleBackToTop() {
            if (window.scrollY > 300) {
                backToTopBtn.classList.add('visible');
            } else {
                backToTopBtn.classList.remove('visible');
            }
        }

        window.addEventListener('scroll', toggleBackToTop);
        window.addEventListener('load', toggleBackToTop);

        // Theme switching logic
        function setTheme(theme) {
            localStorage.setItem('app-theme', theme);
            document.documentElement.setAttribute('data-theme', theme);
            updateThemeButtons();
        }

        function updateThemeButtons() {
            const currentTheme = localStorage.getItem('app-theme') || 'dark';
            document.querySelectorAll('.theme-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            const activeBtn = document.getElementById('theme-' + currentTheme);
            if (activeBtn) {
                activeBtn.classList.add('active');
            }
        }

        // Initialize theme buttons on load
        window.addEventListener('DOMContentLoaded', updateThemeButtons);
    </script>
</body>
</html>
