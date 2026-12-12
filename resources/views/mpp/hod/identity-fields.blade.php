<div class="grid gap-4 sm:grid-cols-2" x-data="{ vacant: false }" x-init="vacant = $refs.status.value === 'vacant'">
    <div><label class="kanmo-label" for="holder_status">Job holder status</label>
        <select class="kanmo-select" x-ref="status" @change="vacant = $event.target.value === 'vacant'" id="holder_status" name="holder_status" required>
            <option value="filled" @selected(old('holder_status', isset($position) && $position->is_vacant ? 'vacant' : 'filled') === 'filled')>Filled</option>
            <option value="vacant" @selected(old('holder_status', isset($position) && $position->is_vacant ? 'vacant' : 'filled') === 'vacant')>VACANT</option>
        </select>
    </div>
    <div><label class="kanmo-label" for="employee_name">Employee name</label><input class="kanmo-input" :disabled="vacant" :required="!vacant" id="employee_name" name="employee_name" maxlength="200" value="{{ old('employee_name', $position->employee_name ?? '') }}"></div>
    <div><label class="kanmo-label" for="employee_id">NIP (if available)</label><input class="kanmo-input" :disabled="vacant" id="employee_id" name="employee_id" maxlength="20" value="{{ old('employee_id', $position->employee_id ?? '') }}"></div>
    <div><label class="kanmo-label" for="join_date">Join date (optional)</label><input class="kanmo-input" type="date" :disabled="vacant" id="join_date" name="join_date" value="{{ old('join_date', isset($position) ? $position->join_date?->format('Y-m-d') : '') }}"></div>
</div>
<p class="text-xs text-slate-500">For VACANT, leave NIP and join date empty. The system will set the name to VACANT.</p>
