<x-admin.layout title="Upload Employee Excel"
        subtitle="Insert new employee records and update existing records using Employee ID as the unique reference.">

        <x-slot:actions>
            <a href="{{ route('dashboard') }}" class="admin-button">Back to Dashboard</a>
        </x-slot:actions>

        <div class="max-w-4xl">
            @if (session('success'))
                <x-admin.alert class="mb-4" tone="success" title="Import Successful">
                    <p class="mt-1">{{ session('success') }}</p>
                </x-admin.alert>
            @endif

            @if (session('error'))
                <x-admin.alert class="mb-4" tone="danger" title="Import Failed">
                    <p class="mt-1">{{ session('error') }}</p>
                </x-admin.alert>
            @endif

            @if ($errors->any())
                <x-admin.alert class="mb-4" tone="danger" title="Invalid File">
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-admin.alert>
            @endif

            <section class="admin-panel overflow-hidden">

                <div class="admin-panel__header">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Select Excel File</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-500">The system reads Employee Details, Employee ID,
                            and columns marked as Mandatory.</p>
                    </div>

                </div>

                <form id="employee-excel-import-form" action="{{ route('employee.import.start') }}" method="POST"
                    enctype="multipart/form-data" class="space-y-6 p-6"
                    data-start-url="{{ route('employee.import.start') }}"
                    data-chunk-url="{{ route('employee.import.chunk') }}"
                    data-finish-url="{{ route('employee.import.finish') }}">
                    @csrf

                    <div>
                        <label for="excel_file" class="admin-label">Employee File</label>
                        <input type="file" id="excel_file" name="excel_file" accept=".xlsx,.xls" required
                            class="admin-import-file">
                        <p class="admin-panel__description">XLSX/XLS format, maximum 20 MB. Keep the sheet, Mandatory row, and header
                            positions unchanged.</p>
                    </div>

                    <div class="admin-import-rules">
                        <h3 class="text-sm font-bold text-slate-900">Import Rules</h3>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm leading-6 text-slate-600">
                            <li>Existing Employee IDs will be updated.</li>
                            <li>New Employee IDs will be inserted.</li>
                            <li>Empty values will not erase existing data.</li>
                            <li>Any conflict will cancel the entire import.</li>
                            <li>
                                Files downloaded from the dashboard are report-only
                                and cannot be uploaded through Employee Import.
                            </li>
                        </ul>
                    </div>

                    <div class="admin-toolbar justify-end">
                        <div id="employee-import-progress"
                            class="hidden rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-sm font-bold text-slate-900">
                                Importing Employee Data
                            </p>

                            <p id="employee-import-progress-text" class="mt-1 text-sm text-slate-600">
                                Preparing import...
                            </p>
                        </div>

                        <button type="submit" class="admin-button admin-button--primary" data-import-submit>
                            Upload and Import
                        </button>
                    </div>
                </form>
            </section>
            <section class="admin-panel mt-5">
                <div class="admin-panel__header">
                    <h2 class="admin-panel__title">Employee accounts</h2>
                    <button type="button" id="synchronize-account-button"
                        data-start-url="{{ route('employee.accounts.synchronize.start') }}"
                        data-chunk-url="{{ route('employee.accounts.synchronize.chunk') }}" class="admin-button">
                        Synchronize Employee Accounts
                    </button>

                    <div id="synchronize-account-status" class="mt-3 hidden text-sm text-slate-600"></div>
                </div>
            </section>
        </div>

</x-admin.layout>
