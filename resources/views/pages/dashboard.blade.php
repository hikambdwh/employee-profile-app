<x-admin.layout :title="$title" full-width>
    <div class="admin-stack">
        <section aria-label="Dashboard filters">
            <x-dashboard.company-filter :companies="$companies" :business-units="$businessUnits" :departments="$departments" :pics="$pics"
                :sources="$sources" :selected-companies="$selectedCompanies" :selected-business-units="$selectedBusinessUnits" :selected-departments="$selectedDepartments" :selected-pics="$selectedPics"
                :selected-sources="$selectedSources" />
        </section>

        <div data-dashboard-statistics>
            @include('components.dashboard.statistics')
        </div>

        <x-dashboard.table :employees="$employees" />
    </div>
</x-admin.layout>
