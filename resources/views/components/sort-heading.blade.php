@props(['type' => 'text'])
<th scope="col" {{ $attributes }}>
    <button type="button" class="table-sort-control" data-sort-type="{{ $type }}">
        {{ $slot }} <span class="table-sort-arrow" aria-hidden="true"></span>
    </button>
</th>
