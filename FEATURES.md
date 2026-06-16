# ApiVault — Feature Catalog

> **Last Updated:** February 23, 2026

---

## ✅ Current Features

### 1. Workspaces & Teams
- Create and manage workspaces to organize projects
- Team-based access with member management
- Shared workspaces across teams
- **Files:** `Workspace.php`, `Team.php`, `WorkspaceController.php`, `WorkspaceApiController.php`

### 2. Collections & Folders
- Organize requests into collections
- Nested folder structure within collections
- Collection-level permissions (view/edit per user)
- Owner-based access control
- **Files:** `Collection.php`, `CollectionApiController.php`, `CollectionPermissionController.php`

### 3. HTTP Request Editor
- Supports **GET, POST, PUT, PATCH, DELETE** methods
- Params, Headers, and Body editing (JSON / Form-Data)
- Saved responses per request
- Request duplication
- Bulk edit mode for params, headers, and body
- **Files:** `Request.php`, `RequestApiController.php`, `request_view.blade.php`

### 4. Request Execution
- Server-side HTTP execution with full response capture
- Variable resolution using `{{variable_name}}` syntax
- Response status, headers, body, and timing display
- Request logging with full audit trail
- **Files:** `RequestExecutionService.php`, `ExecutionApiController.php`, `VariableResolverService.php`

### 5. Environments & Encrypted Variables
- Multiple environments per workspace
- Variable key-value pairs with secret/non-secret distinction
- Secrets encrypted at rest via `EncryptionService`
- Environment selector in the UI
- **Files:** `Environment.php`, `Variable.php`, `EncryptionService.php`, `EnvironmentApiController.php`, `VariableApiController.php`

### 6. Collection Runner
- Batch-execute all requests in a collection
- Environment selection for runs
- Real-time progress tracking
- Historical run results with pass/fail stats
- Per-request runner mode
- **Files:** `Run.php`, `RunItem.php`, `RunnerApiController.php`, `RunnerController.php`

### 7. Scheduled Runs
- Periodic collection execution via Laravel scheduler
- Results stored in database for review
- **Files:** `ScheduledRun.php`, `console.php`

### 8. Mock Servers
- Create mock API servers with custom endpoints
- Define multiple responses per endpoint (status, headers, body)
- Public execution routes (no auth required)
- Permission-based access control per mock server
- Dynamic URL matching with wildcard support
- **Files:** `MockServer.php`, `MockEndpoint.php`, `MockResponse.php`, `MockExecutionController.php`, `MockServerApiController.php`

### 9. Flows (Chained Requests)
- Create multi-step request sequences
- Chain requests with execution ordering
- Flow execution logs with results
- Environment-aware flow execution
- **Files:** `Flow.php`, `FlowLog.php`, `FlowApiController.php`, `flow_view.blade.php`, `scripts_flows.blade.php`

### 10. Comments on Requests
- Add comments to individual requests
- Real-time comment creation/deletion events
- Workspace-scoped commenting
- **Files:** `Comment.php`, `CommentApiController.php`, `scripts_comments.blade.php`

### 11. Notifications System
- In-app notifications for workspace activity
- Mark-as-read functionality
- User notification preferences
- Bulk operations (clear all)
- **Files:** `Notification.php`, `NotificationService.php`, `NotificationApiController.php`

### 12. Security Scans (Penetration Testing)
- AI-powered security scan generation
- Scan result storage with severity levels
- Statistics dashboard for scan results
- Per-scan detail view
- **Files:** `SecurityScanResult.php`, `SecurityScanController.php`

### 13. Full Check / UI Audit (Lighthouse-style)
- Website performance and quality audits
- Multiple scoring categories
- Result history with detail views
- **Files:** `FullCheckResult.php`, `FullCheckController.php`

### 14. API Documentation Generator
- Auto-generate API documentation from collections
- Rendered HTML output with caching
- Public shareable documentation via UUID
- Duplicate, update, and delete documentation
- **Files:** `ApiDocumentation.php`, `ApiDocumentationController.php`

### 15. Import / Export
- **Import:** Postman Collection v2.1 JSON format
- **Export:** Collections to JSON for sharing
- Workspace-level import support
- **Files:** `PostmanImportService.php`, `CollectionImportExportController.php`, `ImportApiController.php`

### 16. Request History
- Automatic logging of all executed requests
- Browsable history with full request/response details
- Clear history functionality
- **Files:** `RequestLog.php`, `HistoryApiController.php`

### 17. Admin Panel
- User approval workflow (new registrations require approval)
- Role management (super_admin, admin, user)
- User activation/deactivation toggle
- Activity monitoring per user
- Request log viewing per user
- Audit log viewing per user
- Password reset by admin
- **Files:** `AdminUserController.php`, `IsSuperAdmin.php`, `EnsureUserIsActive.php`

### 18. Password Policies
- Password expiry enforcement
- Password history tracking (prevent reuse)
- Forced password change on expiry
- **Files:** `PasswordExpiryController.php`, `PasswordHistory.php`, `CheckPasswordExpiry.php`

### 19. Real-time Collaboration
- Live updates via WebSocket broadcasting
- Collection update events
- Request update events
- Comment events (created/deleted)
- Shared item update notifications
- **Files:** `CollectionUpdated.php`, `RequestUpdated.php`, `CommentCreated.php`, `CommentDeleted.php`, `SharedItemUpdated.php`, `channels.php`

### 20. Telemetry
- Application usage telemetry
- Ping-based health monitoring
- **Files:** `TelemetryService.php`, `TelemetryController.php`

### 21. Public User Manual
- Accessible without authentication
- Feature documentation for end users
- **Files:** `manual/index.blade.php`

### 22. Pre/Post Request Scripts (JS Sandbox)
- Sandboxed JavaScript execution for test assertions and dynamic variable extraction
- Built-in assertion library (`pm.test`, `pm.expect`)
- Dynamic variable setting from responses (`pm.environment.set`)
- Test results display in the response panel
- **Files:** `add_scripts_to_requests_table.php` migration

### 23. Audit Logging
- Tracks user actions across the application
- Admin-viewable audit trail
- **Files:** `AuditLog.php`

### 24. Dashboard & Analytics
- Total requests, workspaces, and environments stats
- Top requests analytics
- Team/workspace overview
- **Files:** `dashboard.blade.php`, `StatsController.php`

### 25. Code Generation (Code Snippets)
- Auto-generate client code from any saved request
- Languages: cURL, Python (requests), PHP (Guzzle), JavaScript (fetch, Axios), Go, Ruby, Java
- Copy-to-clipboard functionality
- Includes headers, auth, and body in generated code

### 26. Response Visualization
- JSON tree view with collapsible nodes
- Syntax highlighting for JSON, XML, HTML
- Image preview for image responses
- HTML rendered preview
- Response size and timing breakdown

### 27. API Schema Validation (OpenAPI/Swagger)
- Validate API responses against OpenAPI schemas
- Import OpenAPI/Swagger specs
- Auto-validate response structure, types, and required fields
- Validation report with pass/fail per field
- Schema diff when specs change

### 28. Dark/Light Theme Toggle
- User-selectable theme with system auto-detection
- Toggle in user settings or top bar
- CSS custom properties for easy theming
- Persisted preference per user

### 29. Request Duplication & Bulk Move
- Drag-and-drop requests between collections
- Multi-select with checkboxes
- Bulk move, duplicate, delete operations

### 30. GraphQL Support
- Dedicated GraphQL request mode with query editor
- Schema introspection and auto-complete
- Query variables panel
- Syntax-highlighted query editor
- Support for mutations, queries, and subscriptions
- **Files:** `graphql.js`, `request_view.blade.php`, `scripts_1.blade.php`, `scripts_3.blade.php`, `RequestExecutionService.php`

### 31. WebSocket & SSE Testing
- Real-time protocol testing directly from ApiVault
- WebSocket connect/disconnect UI with status indicators
- Bidirectional message send/receive with message log
- SSE event stream viewer
- Color-coded, timestamped message log (sent/received/events/system)
- Message compose panel with Ctrl+Enter send
- **Files:** `websocket.js`, `request_view.blade.php`, `scripts_1.blade.php`

### 32. API Monitoring & Uptime Dashboard
- Schedule recurring API health checks with visual dashboards
- Configurable check intervals (1m, 5m, 15m, 1h)
- Uptime percentage charts and response time latency graphs
- Alerts on check failure
- Detailed history logs of checks
- **Files:** `monitor_dashboard.blade.php`, `scripts_1.blade.php`, `MonitorApiController.php`, `RunMonitorChecks.php`

### 33. Keyboard Shortcuts
- Power-user shortcuts for common actions (Send, Save, Focus URL, etc.)
- Global shortcut listener
- Shortcut cheat sheet modal available via `Ctrl+/`
- **Files:** `scripts_1.blade.php`, `modals.blade.php`

### 34. Certificate / mTLS Support
- Upload client certificates (PEM, PFX, CRT)
- Per-environment certificate configuration and storage
- Custom CA bundle support for internal networks
- Secure passphrase storage capability
- SSL verification toggle
- **Files:** `RequestExecutionService.php`, `EnvironmentApiController.php`, `environment_settings.blade.php`, `scripts_2.blade.php`

### 35. Proxy Configuration (Native Only)
- HTTP, HTTPS, and SOCKS5 proxy support
- Per-environment proxy URL, type, authentication, and bypass list
- Per-request proxy toggle (globe icon on URL bar)
- Side-by-side configuration with mTLS in environment settings
- **Files:** `Environment.php`, `Request.php`, `EnvironmentApiController.php`, `main.js`, `environment_settings.blade.php`, `scripts_2.blade.php`, `scripts_3.blade.php`

---

## 🚀 Suggested New Features

### 🔥 High Impact — Competitive Edge

---

### 💡 Medium Impact — Productivity Boosters

#### 1. Global / Collection-level Variables
- **What:** Variable scoping hierarchy: Global → Collection → Environment → Local
- **Why:** Reduces duplication when the same variable is needed across collections
- **Details:**
  - Global variables accessible everywhere
  - Collection-level variables scoped to a collection
  - Override chain: Local > Environment > Collection > Global
  - UI for managing each scope
- **Difficulty:** ⭐⭐ Medium

#### 2. Team Activity Feed
- **What:** Live feed showing workspace activity
- **Why:** Builds on your existing events/broadcasting infrastructure
- **Details:**
  - Real-time feed: "Alice updated GET /users", "Bob ran Collection X"
  - Filterable by user, action type, and date range
  - Linkable entries (click to jump to the request/collection)
- **Difficulty:** ⭐⭐ Medium

#### 3. Request Chaining via Variable Extraction
- **What:** Auto-extract values from responses and inject into subsequent requests — no scripting needed
- **Why:** Simplifies the most common Flow use case with a GUI
- **Details:**
  - JSONPath selector (e.g., `$.data.token`)
  - Map extracted value to a variable name
  - Visual extraction builder (point-and-click on response)
- **Difficulty:** ⭐⭐ Medium


---

### ✨ Nice to Have — Polish & Delight

#### 1. Cookie Jar Manager
- **What:** Persist and manage cookies across requests
- **Why:** Many APIs rely on session cookies
- **Details:**
  - Visual cookie viewer/editor
  - Auto-capture cookies from responses
  - Domain-scoped cookie management
  - Enable/disable cookies per request
- **Difficulty:** ⭐⭐ Medium

#### 2. Performance Benchmarking
- **What:** Run a request N times and show latency statistics
- **Why:** Quick load testing without separate tools
- **Details:**
  - Configurable iteration count (10, 50, 100, 500)
  - Min / Max / Average / P95 / P99 latency
  - Success rate percentage
  - Results chart visualization
- **Difficulty:** ⭐⭐ Medium

#### 3. Multi-language UI (i18n)
- **What:** Internationalization support
- **Why:** Expands user base beyond English speakers
- **Details:**
  - Laravel localization integration
  - Language files for Bengali, English (minimum)
  - Language selector in settings
  - RTL support consideration
- **Difficulty:** ⭐⭐ Medium

---

## 📊 Recommended Build Order (Best ROI)

If choosing the top 5 to build next, this order maximizes impact:

| Priority | Feature | Why |
|----------|---------|-----|
| ~~1st~~ | ~~**Keyboard Shortcuts** (#13)~~ | ~~Quick win, massive UX improvement~~ |
| ~~2nd~~ | ~~**OAuth 2.0 / JWT Auth Manager** (#4)~~ | ~~Solves a major daily pain point~~ |
| ~~3rd~~ | ~~**GraphQL Support** (#30) ✅ Done~~ | ~~Expanding protocol coverage~~ |
| ~~4th~~ | ~~**WebSocket & SSE Testing** (#31) ✅ Done~~ | ~~Real-time protocol testing~~ |
| ~~5th~~ | ~~**API Monitoring & Uptime Dashboard** (#32) ✅ Done~~ | ~~Full monitoring solution~~ |
