@props(['title' => null, 'description' => null, 'padded' => true])
<section {{ $attributes->class(['admin-panel']) }}>
    @if ($title || isset($actions))
        <header class="admin-panel__header">
            <div>
                @if ($title)<h2 class="admin-panel__title">{{ $title }}</h2>@endif
                @if ($description)<p class="admin-panel__description">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="admin-actions">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['admin-panel__body' => $padded])>{{ $slot }}</div>
</section>
