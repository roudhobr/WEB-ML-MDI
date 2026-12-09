<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = [
        'name',
        'model',
        'accuracy',
        'f1_macro',
        'f1_weighted',
        'classes',
        'confusion_matrix',
        'report',
        'history',
        'trained_at',
        'is_example',
        'is_active',
    ];

    protected $casts = [
        'accuracy' => 'float',
        'f1_macro' => 'float',
        'f1_weighted' => 'float',
        'classes' => 'array',
        'confusion_matrix' => 'array',
        'report' => 'array',
        'history' => 'array',
        'trained_at' => 'datetime',
        'is_example' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function matrix(): array
    {
        return is_array($this->confusion_matrix) ? $this->confusion_matrix : [];
    }

    public function classRowTotal(int $row): int
    {
        return (int) array_sum($this->matrix()[$row] ?? []);
    }

    /**
     * Nilai cell 0..1 (dinormalisasi per baris) untuk mewarnai heatmap.
     */
    public function cellIntensity(int $row, int $col): float
    {
        $total = $this->classRowTotal($row);

        if ($total === 0) {
            return 0.0;
        }

        return max(0.0, min(1.0, ((int) ($this->matrix()[$row][$col] ?? 0)) / $total));
    }

    public function reportFor(string $class): array
    {
        $report = is_array($this->report) ? $this->report : [];

        if (isset($report[$class]) && is_array($report[$class])) {
            return $report[$class];
        }

        return ['precision' => 0, 'recall' => 0, 'f1-score' => 0, 'support' => 0];
    }
}
