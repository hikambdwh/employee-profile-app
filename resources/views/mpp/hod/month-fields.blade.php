<div class="mpp-month-editor">
@foreach(array_chunk(\App\Models\Mpp\Position::MONTHS, 3) as $quarter => $months)
<fieldset><legend>Quarter {{ $quarter + 1 }}</legend>
@foreach($months as $month)
    @php($value = isset($position) && $position->{$month} !== null ? ($position->{$month} ? 'Y' : 'N') : '')
    <div><label class="kanmo-label" for="month-{{ $month }}">{{ ucfirst($month) }}</label><select class="kanmo-select" id="month-{{ $month }}" name="{{ $month }}">
        <option value="" @selected((string)old($month, $value) === '')>Blank</option>
        <option value="Y" @selected(old($month, $value) === 'Y')>Y</option>
        <option value="N" @selected(old($month, $value) === 'N')>N</option>
    </select></div>
@endforeach
</fieldset>
@endforeach
</div>
<p class="text-xs text-slate-500">Y = planned headcount, including VACANT. N or blank = not counted.</p>
