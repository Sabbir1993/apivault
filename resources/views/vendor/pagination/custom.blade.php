@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = [];

        if ($last <= 7) {
            $pages = range(1, $last);
        } else {
            // Always show first 2
            $pages = [1, 2];

            if ($current <= 3) {
                // Near start: 1 2 3 ... last-1 last
                $pages[] = 3;
                $pages[] = '...';
            } elseif ($current >= $last - 2) {
                // Near end: 1 2 ... last-2 last-1 last
                $pages[] = '...';
                $pages[] = $last - 2;
            } else {
                // Middle: 1 2 ... current ... last-1 last
                $pages[] = '...';
                $pages[] = $current;
                $pages[] = '...';
            }

            // Always show last 2
            $pages[] = $last - 1;
            $pages[] = $last;
        }
    @endphp
    <nav class="flex justify-end items-center space-x-1">
        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span class="px-3 py-1.5 text-sm rounded bg-app border border-border-theme text-text-dim opacity-30 cursor-not-allowed">&lt;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 text-sm rounded bg-app border border-border-theme text-text-dim hover:bg-card hover:text-text-main transition-colors">&lt;</a>
        @endif

        {{-- Page Numbers --}}
        @foreach ($pages as $page)
            @if ($page === '...')
                <span class="px-3 py-1.5 text-sm text-text-dim">...</span>
            @elseif ($page == $current)
                <span class="px-3 py-1.5 text-sm rounded border border-accent bg-accent text-white font-medium">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="px-3 py-1.5 text-sm rounded border border-border-theme bg-app text-text-dim hover:bg-card hover:text-text-main transition-colors">{{ $page }}</a>
            @endif
        @endforeach

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 text-sm rounded bg-app border border-border-theme text-text-dim hover:bg-card hover:text-text-main transition-colors">&gt;</a>
        @else
            <span class="px-3 py-1.5 text-sm rounded bg-app border border-border-theme text-text-dim opacity-30 cursor-not-allowed">&gt;</span>
        @endif
    </nav>
@endif
