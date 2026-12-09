<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Support\Emotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Prediction::query()->latest();

        if ($request->filled('emotion') && in_array($request->emotion, Emotion::classes(), true)) {
            $query->where('predicted_class', $request->emotion);
        }

        if ($request->filled('engine')) {
            if ($request->engine === 'simulasi') {
                $query->where('engine', 'simulasi');
            } elseif ($request->engine === 'model') {
                $query->where('engine', '!=', 'simulasi');
            }
        }

        if ($request->filled('source') && in_array($request->source, ['upload', 'webcam'], true)) {
            $query->where('source', $request->source);
        }

        $predictions = $query->paginate(12)->withQueryString();

        return view('history.index', [
            'predictions' => $predictions,
            'total' => Prediction::count(),
            'simulated' => Prediction::where('engine', 'simulasi')->count(),
            'filters' => $request->only(['emotion', 'engine', 'source']),
        ]);
    }

    public function clearSimulations()
    {
        $predictions = Prediction::where('engine', 'simulasi')->get();
        $deleted = 0;

        foreach ($predictions as $prediction) {
            foreach (['original_file', 'face_file', 'gradcam_file', 'lime_file'] as $column) {
                if ($prediction->{$column}) {
                    Storage::disk('public')->delete('predictions/'.$prediction->{$column});
                }
            }

            $prediction->delete();
            $deleted++;
        }

        return redirect()
            ->route('history.index')
            ->with('status', "{$deleted} riwayat simulasi berhasil dihapus.");
    }
}
