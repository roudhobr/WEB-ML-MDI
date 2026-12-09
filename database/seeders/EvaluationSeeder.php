<?php

namespace Database\Seeders;

use App\Models\Evaluation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class EvaluationSeeder extends Seeder
{
    public function run(): void
    {
        $path = config('ml.artifacts_path').DIRECTORY_SEPARATOR.'metrics.example.json';

        if (! File::exists($path)) {
            $this->command?->warn('metrics.example.json tidak ditemukan, evaluasi contoh dilewati.');

            return;
        }

        $metrics = json_decode(File::get($path), true);

        if (! is_array($metrics)) {
            $this->command?->warn('metrics.example.json tidak valid, evaluasi contoh dilewati.');

            return;
        }

        Evaluation::updateOrCreate(
            ['name' => $metrics['name'] ?? 'FER2013 DeepFace-FaceNet (contoh)'],
            [
                'model' => $metrics['model'] ?? 'FER_DeepFace_Facenet',
                'accuracy' => (float) ($metrics['accuracy'] ?? 0),
                'f1_macro' => (float) ($metrics['f1_macro'] ?? 0),
                'f1_weighted' => (float) ($metrics['f1_weighted'] ?? 0),
                'classes' => $metrics['classes'] ?? config('ml.classes'),
                'confusion_matrix' => $metrics['confusion_matrix'] ?? [],
                'report' => $metrics['report'] ?? null,
                'history' => $metrics['history'] ?? null,
                'trained_at' => ! empty($metrics['trained_at'])
                    ? Carbon::parse($metrics['trained_at'])
                    : now(),
                'is_example' => true,
                'is_active' => true,
            ]
        );

        Evaluation::where('name', '!=', $metrics['name'] ?? 'FER2013 DeepFace-FaceNet (contoh)')
            ->update(['is_active' => false]);
    }
}
