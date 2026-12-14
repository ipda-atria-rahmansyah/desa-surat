@props(['label', 'icon', 'active' => false, 'href' => '#'])

<a href="{{ $href }}" @class(['app-nav-link d-flex align-items-center gap-2 text-decoration-none', 'active' => $active])
    aria-label="{{ $label }}" data-sidebar-label="{{ $label }}" data-bs-toggle="tooltip" data-bs-placement="right" title="{{ $label }}">
    <i class="bi {{ $icon }}" aria-hidden="true"></i><span data-sidebar-text>{{ $label }}</span>
</a>