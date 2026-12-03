<x-admin.layout title="Admin design foundation" subtitle="Component preview with synthetic data. No employee records are loaded.">
    <x-slot:actions>
        <x-admin.button variant="primary">Primary action</x-admin.button>
    </x-slot:actions>

    <div class="admin-stack">
        <x-admin.alert title="Phase 2 preview" tone="info">This fixture previews the isolated admin foundation. Live pages keep their existing design.</x-admin.alert>

        <x-admin.panel title="Controls" description="Neutral filters, compact inputs, and one clear action hierarchy">
            <div class="admin-stack">
                <div class="admin-toolbar">
                    <x-admin.button variant="primary">Save changes</x-admin.button>
                    <x-admin.button>Secondary action</x-admin.button>
                    <x-admin.button variant="ghost">Quiet action</x-admin.button>
                    <x-admin.button :disabled="true">Disabled</x-admin.button>
                    <x-admin.button :loading="true">Processing</x-admin.button>
                    <x-admin.button variant="danger">Remove</x-admin.button>
                </div>
                <div class="admin-toolbar">
                    <x-admin.filter target="fixture-source-dropdown" :count="2" id="fixture-source-trigger">Source</x-admin.filter>
                    <div id="fixture-source-dropdown" class="admin-panel hidden" aria-labelledby="fixture-source-trigger">
                        <div class="admin-panel__body">Synthetic source choices</div>
                    </div>
                    <x-admin.button :href="route('dashboard')"><x-admin.icon name="download" />Download</x-admin.button>
                    <x-admin.button :href="route('dashboard')" :disabled="true">Disabled link</x-admin.button>
                </div>
                <div class="admin-field">
                    <label class="admin-label" for="fixture-search">Search employee</label>
                    <input id="fixture-search" class="admin-input" placeholder="Search by name or Employee ID" type="search">
                </div>
                <div class="admin-field">
                    <label class="admin-label" for="fixture-pic">PIC</label>
                    <select id="fixture-pic" class="admin-select"><option>All PICs</option><option>Demo PIC</option></select>
                </div>
                <div class="admin-field">
                    <label class="admin-label" for="fixture-invalid">Required value</label>
                    <input id="fixture-invalid" class="admin-input" aria-invalid="true" aria-describedby="fixture-error">
                    <p id="fixture-error" class="admin-field-error">Choose a value to continue</p>
                </div>
            </div>
        </x-admin.panel>

        <x-admin.panel title="Employee directory" description="Synthetic rows for component review" :padded="false">
            <x-admin.table label="Synthetic employee directory">
                <thead><tr><th scope="col" class="admin-table__identity">Employee</th><th scope="col">PIC</th><th scope="col" class="admin-table__number">Completion</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    <tr><td>Demo Employee A<div class="admin-table__secondary">DEMO-001</div></td><td>Demo PIC</td><td class="admin-table__number">100,00%</td><td><span class="admin-status" data-tone="success">Complete</span></td></tr>
                    <tr aria-selected="true"><td>Demo Employee B<div class="admin-table__secondary">DEMO-002</div></td><td>Demo PIC</td><td class="admin-table__number">75,00%</td><td><span class="admin-status" data-tone="warning">In progress</span></td></tr>
                    <tr><td>Demo Employee C<div class="admin-table__secondary">DEMO-003</div></td><td>Unassigned</td><td class="admin-table__number">0,00%</td><td><span class="admin-status" data-tone="danger">Needs completion</span></td></tr>
                </tbody>
            </x-admin.table>
        </x-admin.panel>

        <x-admin.panel title="Field completion">
            <x-admin.progress label="Required fields completed" :value="75" />
        </x-admin.panel>
        <x-admin.alert tone="success" title="Completed">Synthetic success message</x-admin.alert>
        <x-admin.alert tone="warning" title="Needs attention">Synthetic warning message</x-admin.alert>
        <x-admin.alert tone="danger" title="Unable to continue">Synthetic error message</x-admin.alert>
        <x-admin.panel :padded="false">
            <div class="admin-empty"><p class="admin-empty__title">No employees found</p><p class="admin-empty__description">Adjust the filters to see matching employees</p></div>
        </x-admin.panel>
    </div>
</x-admin.layout>
