<?php

namespace App\Http\Controllers;

use App\Services\MlService;

class PageController extends Controller
{
    public function documentation(MlService $ml)
    {
        return view('documentation', [
            'mlStatus' => $ml->status(),
            'metricsFile' => config('ml.artifacts_path').DIRECTORY_SEPARATOR.'metrics.json',
            'weightsFile' => config('ml.weights_path'),
            'notebookFile' => base_path('docs/Tugas_XAI_FER2013_DeepFace.ipynb'),
        ]);
    }
}
