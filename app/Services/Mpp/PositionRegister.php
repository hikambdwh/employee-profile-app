<?php

namespace App\Services\Mpp;

use App\Models\Mpp\Position;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PositionRegister
{
    public static function read(Builder $query, Request $request, ?string $preferredType = null): array
    {
        $counts = (clone $query)->selectRaw('position_type, COUNT(*) AS total')
            ->groupBy('position_type')->toBase()->pluck('total', 'position_type');
        $activeType = $request->input('type') ?? $preferredType ?? ($counts->has('HO') || !$counts->has('STORE') ? 'HO' : 'STORE');
        $columns = ['employee_name' => $activeType === 'HO' ? 'Name' : 'Current job holder', 'employee_id' => 'NIP'];
        $columns += $activeType === 'HO' ? [
            'hod_name' => 'HOD', 'job_code' => 'Unique job code', 'employment_type' => 'Type',
            'cost_center' => 'Cost center', 'pnl_mapping' => 'PnL mapping', 'join_date' => 'Join date',
            'division' => 'Division', 'department' => 'Department', 'brand' => 'Brand',
            'job_grade' => 'Job grade', 'reporting_manager' => 'Reporting manager', 'job_title' => 'Job title',
        ] : [
            'division' => 'Division', 'brand' => 'Brand', 'store_code' => 'Store code',
            'store_status' => 'Store status', 'mall' => 'Mall', 'join_date' => 'Join date',
            'employee_status' => 'Employee status', 'job_title' => 'Budgeted title',
        ];
        $columns += ['remarks' => 'Remarks', 'is_vacant' => 'Occupancy', 'position_key' => 'Position key'];
        $searchable = array_diff(array_keys($columns), ['is_vacant', 'join_date']);
        foreach (Position::MONTHS as $month) {
            $columns[$month] = ucfirst(substr($month, 0, 3));
        }
        $options = $request->validate([
            'q' => ['nullable', 'string', 'max:200'], 'occupancy' => ['nullable', 'in:filled,vacant'],
            'sort' => ['nullable', Rule::in(array_keys($columns))], 'direction' => ['nullable', 'in:asc,desc'],
        ]);
        $query->where('position_type', $activeType);
        if (($term = trim($options['q'] ?? '')) !== '') {
            $query->where(function ($match) use ($searchable, $term) {
                foreach ($searchable as $field) {
                    $match->orWhere($field, 'like', '%'.$term.'%');
                }
            });
        }
        if (!empty($options['occupancy'])) {
            $query->where('is_vacant', $options['occupancy'] === 'vacant');
        }
        if (!empty($options['sort'])) {
            $query->orderBy($options['sort'], $options['direction'] ?? 'asc');
        }
        $positions = $query->orderBy('id')->paginate(50)->withQueryString();

        return compact('positions', 'columns', 'counts', 'activeType');
    }
}
