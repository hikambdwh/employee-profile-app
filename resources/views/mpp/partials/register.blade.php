@php($columns = \Illuminate\Support\Arr::except($columns, ['is_vacant', 'position_key']))
<section class="mpp-register workspace-register" x-data="{ hidden: [] }"
    x-init="(() => { try { const saved = JSON.parse(localStorage.getItem('mpp-columns-{{ $activeType }}') || '[]'); if (Array.isArray(saved)) hidden = saved } catch {} })()"
    @change="if ($event.target.closest('.register-columns')) { try { localStorage.setItem('mpp-columns-{{ $activeType }}', JSON.stringify(hidden)) } catch {} }">
    <header><h2>Position register</h2><div class="month-legend"><span data-value="1">Y</span> Planned <span data-value="0">N</span> Not planned <span data-value="">&mdash;</span> Blank</div></header>
    <nav class="mpp-tabs" aria-label="Position type">
        @foreach(['HO' => 'Head Office', 'STORE' => 'Store'] as $code => $label)
            <a href="{{ request()->url().'?'.http_build_query(['type' => $code] + request()->only('q')) }}" @if($activeType === $code) aria-current="page" @endif>{{ $label }} <small>{{ $counts[$code] ?? 0 }}</small></a>
        @endforeach
    </nav>
    <div class="register-controls">
        <form method="get" class="mpp-register-filter">
            <input type="hidden" name="type" value="{{ $activeType }}">
            @isset($assignments)
                <label><span class="sr-only">Assigned group</span><select class="kanmo-select" name="assignment"><option value="">All assigned groups</option>
                    @foreach($assignments->where('scope_type', $activeType) as $group)
                        <option value="{{ $group->id }}" @selected(request('assignment') == $group->id)>{{ $group->division }}</option>
                    @endforeach
                </select></label>
            @else
                <label><span class="sr-only">Division</span><select class="kanmo-select" name="division"><option value="">All divisions</option>
                    @foreach($divisions as $division)<option @selected(request('division') === $division)>{{ $division }}</option>@endforeach
                </select></label>
            @endisset
            <button class="kanmo-btn-primary">Apply</button><a class="kanmo-btn-secondary" href="{{ request()->url().'?type='.$activeType }}">Reset</a>
            <label class="register-search">
                <svg class="mpp-icon" aria-hidden="true"><use href="#search-icon"/></svg>
                <input aria-label="Search positions" type="search" maxlength="200" name="q" value="{{ request('q') }}" placeholder="Search name, NIP or position">
            </label>
        </form>
        <details class="register-columns" @keydown.escape="$el.open = false; $el.querySelector('summary').focus()">
            <summary>Columns</summary><fieldset><legend class="sr-only">Visible columns</legend>
                @foreach($columns as $key => $label)
                    <label><input type="checkbox" checked :checked="!hidden.includes('{{ $key }}')" @change="$event.target.checked ? hidden = hidden.filter(k => k !== '{{ $key }}') : hidden.push('{{ $key }}')"> {{ $label }}</label>
                @endforeach
            </fieldset>
        </details>
    </div>
    <div class="mpp-sheet" role="region" aria-label="Planning positions" tabindex="0">
        <style>
            @foreach(array_keys($columns) as $key)
                .workspace-register table[data-hidden~="{{ $key }}"] [data-col="{{ $key }}"] { display: none; }
            @endforeach
        </style>
        <table :data-hidden="hidden.join(' ')" :class="{ 'name-hidden': hidden.includes('employee_name') }">
            <thead><tr>
                @foreach($columns as $key => $label)
                    <th scope="col" @class(['register-month' => in_array($key, \App\Models\Mpp\Position::MONTHS, true)]) data-col="{{ $key }}" aria-sort="{{ request('sort') !== $key ? 'none' : (request('direction') === 'desc' ? 'descending' : 'ascending') }}">
                        <a href="{{ request()->fullUrlWithQuery(['page' => 1, 'sort' => $key, 'direction' => request('sort') === $key && request('direction', 'asc') === 'asc' ? 'desc' : 'asc']) }}">{{ $label }} @if(request('sort') === $key){{ request('direction') === 'desc' ? '↓' : '↑' }}@endif</a>
                    </th>
                @endforeach
                @if($editable)<th scope="col" class="register-action">Action</th>@endif
            </tr></thead>
            <tbody>
            @forelse($positions as $position)
                <tr>
                    @foreach($columns as $key => $label)
                        <td @class(['register-month' => in_array($key, \App\Models\Mpp\Position::MONTHS, true)]) data-col="{{ $key }}">
                            @if(in_array($key, \App\Models\Mpp\Position::MONTHS, true))
                                <span data-value="{{ $position->$key === null ? '' : (int)$position->$key }}">{{ $position->$key === null ? '—' : ($position->$key ? 'Y' : 'N') }}</span>
                            @elseif($key === 'join_date'){{ $position->join_date?->format('d M Y') ?? '—' }}
                            @elseif($activeType === 'HO' && $key === 'employment_type' && filled($position->$key))
                                <span class="soft-status {{ match (strtolower(trim($position->$key))) { 'existing' => 'blue', 'vacant' => 'amber', default => 'gray' } }}">{{ $position->$key }}</span>
                            @elseif(in_array($key, ['employee_status', 'store_status'], true) && filled($position->$key))<span class="soft-status blue">{{ $position->$key }}</span>
                            @elseif($key === 'employee_name' && $position->is_vacant)<span class="soft-status amber">{{ $position->employee_name ?: 'VACANT' }}</span>
                            @else{{ $position->$key ?? '—' }}@endif
                        </td>
                    @endforeach
                    @if($editable)
                        <td class="register-action">@if($openKeys->containsStrict(\App\Services\Mpp\ScopeSubmissionService::key($position->position_type, $position->position_type === 'HO' ? $position->division : (string)$position->brand)))
                            <a class="register-dots" title="Manage position" aria-haspopup="dialog" data-position-drawer href="{{ route('mpp.hod.positions.edit', [$batch, $position] + request()->only('assignment', 'type', 'division', 'page')) }}" aria-label="Manage {{ $position->employee_name }}, position {{ $position->id }}">&vellip;</a>
                        @else <span class="soft-status gray">Locked</span> @endif</td>
                    @endif
                </tr>
            @empty<tr><td colspan="{{ count($columns) + (int)$editable }}">No matching positions.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <footer><small>{{ number_format($positions->total()) }} matching positions</small>{{ $positions->links() }}</footer>
</section>
<script type="module">
    let register = document.querySelector('.workspace-register');
    let pending;
    let timer;
    const sheetSelector = '.mpp-sheet';

    // Include the table header, twelve data rows, and the native horizontal scrollbar.
    function fitRows() {
        const sheet = register.querySelector(sheetSelector);
        const table = sheet.querySelector('table');
        const rows = table.tBodies[0].rows;
        const last = rows[Math.min(12, rows.length) - 1];
        if (!last) return;
        const height = last.getBoundingClientRect().bottom - table.getBoundingClientRect().top;
        sheet.style.maxHeight = Math.ceil(height + sheet.offsetHeight - sheet.clientHeight) + 'px';
    }

    const observer = new ResizeObserver(fitRows);
    observer.observe(register.querySelector('table'));

    function cancelPending() {
        clearTimeout(timer);
        pending?.abort();
    }

    async function update(url) {
        cancelPending();
        const request = new AbortController();
        pending = request;
        register.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'text/html' } });
            if (!response.ok) throw new Error('Register request failed');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const next = page.querySelector('.workspace-register');
            if (!next || response.redirected || !!page.querySelector('#position-drawer') !== !!document.querySelector('#position-drawer')) {
                location.assign(response.url);
                return;
            }

            observer.disconnect();
            const oldForm = register.querySelector('form');
            const newForm = next.querySelector('form');
            if (oldForm.elements.type.value === newForm.elements.type.value) {
                // Keep the focused input, caret and column chooser while results change.
                oldForm.elements.q.value = url.searchParams.get('q') ?? '';
                for (const select of newForm.querySelectorAll('select')) {
                    oldForm.elements.namedItem(select.name).value = select.value;
                }
                for (const selector of ['.mpp-tabs', sheetSelector, 'footer']) {
                    register.querySelector(selector).replaceWith(next.querySelector(selector));
                }
            } else {
                register.replaceWith(next);
                register = next;
                register.querySelector('[aria-current="page"]').focus({ preventScroll: true });
            }
            for (const selector of ['[data-register-heading]', '.workspace-summary']) {
                const replacement = page.querySelector(selector);
                if (replacement) document.querySelector(selector)?.replaceWith(replacement);
            }
            observer.observe(register.querySelector('table'));
            fitRows();
            history.replaceState(history.state, '', url);
        } catch (error) {
            if (!request.signal.aborted) location.assign(url);
        } finally {
            if (pending === request) register.removeAttribute('aria-busy');
        }
    }

    function formUrl(form) {
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        return url;
    }

    document.addEventListener('input', event => {
        if (!register.contains(event.target) || !event.target.matches('input[name="q"]')) return;
        cancelPending();
        timer = setTimeout(() => update(formUrl(event.target.form)), 300);
    });
    document.addEventListener('change', event => {
        if (register.contains(event.target) && event.target.matches('.mpp-register-filter select')) {
            update(formUrl(event.target.form));
        }
    });
    document.addEventListener('submit', event => {
        if (!register.contains(event.target) || !event.target.matches('.mpp-register-filter')) return;
        event.preventDefault();
        update(formUrl(event.target));
    });
    document.addEventListener('click', event => {
        const link = event.target.closest('.mpp-tabs a, .mpp-register-filter a');
        if (!link || !register.contains(link) || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const url = new URL(link.href);
        if (link.closest('.mpp-tabs')) url.searchParams.set('q', register.querySelector('[name="q"]').value);
        update(url);
    });
</script>
