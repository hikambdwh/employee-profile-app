@props(['title', 'subtitle' => null, 'fullWidth' => false])

<div class="admin-workspace" data-app-shell data-admin-workspace>
    <a href="#admin-main" class="admin-button admin-skip-link">Skip to content</a>
    <x-admin.sidebar />
    <div class="admin-body">
        <header class="admin-topbar admin-chrome">
            <div class="admin-topbar__leading">
                <x-admin.button variant="ghost" class="admin-button--icon" data-sidebar-toggle
                    aria-label="Toggle sidebar" aria-controls="admin-sidebar" aria-expanded="true">
                    <x-admin.icon name="menu" />
                </x-admin.button>
                <h1 class="admin-page-title">{{ $title }}</h1>
            </div>
            @isset($topbarActions)
                <div class="admin-actions">{{ $topbarActions }}</div>
            @endisset
        </header>
        <main id="admin-main" tabindex="-1" @class(['admin-main', 'admin-main--full' => $fullWidth])>
            @if ($subtitle || isset($actions))
                <div class="admin-page-head admin-chrome">
                    @if ($subtitle)
                        <p class="admin-page-subtitle">{{ $subtitle }}</p>
                    @endif
                    @isset($actions)
                        <div class="admin-actions">{{ $actions }}</div>
                    @endisset
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
    <button type="button" class="admin-overlay" data-sidebar-overlay aria-label="Close sidebar" tabindex="-1"></button>
</div>
