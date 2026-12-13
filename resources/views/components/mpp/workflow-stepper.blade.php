@php
    $names = ['HROD Preparation', 'HOD Update', 'Compensation & Benefit Update', 'Finance Verification'];
    $labels = ['completed' => 'Completed', 'active' => 'In progress', 'review' => 'Completed · awaiting HROD review',
        'reopened' => 'In progress · reopened', 'upcoming' => 'Upcoming', 'locked' => 'Upcoming · locked',
        'awaiting' => 'Awaiting C&B — not available yet'];
@endphp
<section class="mpp-workflow" aria-labelledby="workflow-heading">
    <header @class(['mpp-workflow-head', 'sr-only' => $choices->isEmpty()])>
        <div><h2 id="workflow-heading">Planning workflow</h2>
            @if($selected)<p>{{ $selected->name }} · {{ $selected->year }}</p>@endif
        </div>
        @if($choices->isNotEmpty())
            <form method="GET" class="mpp-selector">
                <label for="workflow-batch">Planning batch</label>
                <select id="workflow-batch" name="workflow_batch" class="kanmo-select">
                    @foreach($choices as $choice)
                        <option value="{{ $choice->id }}" @selected($choice->id === $selected?->id)>{{ $choice->name }} · {{ $choice->year }}</option>
                    @endforeach
                </select><button class="kanmo-btn-secondary">View</button>
            </form>
        @endif
    </header>
    @if(!isset($labels[$states[0]]))<p role="status">{{ $states[0] }}</p>@endif
    <ol class="mpp-stages" aria-label="Batch workflow progress">
        @foreach($names as $index => $name)
            @php($state = $states[$index])
            <li data-state="{{ isset($labels[$state]) ? $state : 'unavailable' }}" @if(in_array($state, ['active','reopened'], true)) aria-current="step" @endif>
                <span class="mpp-node" aria-hidden="true">{{ $index + 1 }}@if(in_array($state, ['completed','review'], true))<b>✓</b>@endif</span>
                <strong>
                    @if($index === 2)<span class="mpp-full-name">{{ $name }}</span><span class="mpp-compact-name" aria-hidden="true">C&amp;B Update</span>
                    @else{{ $name }}@endif
                </strong><small>{{ $labels[$state] ?? 'Unavailable' }}</small>
            </li>
        @endforeach
    </ol>
</section>
