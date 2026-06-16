@extends('documentation.layout')

@section('content')
<div x-data="{ 
    activeSection: 'intro',
    scrollTo(id) {
        this.activeSection = id;
        document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
    }
}" class="flex w-full h-full">

    <!-- Sidebar -->
    <aside class="w-72 bg-sidebar border-r border-border-theme flex flex-col h-full">
        <div class="p-6 border-b border-border-theme">
            <h1 class="text-xl font-bold truncate" title="{{ $documentation->title }}">{{ $documentation->title }}</h1>
            <div class="text-xs text-text-dim mt-1">API Documentation</div>
        </div>
        
        <nav class="flex-1 overflow-y-auto p-4 space-y-1">
            <a href="#" @click.prevent="scrollTo('intro')" 
               :class="activeSection === 'intro' ? 'bg-accent/10 text-accent' : 'text-text-dim hover:text-text-main hover:bg-white/5'"
               class="block px-3 py-2 rounded-md text-sm font-medium transition-colors mb-4">
                Introduction
            </a>
            <!-- Sidebar Links -->
            @foreach($groupedRequests as $folderName => $runningRequests)
                <div class="mb-4">
                    <div class="px-3 text-xs font-bold text-text-dim uppercase tracking-wider mb-2 truncate" title="{{ $folderName }}">
                        {{ $folderName }}
                    </div>
                    <div class="space-y-1">
                        @foreach($runningRequests as $req)
                            <a href="#" @click.prevent="scrollTo('req-{{ $req->id }}')"
                               :class="activeSection === 'req-{{ $req->id }}' ? 'bg-accent/10 text-accent' : 'text-text-dim hover:text-text-main hover:bg-black/5 dark:hover:bg-white/5'"
                               class="group flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors">
                                <span class="w-12 text-[10px] font-bold mr-2 method-{{ $req->method }}">{{ $req->method }}</span>
                                <span class="truncate">{{ $req->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        
        <div class="p-4 border-t border-border-theme text-xs text-text-dim flex justify-between items-center">
            <span>Powered by <strong>{{ config('app.name') }}</strong></span>
            
            <button onclick="toggleTheme()" class="p-1 rounded bg-card hover:bg-white/5 border border-border-theme transition-colors text-text-dim hover:text-text-main relative overflow-hidden" title="Toggle Theme">
                 <!-- Light Mode Icon (Visible when current is Light) -->
                <svg class="w-4 h-4 hidden [html[data-theme='light']_&]:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                <!-- Dark Mode Icon (Visible when current is Dark) -->
                <svg class="w-4 h-4 hidden [html[data-theme='dark']_&]:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                </svg>
                <!-- Official Theme Icon (Visible when current is Official) -->
                <svg class="w-4 h-4 text-[#ec3336] hidden [html[data-theme='official']_&]:block" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2L1 21h22L12 2z"></path>
                </svg>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto bg-app relative scroll-smooth">
        <div class="max-w-4xl mx-auto px-8 py-12">
            
            <!-- Introduction -->
            <section id="intro" class="mb-16">
                <h1 class="text-4xl font-bold mb-4">{{ $documentation->title }}</h1>
                @if($documentation->description)
                    <div class="prose dark:prose-invert max-w-none text-text-dim">
                        {!! nl2br(e($documentation->description)) !!}
                    </div>
                 @endif
            
            <!-- Content: Blocks or Legacy List -->
            @if(!empty($documentation->content) && is_array($documentation->content))
                <div class="space-y-12">
                    @foreach($documentation->content as $block)
                        @if(($block['type'] ?? '') === 'text')
                            <div class="prose dark:prose-invert max-w-none text-text-dim">
                                {!! \Illuminate\Support\Str::markdown($block['content'] ?? '') !!}
                            </div>
                        @elseif(($block['type'] ?? '') === 'image')
                            <figure>
                                <img src="{{ !empty($block['url']) ? asset($block['url']) : '' }}" alt="{{ $block['caption'] ?? '' }}" class="rounded-lg border border-border-theme max-h-[500px] object-contain mx-auto shadow-sm">
                                @if(!empty($block['caption']))
                                    <figcaption class="text-center text-xs text-text-dim mt-2">{{ $block['caption'] }}</figcaption>
                                @endif
                            </figure>
                        @elseif(($block['type'] ?? '') === 'request')
                            @php
                                $reqId = $block['requestId'] ?? ($block['request_id'] ?? ($block['id'] ?? null));
                                // Check for snapshot data
                                if (isset($block['requestData'])) {
                                    $req = (object) $block['requestData'];
                                } else {
                                    $req = $requests[$reqId] ?? null;
                                }
                            @endphp
                            @if($req)
                                @include('documentation.request', ['req' => $req])
                            @endif
                        @elseif(($block['type'] ?? '') === 'flow')
                            @php
                                $flowId = $block['flowId'] ?? ($block['flow_id'] ?? null);
                                $flow = $flows->where('id', $flowId)->first() ?? null;
                            @endphp
                            @if($flow)
                                <div class="border border-border-theme rounded-lg p-6 bg-card shadow-sm">
                                    <h3 class="text-lg font-bold mb-4 flex items-center text-text-main">
                                        <svg class="w-5 h-5 mr-2 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                        {{ $flow->name }}
                                    </h3>
                                    
                                    @php
                                        // Extract nodes from drawflow structure
                                        $flowNodes = [];
                                        if (!empty($flow->flow_data['drawflow']['Home']['data'])) {
                                            $flowNodes = $flow->flow_data['drawflow']['Home']['data'];
                                        }
                                    @endphp
                                    
                                    
                                    @if(!empty($flowNodes))
                                        <div class="space-y-3">
                                            @foreach($flowNodes as $nodeId => $node)
                                                @php
                                                    // Extract request info from node data
                                                    $nodeData = $node['data'] ?? [];
                                                    $requestId = $nodeData['request_id'] ?? null;
                                                    $nodeName = $nodeData['name'] ?? 'Unknown';
                                                    $isStart = $nodeData['is_start'] ?? false;
                                                    $isLast = $loop->last;
                                                    
                                                    // Get the actual request if ID exists
                                                    $flowRequest = null;
                                                    if ($requestId && isset($requests[$requestId])) {
                                                        $flowRequest = $requests[$requestId];
                                                    }
                                                @endphp
                                                
                                                <div class="flex items-start gap-3 group">
                                                    <!-- Node Icon -->
                                                    <div class="flex-shrink-0 w-10 h-10 rounded-full @if($isLast) bg-red-500/20 border-2 border-red-500/50 @else bg-blue-500/20 border-2 border-blue-500/50 @endif flex items-center justify-center">
                                                        @if($isStart)
                                                            <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                                        @elseif($isLast)
                                                            <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        @else
                                                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                                        @endif
                                                    </div>
                                                    
                                                    <!-- Node Content -->
                                                    <div class="flex-1 bg-app/50 rounded-lg p-3 border border-border-theme @if($isLast) group-hover:border-red-500/30 @else group-hover:border-blue-500/30 @endif transition-colors">
                                                        <div class="flex items-center justify-between mb-1">
                                                            <span class="text-xs font-bold @if($isLast) text-red-400 @else text-blue-400 @endif uppercase tracking-wider">
                                                                @if($isStart) 🚀 @elseif($isLast) 🏁 @endif{{ $nodeName }}
                                                            </span>
                                                            <span class="text-[10px] text-text-dim font-mono">Node {{ $nodeId }}</span>
                                                        </div>
                                                        
                                                        @if($flowRequest)
                                                            <div class="text-sm text-text-main font-medium">{{ $flowRequest->name }}</div>
                                                            <div class="text-xs text-text-dim font-mono mt-1">
                                                                <span class="method-{{ $flowRequest->method }}">{{ $flowRequest->method }}</span>
                                                                {{ \Illuminate\Support\Str::limit($flowRequest->url, 50) }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                                
                                                <!-- Connection Arrow (except for last item) -->
                                                @if(!$loop->last)
                                                    <div class="flex items-center justify-center">
                                                        <svg class="w-4 h-4 text-text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                                                        </svg>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center py-8 text-text-dim">
                                            <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                            <p class="text-sm">No flow steps defined</p>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endif
                    @endforeach
                </div>
            @else
                <!-- Legacy Grouped Requests -->
                @foreach($groupedRequests as $folderName => $requests)
                    <div class="mb-12">
                         <h2 class="text-2xl font-bold mb-6 text-text-main border-b border-border-theme pb-2">{{ $folderName }}</h2>
                         
                         @foreach($requests as $req)
                            @include('documentation.request', ['req' => $req])
                         @endforeach
                    </div>
                @endforeach
            @endif
            
        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', (event) => {
        document.querySelectorAll('pre code').forEach((el) => {
            hljs.highlightElement(el);
        });
    });
</script>
@endsection
