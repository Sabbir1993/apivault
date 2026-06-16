<div id="req-{{ $req->id }}" class="mb-16 scroll-mt-24">
    <div class="flex items-center gap-3 mb-4">
        <span class="px-3 py-1 rounded text-xs font-bold border bg-method-{{ $req->method }}">
            {{ $req->method }}
        </span>
        <h3 class="text-xl font-semibold">{{ $req->name }}</h3>
    </div>
    
    <!-- URL bar -->
    <div class="flex items-center bg-card border border-border-theme rounded-lg px-4 py-3 mb-6 font-mono text-sm text-text-dim overflow-x-auto">
        <span class="text-accent mr-1">{{ $req->method ?? 'GET' }}</span>
        <span class="text-text-main">
            @if(!empty($req->url))
                {{ $req->url }}
            @else
                @{{base_url}}
            @endif
        </span>
    </div>

    @if(!empty($req->description))
        <div class="mb-6 text-sm text-text-dim whitespace-pre-line">{{ $req->description }}</div>
    @endif

    <!-- Request Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Left Column: Params & Headers -->
        <div class="space-y-6">
            <!-- Headers -->
            @if(!empty($req->headers))
                <div>
                    <h4 class="text-sm font-bold text-text-main uppercase tracking-wider mb-3">Headers</h4>
                    <div class="bg-card border border-border-theme rounded-lg overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-white/5 text-text-dim text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Key</th>
                                    <th class="px-4 py-2 font-medium">Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-theme">
                                @foreach($req->headers as $header)
                                    @if(!empty($header['key']))
                                        <tr>
                                            <td class="px-4 py-2 font-mono text-text-main">{{ $header['key'] }}</td>
                                            <td class="px-4 py-2 font-mono text-text-dim">{{ $header['value'] }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Query Params -->
            @if(!empty($req->params))
                <div>
                    <h4 class="text-sm font-bold text-text-main uppercase tracking-wider mb-3">Query Parameters</h4>
                    <div class="bg-card border border-border-theme rounded-lg overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-white/5 text-text-dim text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Param</th>
                                    <th class="px-4 py-2 font-medium">Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-theme">
                                @foreach($req->params as $param)
                                    @if(!empty($param['key']))
                                        <tr>
                                            <td class="px-4 py-2 font-mono text-text-main">{{ $param['key'] }}</td>
                                            <td class="px-4 py-2 font-mono text-text-dim">{{ $param['value'] }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Column: Body -->
        <div>
            @if(($req->body_type ?? 'none') !== 'none' && !empty($req->body))
                <h4 class="text-sm font-bold text-text-main uppercase tracking-wider mb-3">
                    Body ({{ $req->body_type ?? 'unknown' }})
                </h4>
                
                @php
                    // Build JSON object from body data (filtering enabled items only)
                    $bodyJson = [];
                    if ($req->body_type === 'form-data') {
                        $bodyData = $req->body;
                        if (is_object($bodyData)) {
                            $bodyData = (array) $bodyData;
                        }
                        
                        if (is_array($bodyData)) {
                             // Check if associative (snapshot format) or empty
                             // If keys are not numeric 0..n, assume key-value pair
                             $isAssoc = !empty($bodyData) && array_keys($bodyData) !== range(0, count($bodyData) - 1);
                             
                             if ($isAssoc) {
                                 $bodyJson = $bodyData;
                             } else {
                                // Legacy list of objects
                                foreach ($bodyData as $item) {
                                    if (is_array($item) && isset($item['key'])) {
                                        $isEnabled = !isset($item['enabled']) || $item['enabled'] == true || $item['enabled'] === 'true' || $item['enabled'] === 1;
                                        if ($isEnabled) {
                                            $bodyJson[$item['key']] = $item['value'] ?? '';
                                        }
                                    }
                                }
                             }
                        }
                    } else {
                        $bodyDisplay = is_string($req->body) ? $req->body : json_encode($req->body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    }
                    
                    if (!isset($bodyDisplay)) {
                        $bodyDisplay = json_encode($bodyJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    }
                @endphp
                
                <div class="bg-card border border-border-theme rounded-lg overflow-hidden relative group mb-6">
                    <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button @click="navigator.clipboard.writeText($refs.body{{ $req->id }}.innerText)" class="p-1 bg-app border border-border-theme rounded text-text-dim hover:text-text-main text-xs">
                            Copy
                        </button>
                    </div>
                    <pre x-ref="body{{ $req->id }}" class="p-4 text-xs font-mono overflow-x-auto"><code class="language-json">{{ $bodyDisplay }}</code></pre>
                </div>
            @endif
        </div>
    </div>
    <div>
         <!-- Saved Responses -->
            @if(!empty($req->saved_responses))
                <div class="mt-8">
                    <h4 class="text-sm font-bold text-text-main uppercase tracking-wider mb-3">Saved Responses</h4>
                    <div class="space-y-4">
                        @foreach($req->saved_responses as $response)
                            <div class="bg-card border border-border-theme rounded-lg overflow-hidden">
                                <div class="px-4 py-2 bg-white/5 flex justify-between items-center">
                                    <span class="text-xs font-bold text-text-main">{{ $response['name'] ?? 'Response' }}</span>
                                    <span class="text-xs px-2 py-0.5 rounded bg-green-500/20 text-green-400">
                                        {{ $response['status_code'] ?? '200' }} {{ $response['status_text'] ?? 'OK' }}
                                    </span>
                                </div>
                                <div class="relative group">
                                     <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                                        <button @click="navigator.clipboard.writeText($refs.resp{{ $response['id'] ?? $loop->index }}.innerText)" class="p-1 bg-app border border-border-theme rounded text-text-dim hover:text-text-main text-xs">
                                            Copy
                                        </button>
                                    </div>
                                    @php
                                        $responseBody = $response['response_body'] ?? null;
                                        if ($responseBody) {
                                            // If it's a JSON string, decode and re-encode with pretty print
                                            if (is_string($responseBody)) {
                                                $decoded = json_decode($responseBody);
                                                if (json_last_error() === JSON_ERROR_NONE) {
                                                    $responseBody = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                                                }
                                            } else {
                                                // If it's already an array/object, encode with pretty print
                                                $responseBody = json_encode($responseBody, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                                            }
                                        } else {
                                            $responseBody = 'No response body';
                                        }
                                    @endphp
                                    <pre x-ref="resp{{ $response['id'] ?? $loop->index }}" class="p-4 text-xs font-mono overflow-x-auto max-h-96 text-text-dim">{{ $responseBody }}</pre>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
    </div>
</div>
