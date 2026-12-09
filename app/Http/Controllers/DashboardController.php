<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\Prediction;
use App\Services\MlService;
use App\Support\Emotion;

class DashboardController extends Controller
{
    public function index(MlService $ml)
    {
        $total = Prediction::count();
        $real = Prediction::where('engine', '!=', 'simulasi')->count();
        $today = Prediction::whereDate('created_at', today())->count();

        $distribution = Prediction::query()
            ->selectRaw('predicted_class, COUNT(*) as total')
            ->groupBy('predicted_class')
            ->pluck('total', 'predicted_class')
            ->all();

        $recent = Prediction::latest()->take(6)->get();

        $evaluation = Evaluation::query()
            ->where('is_active', true)
            ->latest('trained_at')
            ->latest('id')
            ->first();

        $mlStatus = $ml->status();

        $classes = collect(Emotion::classes())->map(function (string $class) use ($distribution) {
            return [
                'class' => $class,
                'label' => Emotion::label($class),
                'emoji' => Emotion::emoji($class),
                'color' => Emotion::color($class),
                'total' => (int) ($distribution[$class] ?? 0),
            ];
        })->sortByDesc('total')->values();

        $maxClass = max(1, $classes->max('total'));

        return view('dashboard', compact(
            'total', 'real', 'today', 'recent', 'evaluation', 'mlStatus', 'classes', 'maxClass'
        ));
    }
}
