<nav class="space-y-1.5 overflow-y-auto px-3 py-4" aria-label="پیش‌نمایش منوی سایدبار">
    @foreach ($nodes as $node)
        @include('partials.sidebar-node', ['node' => $node, 'depth' => 0])
    @endforeach
</nav>
