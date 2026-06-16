    <script src="{{ asset('js/ai-test.js') }}"></script>
    <script src="{{ asset('js/graphql.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/websocket.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/monitoring.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/documentation.js') }}?v={{ time() }}"></script>
    <script>
        // Global toggle function for JSON viewer
        window.toggleJson = function(element) {
            const node = element.parentElement;
            const content = node.querySelector('.json-content');
            const close = node.querySelector('.json-close');
            const placeholder = node.querySelector('.json-placeholder');
            
            if (content.classList.contains('hidden')) {
                // Expand
                content.classList.remove('hidden');
                close.classList.remove('hidden');
                placeholder.classList.add('hidden');
                element.innerText = '▼';
            } else {
                // Collapse
                content.classList.add('hidden');
                close.classList.add('hidden');
                placeholder.classList.remove('hidden');
                element.innerText = '▶';
            }
        };

        function workspaceApp(workspaceId, appUrl) {
            return {
                ...window.getDocumentationState(),
                @include('workspaces.partials.scripts_1')
                @include('workspaces.partials.scripts_2')
                @include('workspaces.partials.scripts_3')
                @include('workspaces.partials.scripts_4')
                @include('workspaces.partials.scripts_flows')
                @include('workspaces.partials.scripts_comments')
            }
        }
    </script>
