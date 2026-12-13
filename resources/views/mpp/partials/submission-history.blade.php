<section class="submission-history" aria-labelledby="activity-title">
    <header>
        <h2 id="activity-title">Activity history</h2>
        <p>Each submit and reopen is retained, including earlier submissions.</p>
    </header>
    <div tabindex="0" role="region" aria-label="Submission activity" class="overflow-x-auto">
        <table>
            <thead><tr>
                @foreach(['Activity', 'Division/brand', 'Performed by', 'Time', 'Positions', 'Dec HC', 'Reason'] as $label)
                    <th scope="col">{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td><span class="soft-status {{ str_contains(strtolower($event->action), 'reopen') ? 'amber' : 'blue' }}">{{ $event->action }}</span></td>
                        <td>{{ $event->scope_type }} &middot; {{ $event->scope_name }}</td>
                        <td>{{ $event->actor?->name ?? 'Unknown' }}</td>
                        <td><time datetime="{{ $event->created_at?->toAtomString() }}">{{ $event->created_at?->format('d M Y H:i:s') }}</time></td>
                        <td>{{ $event->position_count }}</td>
                        <td>{{ $event->december_headcount }}</td>
                        <td class="whitespace-pre-wrap">{{ $event->reason ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No submission activity yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $events->links() }}
</section>
