<?php

namespace App\Services\Mpp;

use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class WorkbookReadFilter implements IReadFilter
{
    public const MAX_ROW = 10007;

    public bool $overflow = false;

    public function readCell($columnAddress, $row, $worksheetName = ''): bool
    {
        $maxColumn = match ($worksheetName) {
            'HO-MPP' => 'Z',
            'STORE DETAILS-MPP' => 'V',
            default => null,
        };

        if ($maxColumn === null || strlen($columnAddress) !== 1 || $columnAddress > $maxColumn) {
            return false;
        }

        if ($row > self::MAX_ROW) {
            $this->overflow = true;
            return false;
        }

        return $row >= ($worksheetName === 'HO-MPP' ? 4 : 7);
    }
}
