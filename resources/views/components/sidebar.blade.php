@php
    $userName = auth()->user()?->name ?? 'Admin OD';
    $userEmail = auth()->user()?->email ?? 'Employee Data Completion';
    $userInitial = strtoupper(substr(trim($userName), 0, 1));

    $navigation = [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'active' => request()->routeIs('dashboard'),
            'icon' => 'dashboard',
        ],
        [
            'label' => 'Progress Report',
            'route' => 'progress-report.index',
            'active' => request()->routeIs('progress-report.*'),
            'icon' => 'report',
        ],
        [
            'label' => 'Upload Excel',
            'route' => 'employee.import.create',
            'active' => request()->routeIs('employee.import.*'),
            'icon' => 'upload',
        ],
        [
            'label' => 'Set PIC',
            'route' => 'set-pic.index',
            'active' => request()->routeIs('set-pic.*'),
            'icon' => 'PIC',
        ],
        [
            'label' => 'Fill Employee Profile',
            'route' => 'hr-form.index',
            'active' => request()->routeIs('hr-form.*'),
            'icon' => 'form',
        ],
    ];
@endphp

<aside class="app-sidebar" aria-label="Main navigation">
    <div class="app-sidebar__brand">
        <div class="app-sidebar__logo">
            <img src="{{ asset('img/kanmo-logo.jpeg') }}" alt="Kanmo Group"
                onerror="this.style.display='none'; this.parentElement.textContent='K';">
        </div>

        <div class="app-sidebar__brand-copy min-w-0">
            <p class="truncate text-[15px] font-extrabold text-[#3f281b]">Kanmo Group</p>
            <p class="truncate text-[11px] font-medium text-[#97684b]">Employee Data Completion</p>
        </div>

        <button type="button" class="app-sidebar__close" data-sidebar-close aria-label="Close sidebar">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="app-sidebar__nav">
        <p class="app-sidebar__section-label">Workspace</p>

        @foreach ($navigation as $item)
            <a href="{{ route($item['route']) }}" class="app-sidebar__nav-link"
                @if ($item['active']) aria-current="page" @endif data-sidebar-nav-link
                title="{{ $item['label'] }}">
                @if ($item['icon'] === 'dashboard')
                    <svg class="app-sidebar__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 3.75h6.5v6.5h-6.5v-6.5zm10 0h6.5v6.5h-6.5v-6.5zm-10 10h6.5v6.5h-6.5v-6.5zm10 0h6.5v6.5h-6.5v-6.5z" />
                    </svg>
                @elseif ($item['icon'] === 'PIC')
                    <svg class="app-sidebar__nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H2v-2a4 4 0 014-4h3m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 1a3 3 0 10-4-2.83" />
                    </svg>
                @elseif ($item['icon'] === 'form')
                    <svg class="app-sidebar__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5h6m-6 4h6m-6 4h3m-6 7h12a2 2 0 002-2V6a2 2 0 00-2-2h-2.5a2.5 2.5 0 00-5 0H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                @elseif ($item['icon'] === 'report')
                    <svg class="app-sidebar__nav-icon" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="800px"
                        height="800px" viewBox="0 0 512 512" version="1.1">
                        <g id="Page-1" stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                            <g id="add" fill="#000000" transform="translate(42.666667, 85.333333)">
                                <path
                                    d="M341.333333,1.42108547e-14 L426.666667,85.3333333 L426.666667,341.333333 L3.55271368e-14,341.333333 L3.55271368e-14,1.42108547e-14 L341.333333,1.42108547e-14 Z M330.666667,42.6666667 L42.6666667,42.6666667 L42.6666667,298.666667 L384,298.666667 L384,96 L330.666667,42.6666667 Z M106.666667,85.3333333 L106.666333,217.591333 L167.724208,141.269742 L232.938667,173.866667 L280.864376,130.738196 L295.135624,146.595138 L236.398693,199.458376 L173.589333,168.064 L120.324333,234.666333 L341.333333,234.666667 L341.333333,256 L85.3333333,256 L85.3333333,85.3333333 L106.666667,85.3333333 Z"
                                    id="Combined-Shape">

                                </path>
                            </g>
                        </g>
                    </svg>
                @else
                    <svg class="app-sidebar__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 002 2h10a2 2 0 002-2v-4" />
                    </svg>
                @endif

                <span class="app-sidebar__nav-label">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="app-sidebar__footer">
        <form action="{{ route('logout') }}" method="POST" class="mt-3">
            @csrf

            <button type="submit" class="kanmo-btn-secondary w-full">
                Logout
            </button>
        </form>
    </div>
</aside>
