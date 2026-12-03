@php
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'dashboard'],
        ['label' => 'Progress Report', 'route' => 'progress-report.index', 'active' => 'progress-report.*', 'icon' => 'report'],
        ['label' => 'Upload Excel', 'route' => 'employee.import.create', 'active' => 'employee.import.*', 'icon' => 'upload'],
        ['label' => 'Set PIC', 'route' => 'set-pic.index', 'active' => 'set-pic.*', 'icon' => 'users'],
        ['label' => 'Fill Employee Profile', 'route' => 'hr-form.index', 'active' => 'hr-form.*', 'icon' => 'form'],
    ];
@endphp

<aside id="admin-sidebar" class="admin-sidebar admin-chrome" aria-label="Admin workspace navigation">
    <div class="admin-brand">
        <img class="admin-brand__logo" src="{{ asset('img/kanmo-logo.jpeg') }}" alt="Kanmo Group" width="32" height="32">
        <div class="admin-brand__copy admin-sidebar__copy">
            <p class="admin-brand__name">Kanmo Group</p>
            <p class="admin-brand__context">People Operations</p>
        </div>
        <x-admin.button variant="ghost" class="admin-button--icon admin-sidebar__close" data-sidebar-close aria-label="Close sidebar">
            <x-admin.icon name="close" />
        </x-admin.button>
    </div>
    <nav class="admin-sidebar__nav" aria-label="Workspace">
        @foreach ($navigation as $item)
            <a href="{{ route($item['route']) }}" class="admin-nav-link" data-sidebar-nav-link
                @if (request()->routeIs($item['active'])) aria-current="page" @endif
                aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}">
                <x-admin.icon :name="$item['icon']" />
                <span class="admin-sidebar__copy">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
    <div class="admin-sidebar__footer">
        <form action="{{ route('logout') }}" method="POST" class="admin-sidebar__logout">
            @csrf
            <x-admin.button type="submit" variant="ghost" aria-label="Logout" title="Logout">
                <x-admin.icon name="logout" />
                <span class="admin-sidebar__copy">Logout</span>
            </x-admin.button>
        </form>
    </div>
</aside>
