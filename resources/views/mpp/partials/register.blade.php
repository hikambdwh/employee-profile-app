@php($columns = \Illuminate\Support\Arr::except($columns, ['is_vacant', 'position_key']))

<section class="mpp-register workspace-register" x-data="{ hidden: [] }" x-init="(() => { try { const saved = JSON.parse(localStorage.getItem('mpp-columns-{{ $activeType }}') || '[]'); if (Array.isArray(saved)) hidden = saved } catch {} })()"
    @change="if ($event.target.closest('.register-columns')) { try { localStorage.setItem('mpp-columns-{{ $activeType }}', JSON.stringify(hidden)) } catch {} }">
    <header>
        <h2>Position register</h2>
        <div class="month-legend"><span data-value="1">Y</span> Planned <span data-value="0">N</span> Not planned <span
                data-value="">&mdash;</span> Blank</div>
    </header>
    <nav class="mpp-tabs" aria-label="Position type">
        @foreach (['HO' => 'Head Office', 'STORE' => 'Store'] as $code => $label)
            <a href="{{ request()->url() . '?' . http_build_query(['type' => $code] + request()->only('q')) }}"
                @if ($activeType === $code) aria-current="page" @endif>{{ $label }}
                <small>{{ $counts[$code] ?? 0 }}</small></a>
        @endforeach
    </nav>
    <div class="register-controls">
        <form method="get" class="mpp-register-filter">
            <input type="hidden" name="type" value="{{ $activeType }}">
            @isset($assignments)
                <label><span class="sr-only">Assigned division/brand</span><select class="kanmo-select" name="assignment">
                        <option value="">All assigned divisions/brands</option>
                        @foreach ($assignments->where('scope_type', $activeType) as $group)
                            <option value="{{ $group->id }}" @selected(request('assignment') == $group->id)>{{ $group->division }}</option>
                        @endforeach
                    </select></label>
            @else
                <label><span class="sr-only">Division</span><select class="kanmo-select" name="division">
                        <option value="">All divisions</option>
                        @foreach ($divisions as $division)
                            <option @selected(request('division') === $division)>{{ $division }}</option>
                        @endforeach
                    </select></label>
            @endisset
            <button class="kanmo-btn-primary">Apply</button><a class="kanmo-btn-secondary"
                href="{{ request()->url() . '?type=' . $activeType }}">Reset</a>
            <label class="register-search">
                <svg class="mpp-icon" aria-hidden="true">
                    <use href="#search-icon" />
                </svg>
                <input aria-label="Search positions" type="search" maxlength="200" name="q"
                    value="{{ request('q') }}" placeholder="Search name, NIP or position">
            </label>
        </form>
        <details class="register-columns" @keydown.escape="$el.open = false; $el.querySelector('summary').focus()">
            <summary>Columns</summary>
            <fieldset>
                <legend class="sr-only">Visible columns</legend>
                @foreach ($columns as $key => $label)
                    <label><input type="checkbox" checked :checked="!hidden.includes('{{ $key }}')"
                            @change="$event.target.checked ? hidden = hidden.filter(k => k !== '{{ $key }}') : hidden.push('{{ $key }}')">
                        {{ $label }}</label>
                @endforeach
            </fieldset>
        </details>
    </div>
    <div class="mpp-sheet" role="region" aria-label="Planning positions" tabindex="0">
        <style>
            .workspace-register .register-cell {
                width: 100%;
                min-height: 1.3em;
                text-align: inherit;
            }

            .workspace-register .register-cell:hover {
                outline: 1px solid #c6d5e4;
                outline-offset: 3px;
                border-radius: 3px;
            }

            #register-editor {
                position: fixed;
                inset: auto;
                margin: 0;
                width: min(330px, calc(100vw - 20px));
                padding: 16px;
                max-height: calc(100dvh - 20px);
                box-shadow: 0 6px 24px #18334d24;
            }

            #register-editor::backdrop {
                background: rgb(24 51 77 / 8%);
            }

            @foreach (array_keys($columns) as $key)
                .workspace-register table[data-hidden~="{{ $key }}"] [data-col="{{ $key }}"] {
                    display: none;
                }
            @endforeach
        </style>
        <table :data-hidden="hidden.join(' ')" :class="{ 'name-hidden': hidden.includes('employee_name') }">
            <thead>
                <tr>
                    @foreach ($columns as $key => $label)
                        <th scope="col" @class([
                            'register-month' => in_array($key, \App\Models\Mpp\Position::MONTHS, true),
                        ]) data-col="{{ $key }}"
                            aria-sort="{{ request('sort') !== $key ? 'none' : (request('direction') === 'desc' ? 'descending' : 'ascending') }}">
                            <a
                                href="{{ request()->fullUrlWithQuery(['page' => 1, 'sort' => $key, 'direction' => request('sort') === $key && request('direction', 'asc') === 'asc' ? 'desc' : 'asc']) }}">{{ $label }}
                                @if (request('sort') === $key)
                                    {{ request('direction') === 'desc' ? '↓' : '↑' }}
                                @endif
                            </a>
                        </th>
                    @endforeach
                    @if ($editable)
                        <th scope="col" class="register-action">Action</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($positions as $position)
                    @php($rowEditable = $editable && $openKeys->containsStrict(\App\Services\Mpp\ScopeSubmissionService::key($position->position_type, $position->position_type === 'HO' ? $position->division : (string) $position->brand)))
                    <tr
                        @if ($rowEditable) data-save="{{ route('mpp.hod.positions.cells', [$batch, $position]) }}" data-revision="{{ app(\App\Services\Mpp\HodPositionService::class)->revision($position) }}" @endif>
                        @foreach ($columns as $key => $label)
                            <td @class([
                                'register-month' => in_array($key, \App\Models\Mpp\Position::MONTHS, true),
                            ]) data-col="{{ $key }}">
                                @if ($rowEditable)
                                    <button type="button" class="register-cell" aria-haspopup="dialog"
                                        data-label="{{ $label }}"
                                        aria-label="Edit {{ $label }}, position {{ $position->id }}"
                                        data-value-raw="{{ $key === 'join_date' ? $position->join_date?->format('Y-m-d') : (in_array($key, \App\Models\Mpp\Position::MONTHS, true) ? ($position->$key === null ? '' : ($position->$key ? 'Y' : 'N')) : $position->$key) }}">
                                @endif
                                @if (in_array($key, \App\Models\Mpp\Position::MONTHS, true))
                                    <span
                                        data-value="{{ $position->$key === null ? '' : (int) $position->$key }}">{{ $position->$key === null ? '—' : ($position->$key ? 'Y' : 'N') }}</span>
                                @elseif($key === 'join_date')
                                    {{ $position->join_date?->format('d M Y') ?? '—' }}
                                @elseif($activeType === 'HO' && $key === 'employment_type' && filled($position->$key))
                                    <span
                                        class="soft-status {{ match (strtolower(trim($position->$key))) {'existing' => 'blue','vacant' => 'amber',default => 'gray'} }}">{{ $position->$key }}</span>
                                @elseif(in_array($key, ['employee_status', 'store_status'], true) && filled($position->$key))
                                    <span class="soft-status blue">{{ $position->$key }}</span>
                                @elseif($key === 'employee_name' && $position->is_vacant)
                                    <span class="soft-status amber">{{ $position->employee_name ?: 'VACANT' }}</span>
                                    @else{{ $position->$key ?? '—' }}
                                @endif
                                @if ($rowEditable)
                                    </button>
                                @endif
                            </td>
                        @endforeach
                        @if ($editable)
                            <td class="register-action">
                                @if ($rowEditable)
                                    <a class="register-dots" title="Manage position" aria-haspopup="dialog"
                                        data-position-drawer
                                        href="{{ route('mpp.hod.positions.edit', [$batch, $position] + request()->only('assignment', 'type', 'division', 'page')) }}"
                                        aria-label="Manage {{ $position->employee_name }}, position {{ $position->id }}">&vellip;</a>
                                @else
                                    <span class="soft-status gray">Locked</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty<tr>
                        <td colspan="{{ count($columns) + (int) $editable }}">No matching positions.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <footer><small>{{ number_format($positions->total()) }} matching positions</small>{{ $positions->links() }}
    </footer>
</section>
@if ($editable)
    <dialog id="register-editor" aria-labelledby="register-editor-label" class="submission-dialog">
        <form>
            <label id="register-editor-label" for="register-editor-value" class="font-semibold"></label>
            <div data-input></div>
            <p role="alert" class="mpp-error" hidden></p>
            <div class="group-confirm-actions">
                <button type="button" class="kanmo-btn-secondary" data-cancel>Cancel</button>
                <button type="submit" class="kanmo-btn-primary">Save</button>
            </div>
        </form>
    </dialog>
@endif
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

    async function update(url, keepScroll = false) {
        cancelPending();
        const request = new AbortController();
        pending = request;
        register.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                signal: request.signal,
                headers: {
                    Accept: 'text/html'
                }
            });
            if (!response.ok) throw new Error('Register request failed');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const next = page.querySelector('.workspace-register');
            if (!next || response.redirected || !!page.querySelector('#position-drawer') !== !!document
                .querySelector('#position-drawer')) {
                location.assign(response.url);
                return;
            }

            const oldSheet = register.querySelector(sheetSelector);
            const scroll = [oldSheet.scrollLeft, oldSheet.scrollTop];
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
                register.querySelector('[aria-current="page"]').focus({
                    preventScroll: true
                });
            }
            for (const selector of ['[data-register-heading]', '.workspace-summary']) {
                const replacement = page.querySelector(selector);
                if (replacement) document.querySelector(selector)?.replaceWith(replacement);
            }
            observer.observe(register.querySelector('table'));
            fitRows();
            if (keepScroll) register.querySelector(sheetSelector).scrollTo(...scroll);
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

    const editor = document.querySelector('#register-editor');
    if (editor) {
        const form = editor.querySelector('form');
        const slot = editor.querySelector('[data-input]');
        const label = editor.querySelector('label');
        const feedback = editor.querySelector('[role="alert"]');
        const cancel = editor.querySelector('[data-cancel]');
        const save = editor.querySelector('[type="submit"]');
        let trigger;
        let saving = false;

        function placeEditor() {
            if (!editor.open || !trigger) return;
            const anchor = trigger.closest('td').getBoundingClientRect();
            const gap = 6;
            const margin = 10;
            const {
                width,
                height
            } = editor.getBoundingClientRect();
            const left = Math.max(margin, Math.min(anchor.left, document.documentElement.clientWidth - width - margin));
            const below = anchor.bottom + gap;
            const top = below + height <= window.innerHeight - margin ? below : anchor.top - height - gap;
            editor.style.left = left + 'px';
            editor.style.top = Math.max(margin, Math.min(top, window.innerHeight - height - margin)) + 'px';
        }

        document.addEventListener('click', event => {
            const button = event.target.closest('.register-cell');
            if (!button || !register.contains(button) || editor.open) return;
            trigger = button;
            const cell = trigger.closest('td');
            const field = cell.dataset.col;
            const monthly = cell.classList.contains('register-month');
            const input = document.createElement(monthly ? 'select' : field === 'remarks' ? 'textarea' :
                'input');
            if (monthly) {
                for (const value of ['', 'Y', 'N']) input.add(new Option(value || 'Blank', value));
            } else if (input.tagName === 'INPUT') {
                input.type = field === 'join_date' ? 'date' : 'text';
            } else {
                input.rows = 3;
            }
            input.className = monthly ? 'kanmo-select' : 'kanmo-input';
            input.style.width = '100%';
            input.id = 'register-editor-value';
            input.value = trigger.dataset.valueRaw;
            input.autofocus = true;
            label.textContent = trigger.dataset.label;
            feedback.hidden = true;
            feedback.textContent = '';
            slot.replaceChildren(input);
            save.disabled = true;
            input.oninput = input.onchange = () => {
                save.disabled = input.value === trigger.dataset.valueRaw;
            };
            editor.showModal();
            placeEditor();
            input.focus({
                preventScroll: true
            });
            if (input.type === 'text') input.select();
        });
        new ResizeObserver(placeEditor).observe(editor);
        window.addEventListener('resize', placeEditor);
        cancel.onclick = () => editor.close();
        editor.addEventListener('cancel', event => {
            if (saving) event.preventDefault();
        });
        form.onsubmit = async event => {
            event.preventDefault();
            if (saving || save.disabled) return;
            const row = trigger.closest('tr');
            const field = trigger.closest('td').dataset.col;
            const input = slot.firstElementChild;
            saving = true;
            input.disabled = save.disabled = cancel.disabled = true;
            feedback.hidden = true;
            save.textContent = 'Saving?';
            try {
                const result = await fetch(row.dataset.save, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token())
                    },
                    body: JSON.stringify({
                        revision: row.dataset.revision,
                        cells: {
                            [field]: input.value || null
                        }
                    }),
                });
                if (result.status !== 204) {
                    const data = await result.json().catch(() => ({}));
                    throw new Error(Object.values(data.errors || {}).flat()[0] || data.message ||
                        'Save failed. Reload to check the latest position.');
                }
                await update(new URL(location.href), true);
                editor.close();
                const refreshed = register.querySelector('tr[data-save="' + CSS.escape(row.dataset.save) +
                    '"] [data-col="' + CSS.escape(field) + '"] button');
                (refreshed || register.querySelector(sheetSelector)).focus({
                    preventScroll: true
                });
            } catch (failure) {
                feedback.textContent = failure.message;
                feedback.hidden = false;
            } finally {
                saving = false;
                input.disabled = cancel.disabled = save.disabled = false;
                save.textContent = 'Save';
                if (editor.open) input.focus();
            }
        };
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
        if (!link || !register.contains(link) || event.ctrlKey || event.metaKey || event.shiftKey || event
            .altKey) return;
        event.preventDefault();
        const url = new URL(link.href);
        if (link.closest('.mpp-tabs')) url.searchParams.set('q', register.querySelector('[name="q"]').value);
        update(url);
    });
</script>
