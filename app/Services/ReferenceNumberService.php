<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    public function generate(string $prefix, string $table, string $column = 'reference_number'): string
    {
        return DB::transaction(function () use ($prefix, $table, $column) {
            $year = now()->format('Y');
            $pattern = $prefix . '-' . $year . '-%';
            $last = DB::table($table)
                ->where($column, 'like', $pattern)
                ->lockForUpdate()
                ->orderByDesc($column)
                ->value($column);
            $sequence = $last ? ((int) substr($last, -5)) + 1 : 1;
            return sprintf('%s-%s-%05d', $prefix, $year, $sequence);
        });
    }
}
