@props(['label'])
<div>
    <div class="admin-table-scroll" role="region" aria-label="{{ $label }}" tabindex="0">
        <table {{ $attributes->class(['admin-table']) }}>
            <caption class="admin-sr-only">{{ $label }}</caption>
            {{ $slot }}
        </table>
    </div>
    @isset($pagination)<div class="admin-pagination">{{ $pagination }}</div>@endisset
</div>
