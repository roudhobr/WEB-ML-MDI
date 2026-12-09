<?php

namespace App\Http\Controllers;

use App\Exceptions\MlServiceException;
use App\Models\Prediction;
use App\Services\MlService;
use App\Support\Emotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PredictController extends Controller
{
    public function create(MlService $ml)
    {
        return view('predict.create', [
            'mlStatus' => $ml->status(),
        ]);
    }

    public function store(Request $request, MlService $ml)
    {
        $request->validate([
            'image' => ['nullable', 'required_without:webcam_data', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
            'webcam_data' => ['nullable', 'required_without:image', 'string'],
        ], [
            'image.required_without' => 'Pilih gambar atau ambil foto dari kamera terlebih dahulu.',
            'image.image' => 'Berkas harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 8 MB.',
            'webcam_data.required_without' => 'Pilih gambar atau ambil foto dari kamera terlebih dahulu.',
        ]);

        try {
            [$absolutePath, $storedFile, $source] = $this->resolveImage($request);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['image' => $e->getMessage()])->withInput();
        }

        try {
            $result = $ml->predict($absolutePath);
        } catch (MlServiceException $e) {
            Storage::disk('public')->delete('predictions/'.$storedFile);

            return back()->withErrors(['image' => $e->getMessage()])->withInput();
        }

        $prediction = Prediction::create([
            'source' => $source,
            'engine' => $result['engine'],
            'original_file' => $storedFile,
            'predicted_class' => $result['predicted_class'],
            'predicted_label' => Emotion::label($result['predicted_class']),
            'confidence' => $result['confidence'],
            'probabilities' => $result['probabilities'],
            'deepface_label' => $result['deepface_label'],
            'latency_ms' => $result['latency_ms'],
            'note' => $result['note'],
            'ip' => $request->ip(),
        ]);

        $artifacts = [
            'face' => 'face_file',
            'gradcam' => 'gradcam_file',
            'lime' => 'lime_file',
        ];

        foreach ($artifacts as $key => $column) {
            if (! empty($result[$key])) {
                $filename = (string) Str::uuid().'.jpg';
                $binary = $this->decodeBase64($result[$key]);

                if ($binary !== null) {
                    Storage::disk('public')->put('predictions/'.$filename, $binary);
                    $prediction->{$column} = $filename;
                }
            }
        }

        $prediction->save();

        return redirect()
            ->route('predictions.show', $prediction)
            ->with('status', $prediction->isSimulation()
                ? 'Prediksi simulasi dibuat. Hubungkan layanan Python untuk hasil model asli.'
                : 'Prediksi berhasil dibuat.');
    }

    public function show(Prediction $prediction)
    {
        $probabilities = $prediction->sortedProbabilities();
        $maxProbability = max(0.0001, $probabilities ? max($probabilities) : 0);

        return view('predict.show', [
            'prediction' => $prediction,
            'probabilities' => $probabilities,
            'maxProbability' => $maxProbability,
        ]);
    }

    public function destroy(Prediction $prediction)
    {
        foreach (['original_file', 'face_file', 'gradcam_file', 'lime_file'] as $column) {
            if ($prediction->{$column}) {
                Storage::disk('public')->delete('predictions/'.$prediction->{$column});
            }
        }

        $prediction->delete();

        return redirect()
            ->route('history.index')
            ->with('status', 'Riwayat prediksi berhasil dihapus.');
    }

    /**
     * @return array{0: string, 1: string, 2: string} [absolute path, stored filename, source]
     */
    protected function resolveImage(Request $request): array
    {
        if ($request->filled('webcam_data')) {
            $data = (string) $request->input('webcam_data');

            if (! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $data, $match)) {
                throw new \RuntimeException('Data kamera tidak valid. Silakan ambil foto ulang.');
            }

            $binary = base64_decode(substr($data, strlen($match[0])), true);

            if ($binary === false || $binary === '') {
                throw new \RuntimeException('Gagal membaca hasil foto kamera.');
            }

            if (strlen($binary) > 8 * 1024 * 1024) {
                throw new \RuntimeException('Ukuran foto kamera melebihi 8 MB.');
            }

            $info = @getimagesizefromstring($binary);

            if ($info === false) {
                throw new \RuntimeException('Hasil foto kamera bukan gambar yang valid.');
            }

            $extension = match ($info[2]) {
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
                default => 'jpg',
            };

            $filename = (string) Str::uuid().'.'.$extension;
            Storage::disk('public')->put('predictions/'.$filename, $binary);

            return [
                Storage::disk('public')->path('predictions/'.$filename),
                $filename,
                'webcam',
            ];
        }

        $file = $request->file('image');

        if (! $file || ! $file->isValid()) {
            throw new \RuntimeException('Berkas gambar tidak dapat dibaca. Coba pilih ulang.');
        }

        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = $file->extension() ?: 'jpg';
        }

        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        $filename = (string) Str::uuid().'.'.$extension;

        Storage::disk('public')->putFileAs('predictions', $file, $filename);

        return [
            Storage::disk('public')->path('predictions/'.$filename),
            $filename,
            'upload',
        ];
    }

    protected function decodeBase64(string $value): ?string
    {
        if (str_contains($value, 'base64,')) {
            $value = substr($value, strpos($value, 'base64,') + 7);
        }

        $binary = base64_decode($value, true);

        return $binary === false || $binary === '' ? null : $binary;
    }
}
