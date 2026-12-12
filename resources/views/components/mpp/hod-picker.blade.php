@props(['users', 'selected', 'index', 'group'])
<details @if(old('assignments') !== null) open @endif x-data="{ search: '', count: {{ $selected->count() }} }">
    <summary>Assigned HODs · <span x-text="count">{{ $selected->count() }}</span></summary>
    <label class="kanmo-label" for="hod-search-{{ $index }}">Find HOD <span class="sr-only">for {{ $group }}</span></label>
    <input id="hod-search-{{ $index }}" type="search" class="kanmo-input" x-model="search" placeholder="Name or NIP">
    <p class="my-2 text-xs text-slate-600" aria-live="polite"><span x-text="count">{{ $selected->count() }}</span> selected</p>
    <p x-cloak x-show="search.trim() && !Array.from($refs.choices.querySelectorAll('label')).some(label => label.textContent.toLowerCase().includes(search.trim().toLowerCase()))" role="status">No matching HODs</p>
    <div x-ref="choices" class="max-h-40 space-y-2 overflow-y-auto rounded-lg border border-stone-200 p-2">
        @foreach($users as $user)
            <label class="flex items-start gap-2" x-show="$el.textContent.toLowerCase().includes(search.trim().toLowerCase())">
                <input type="checkbox" name="assignments[{{ $index }}][user_ids][]" value="{{ $user->id }}"
                    @checked($selected->containsStrict((string) $user->id)) @change="count += $event.target.checked ? 1 : -1">
                <span>{{ $user->name }} <small>({{ $user->employee_id ?? 'No NIP' }})</small></span>
            </label>
        @endforeach
    </div>
</details>
