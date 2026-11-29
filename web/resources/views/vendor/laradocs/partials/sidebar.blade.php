@use('Laradocs\Routing\DocumentUrl')
@use('Laradocs\Documents\TreeNode')
@use('Laradocs\Icons\Icon')
@php
    $active = $activeSlug ?? null;
    $currentGroup = $activeGroup ?? null;
    $showRoot = (bool) config('laradocs.ui.sidebar.show_root', true);
    $allGroups = $tree->grouped();
    $visibleGroups = ($currentGroup !== null && $allGroups->has($currentGroup))
        ? $allGroups->only([$currentGroup])
        : $allGroups;
    $hasContent = $tree->rootDocument || $visibleGroups->isNotEmpty();
@endphp
@if($hasContent)
    <aside class="laradocs-sidebar">
        <nav aria-label="{{ __('laradocs::laradocs.nav.documentation') }}">
            @if($showRoot && $tree->rootDocument && $currentGroup === null)
                <ul>
                    <li>
                        <a href="{{ DocumentUrl::index() }}" class="{{ ($active === '' || $active === null) ? 'is-active' : '' }}">
                            @if($tree->rootDocument->metadata->icon)
                                {!! Icon::render($tree->rootDocument->metadata->icon) !!}
                            @endif
                            {{ $tree->rootDocument->title() }}
                        </a>
                    </li>
                </ul>
            @endif

            @foreach($visibleGroups as $group => $nodes)
                @php
                    $items = [];
                    foreach ($nodes as $node) {
                        if ($group !== '' && count($nodes) === 1 && $node->children !== []) {
                            $items[] = new TreeNode($node->title, $node->slug, $node->document, [], $node->depth);
                            foreach ($node->children as $child) {
                                $items[] = $child;
                            }
                        } else {
                            $items[] = $node;
                        }
                    }
                @endphp
                @if($group !== '')
                    <div class="laradocs-nav-group"><span>{{ $group }}</span></div>
                @endif
                <ul @class(['laradocs-nav-group-items' => $group !== ''])>
                    @foreach($items as $node)
                        @include('laradocs::partials.sidebar-node', ['node' => $node, 'active' => $active])
                    @endforeach
                </ul>
            @endforeach
        </nav>
    </aside>
@endif
