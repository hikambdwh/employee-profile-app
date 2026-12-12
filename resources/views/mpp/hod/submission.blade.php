<section class="submission-groups" aria-labelledby="assigned-groups-title">
    <header>
        <h2 id="assigned-groups-title">Group submission</h2>
        @php($submitted = $groups->where('locked', true)->count())
        <p>{{ $submitted }} of {{ $groups->count() }} assigned groups submitted.</p>
        <progress class="group-progress" aria-label="Submitted groups" value="{{ $submitted }}" max="{{ max(1, $groups->count()) }}"></progress>
    </header>
    @forelse($groups as $group)
        @php($a = $group['assignment'])
        @php($event = $group['event'])
        <article class="submission-card" @if((int)($filters['assignment'] ?? 0) === $a->id) data-selected @endif x-data>
            <div class="submission-identity">
                <div>
                    <h3>{{ $a->division }}</h3>
                    <small>{{ $a->scope_type }}
                        @if(isset($group['position_count'])) &middot; {{ number_format($group['position_count']) }} positions
                        @elseif(isset($event->position_count)) &middot; {{ number_format($event->position_count) }} positions at last activity
                        @endif
                    </small>
                </div>
                <span class="soft-status {{ $group['locked'] ? '' : 'blue' }}">{{ $group['locked'] ? 'Submitted' : 'Open' }}</span>
            </div>
            @if($event)
                <details class="group-activity">
                    <summary>Last activity</summary>
                    <p>{{ $event->action }} by {{ $event->actor?->name ?? 'Unknown' }} · {{ $event->created_at?->format('d M Y H:i:s') }} @if($event->reason) · {{ $event->reason }} @endif</p>
                </details>
            @endif
            <div class="group-actions">
                <a class="kanmo-btn-secondary" href="{{ route('mpp.hod.batches.show', [$batch, 'assignment' => $a->id]) }}">Review positions</a>
                @if(!$group['locked'] && $canSubmit)
                    <button type="button" class="kanmo-btn-primary" aria-haspopup="dialog" @click="$refs.confirmation.showModal()">Submit planning</button>
                @endif
            </div>
            @if(!$group['locked'] && $canSubmit)
                <dialog x-ref="confirmation" class="submission-dialog" aria-labelledby="confirm-group-{{ $a->id }}" @close="$el.querySelector('form').reset()">
                    <form method="POST" action="{{ route('mpp.hod.submissions.submit', [$batch, $a->id]) }}">
                        @csrf
                        <input type="hidden" name="expected_event_id" value="{{ $event?->id ?? 0 }}">
                        <h2 id="confirm-group-{{ $a->id }}">Submit {{ $a->scope_type }} · {{ $a->division }}?</h2>
                        <p>Save all edits before submitting. Other groups stay open.</p>
                        <label class="group-acknowledgement">
                            <input type="checkbox" name="acknowledge" value="1" required>
                            <span>I confirm this group's planning is final and will be locked for every assigned HOD.</span>
                        </label>
                        <div class="group-confirm-actions">
                            <button type="button" class="kanmo-btn-secondary" autofocus @click="$refs.confirmation.close()">Cancel</button>
                            <button class="kanmo-btn-primary">Submit Planning</button>
                        </div>
                    </form>
                </dialog>
            @endif
        </article>
    @empty
        <p>No groups assigned.</p>
    @endforelse
</section>
