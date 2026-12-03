<dl class="admin-panel dashboard-metrics" aria-label="Profile completion for selected filters">
    @foreach (['Total employees' => $totalEmployees] as $label => $count)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ number_format($count, 0, ',', '.') }}</dd>
        </div>
    @endforeach
    <div>
        <dt>Required fields completed</dt>
        <dd>{{ number_format($fieldCompletionPercentage, 2, ',', '.') }}%</dd>
    </div>
</dl>
