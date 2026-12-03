<section class="admin-panel" aria-labelledby="dashboard-employees-title">
    <div class="admin-panel__header">
        <h2 id="dashboard-employees-title" class="admin-panel__title">Employee profiles</h2>
        <form action="{{ route('dashboard') }}" method="GET" class="admin-toolbar dashboard-search" data-employee-search-form>
            <label for="employee-search" class="admin-sr-only">Search by NIP or employee name</label>
            <div class="relative">
                <input type="search" id="employee-search" name="search" value="{{ request('search') }}"
                    placeholder="Search by NIP or name" autocomplete="off" class="admin-input" data-employee-search-input>
                <span class="absolute inset-y-0 right-2 items-center" data-employee-search-loading hidden>
                    <x-admin.icon name="spinner" class="admin-button__spinner" />
                </span>
            </div>
            <x-admin.button type="submit">Search</x-admin.button>
            <x-admin.button :href="route('dashboard.employee-export')" data-employee-export-link
                :data-employee-export-url="route('dashboard.employee-export')" aria-label="Export filtered employees to Excel">
                <x-admin.icon name="download" /> Export Excel
            </x-admin.button>
        </form>
    </div>

    <p class="admin-sr-only" aria-live="polite" aria-atomic="true" data-employee-search-status></p>
    <div data-employee-search-results aria-busy="false">
        @include('components.dashboard.table-results', ['employees' => $employees])
    </div>

    <div class="fixed inset-0 z-[100] hidden items-center
           justify-center p-3 sm:p-5"
        data-employee-details-modal role="dialog" aria-modal="true" aria-labelledby="employee-details-title">
        <button type="button" class="absolute inset-0 cursor-default
               bg-slate-950/55"
            data-employee-details-close aria-label="Close employee details"></button>

        <div
            class="relative flex max-h-[94vh] w-full
               max-w-5xl flex-col overflow-hidden
               rounded-lg border border-slate-200
               bg-white shadow-2xl">
            <header
                class="flex shrink-0 items-center justify-between
                   gap-4 border-b border-slate-200
                   bg-white px-5 py-4">
                <div>

                    <h2 id="employee-details-title" class="mt-1 text-lg font-bold text-slate-900">
                        Employee Details
                    </h2>
                </div>

                <button type="button"
                    class="inline-flex h-10 w-10 items-center
                       justify-center rounded-xl text-slate-400
                       transition hover:bg-slate-100
                       hover:text-slate-700"
                    data-employee-details-close aria-label="Close">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </header>

            <div class="overflow-y-auto bg-slate-50/60
                   p-4 sm:p-5" data-employee-details-content>
            </div>
        </div>
    </div>

</section>
