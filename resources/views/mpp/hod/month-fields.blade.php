<div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
@foreach(\App\Models\Mpp\Position::MONTHS as $month)
    @php($value = isset($position) && $position->{$month} !== null ? ($position->{$month} ? 'Y' : 'N') : '')
    <div><label class="kanmo-label" for="month-{{ $month }}">{{ ucfirst($month) }}</label><select class="kanmo-select" id="month-{{ $month }}" name="{{ $month }}">
        <option value="" @selected((string)old($month, $value) === '')>Blank</option>
        <option value="Y" @selected(old($month, $value) === 'Y')>Y</option>
        <option value="N" @selected(old($month, $value) === 'N')>N</option>
    </select></div>
@endforeach
</div>
<p class="text-xs text-slate-500">Y = planned headcount, including VACANT. N or blank = not counted.</p>
