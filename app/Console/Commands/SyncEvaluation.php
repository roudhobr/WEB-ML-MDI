<?php

namespace App\Console\Commands;

use App\Models\Evaluation;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class SyncEvaluation extends Command
{
    protected $signature = 'ml:sync-evaluation
                            {--file= : Lokasi metrics.json (default: storage/app/ml/metrics.json)}';

    protected $description = 'Impor metrik evaluasi (accuracy, F1, confusion matrix) dari artefak notebook ke database';

    public function handle(): int
    {
        $path = $this->option('file') ?: config('ml.artifacts_path').DIRECTORY_SEPARATOR.'metrics.json';

        if (! File::exists($path)) {
            $this->error("File metrik tidak ditemukan: {$path}");
            $this->line('Jalankan ml/train_and_export.py atau ml/colab_export.py terlebih dahulu.');

            return self::FAILURE;
        }

        $metrics = json_decode(File::get($path), true);

        if (! is_array($metrics) || empty($metrics['confusion_matrix'])) {
            $this->error('Format metrics.json tidak valid (confusion_matrix wajib ada).');

            return self::FAILURE;
        }

        $classes = $metrics['classes'] ?? config('ml.classes');

        $evaluation = Evaluation::updateOrCreate(
            ['name' => $metrics['name'] ?? 'FER2013 DeepFace-FaceNet'],
            [
                'model' => $metrics['model'] ?? 'FER_DeepFace_Facenet',
                'accuracy' => (float) ($metrics['accuracy'] ?? 0),
                'f1_macro' => (float) ($metrics['f1_macro'] ?? 0),
                'f1_weighted' => (float) ($metrics['f1_weighted'] ?? 0),
                'classes' => $classes,
                'confusion_matrix' => $metrics['confusion_matrix'],
                'report' => $metrics['report'] ?? null,
                'history' => $metrics['history'] ?? null,
                'trained_at' => ! empty($metrics['trained_at'])
                    ? Carbon::parse($metrics['trained_at'])
                    : now(),
                'is_example' => false,
                'is_active' => true,
            ]
        );

        Evaluation::where('id', '!=', $evaluation->id)->update(['is_active' => false]);

        $this->info('Metrik evaluasi berhasil disinkronkan.');
        $this->table(
            ['Model', 'Accuracy', 'F1 Macro', 'F1 Weighted', 'Sumber'],
            [[
                $evaluation->model,
                number_format($evaluation->accuracy * 100, 2).'%',
                number_format($evaluation->f1_macro, 4),
                number_format($evaluation->f1_weighted, 4),
                $path,
            ]]
        );

        return self::SUCCESS;
    }
}
