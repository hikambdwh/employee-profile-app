<dl class="admin-panel dashboard-metrics" aria-label="Profile completion for selected filters">
    @foreach (['Total employees' => $totalEmployees, 'Fully completed employees' => $fullyCompleteEmployees, 'Incomplete employees' => $fullyIncompleteEmployees] as $label => $count)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ number_format($count, 0, ',', '.') }}</dd>
        </div>
    @endforeach
    <div>
        <dt>Required fields completed</dt>
        <dd>{{ number_format($fieldCompletionPercentage, 2, ',', '.') }}%</dd>
        <dd class="dashboard-field-count">{{ number_format($filledProfileFields, 0, ',', '.') }} of {{ number_format($totalProfileFields, 0, ',', '.') }} fields</dd>
    </div>
</dl>
