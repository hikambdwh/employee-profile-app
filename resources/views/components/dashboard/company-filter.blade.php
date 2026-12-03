@props([
    'companies' => collect(),
    'businessUnits' => collect(),
    'departments' => collect(),
    'pics' => collect(),
    'sources' => collect(),

    'selectedCompanies' => [],
    'selectedBusinessUnits' => [],
    'selectedDepartments' => [],
    'selectedPics' => [],
    'selectedSources' => [],
])

<div class="admin-toolbar" data-dashboard-filters>
    {{-- SOURCE --}}
    <div>
        <x-admin.filter data-dropdown-placement="bottom-start" id="source-filter-button" target="source-filter-dropdown">
            <span data-source-filter-label>
                @if (count($selectedSources) > 0)
                    Source ({{ count($selectedSources) }})
                @else
                    Filter Source
                @endif
            </span>
        </x-admin.filter>
    
        <div id="source-filter-dropdown"
            class="hidden dashboard-filter-menu">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h6 class="text-sm font-bold text-gray-900">
                        Source
                    </h6>
    
                    <p class="mt-0.5 text-xs text-slate-500">
                        Filter berdasarkan employee band.
                    </p>
                </div>
    
                <button type="button" data-filter-clear="source"
                    class="cursor-pointer text-xs font-semibold
                       text-kanmo-600 hover:text-kanmo-700">
                    Reset
                </button>
            </div>
    
            <ul class="max-h-72 space-y-3 overflow-y-auto">
                @forelse ($sources as $index => $source)
                    <li class="flex items-center">
                        <input id="source-filter-{{ $index }}" type="checkbox" value="{{ $source }}"
                            data-source-filter-checkbox @checked(in_array($source, $selectedSources, true))
                            class="h-4 w-4 cursor-pointer rounded
                               border-gray-300 text-kanmo-600
                               focus:ring-kanmo-300">
    
                        <label for="source-filter-{{ $index }}" class="ml-2 cursor-pointer text-sm">
                            {{ $source }}
                        </label>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">
                        Data Source belum tersedia.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>
    {{-- COMPANY --}}
    <div>
        <x-admin.filter data-dropdown-placement="bottom-start" id="company-filter-button" target="company-filter-dropdown">
            <span data-company-filter-label>
                Filter Company
            </span>
        </x-admin.filter>

        <div id="company-filter-dropdown"
            class="hidden dashboard-filter-menu">
            <div class="mb-3 flex items-center justify-between">
                <h6 class="text-sm font-bold text-gray-900">
                    Company
                </h6>

                <button type="button" data-filter-clear="company"
                    class="cursor-pointer text-xs font-semibold text-kanmo-600">
                    Reset
                </button>
            </div>

            <ul class="max-h-72 space-y-3 overflow-y-auto">
                @foreach ($companies as $index => $company)
                    <li class="flex items-center">
                        <input id="company-filter-{{ $index }}" type="checkbox" value="{{ $company['value'] }}"
                            data-company-filter-checkbox @checked(in_array($company['value'], $selectedCompanies, true))
                            class="h-4 w-4 cursor-pointer rounded">

                        <label for="company-filter-{{ $index }}" class="ml-2 cursor-pointer text-sm">
                            {{ $company['label'] }}
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- BUSINESS UNIT / DIVISION --}}
    <div>
        <x-admin.filter data-dropdown-placement="bottom-start" id="business-unit-filter-button" target="business-unit-filter-dropdown">
            <span data-business-unit-filter-label>
                Filter Division
            </span>
        </x-admin.filter>

        <div id="business-unit-filter-dropdown"
            class="hidden dashboard-filter-menu">
            <div class="mb-3 flex items-center justify-between">
                <h6 class="text-sm font-bold text-gray-900">
                    Division / Business Unit
                </h6>

                <button type="button" data-filter-clear="business-unit"
                    class="cursor-pointer text-xs font-semibold text-kanmo-600">
                    Reset
                </button>
            </div>

            <ul class="max-h-72 space-y-3 overflow-y-auto">
                @foreach ($businessUnits as $index => $businessUnit)
                    <li class="flex items-start gap-2">
                        <input id="business-unit-filter-{{ $index }}" type="checkbox"
                            value="{{ $businessUnit['value'] }}" data-business-unit-filter-checkbox
                            @checked(in_array($businessUnit['value'], $selectedBusinessUnits, true)) class="mt-0.5 h-4 w-4 cursor-pointer rounded">

                        <label for="business-unit-filter-{{ $index }}" class="cursor-pointer text-sm">
                            <span class="block font-medium">
                                {{ $businessUnit['label'] }}
                            </span>

                            <span class="block text-xs text-slate-400">
                                {{ $businessUnit['code'] }}
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- DEPARTMENT --}}
    <div>
        <x-admin.filter data-dropdown-placement="bottom-start" id="department-filter-button" target="department-filter-dropdown">
            <span data-department-filter-label>
                Filter Department
            </span>
        </x-admin.filter>

        <div id="department-filter-dropdown"
            class="hidden dashboard-filter-menu">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h6 class="text-sm font-bold text-gray-900">
                        Department
                    </h6>

                    <p class="mt-0.5 text-xs text-slate-500">
                        Menyesuaikan division yang dipilih
                    </p>
                </div>

                <button type="button" data-filter-clear="department"
                    class="cursor-pointer text-xs font-semibold text-kanmo-600">
                    Reset
                </button>
            </div>

            <ul class="max-h-72 space-y-3 overflow-y-auto" data-department-filter-options>
                @include('components.dashboard.department-filter-options', [
                    'departments' => $departments,
                    'selectedDepartments' => $selectedDepartments,
                ])
            </ul>
        </div>
    </div>

    <div>
        <x-admin.filter data-dropdown-placement="bottom-start" id="pic-filter-button" target="pic-filter-dropdown">
            <span data-pic-filter-label>
                Filter PIC
            </span>
        </x-admin.filter>

        <div id="pic-filter-dropdown"
            class="hidden dashboard-filter-menu">
            <div class="mb-3 flex items-center justify-between">
                <h6 class="text-sm font-bold text-gray-900">
                    PIC
                </h6>

                <button type="button" data-filter-clear="pic"
                    class="cursor-pointer text-xs font-semibold text-kanmo-600">
                    Reset
                </button>
            </div>

            <ul class="max-h-72 space-y-3 overflow-y-auto">
                @foreach ($pics as $index => $pic)
                    <li class="flex items-start gap-2">
                        <input id="pic-filter-{{ $index }}" type="checkbox" value="{{ $pic->nip }}"
                            data-pic-filter-checkbox @checked(in_array($pic->nip, $selectedPics, true))
                            class="mt-0.5 h-4 w-4 cursor-pointer rounded
                       border-gray-300 text-kanmo-600
                       focus:ring-kanmo-300">

                        <label for="pic-filter-{{ $index }}" class="cursor-pointer text-sm">
                            <span class="block font-medium">
                                {{ $pic->name }}
                            </span>

                            <span class="block text-xs text-slate-400">
                                {{ $pic->nip }}
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

</div>
