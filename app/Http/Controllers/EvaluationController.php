<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Services\MlService;

class EvaluationController extends Controller
{
    public function index(MlService $ml)
    {
        $evaluation = Evaluation::query()
            ->where('is_active', true)
            ->latest('trained_at')
            ->latest('id')
            ->first();

        return view('evaluation.index', [
            'evaluation' => $evaluation,
            'mlStatus' => $ml->status(),
            'metricsFile' => config('ml.artifacts_path').DIRECTORY_SEPARATOR.'metrics.json',
            'weightsFile' => config('ml.weights_path'),
        ]);
    }
}
