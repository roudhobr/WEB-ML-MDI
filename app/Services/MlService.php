<?php

namespace App\Services;

use App\Exceptions\MlServiceException;
use App\Support\Emotion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MlService
{
    /**
     * Cek status layanan Python (di-cache sebentar agar layout tidak lambat).
     */
    public function status(bool $fresh = false): array
    {
        $key = 'ml.health.'.md5(config('ml.service_url'));

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addSeconds(20), fn () => $this->fetchHealth());
    }

    protected function fetchHealth(): array
    {
        $start = microtime(true);

        try {
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->acceptJson()
                ->get(config('ml.service_url').'/health');

            if (! $response->successful()) {
                return $this->offlineStatus(
                    'Layanan Python merespons dengan status '.$response->status().'.',
                    $start
                );
            }

            $data = $response->json();

            return [
                'online' => true,
                'model_ready' => (bool) ($data['model_ready'] ?? false),
                'classes' => $data['classes'] ?? Emotion::classes(),
                'tensorflow' => $data['tensorflow'] ?? null,
                'keras' => $data['keras'] ?? null,
                'deepface' => $data['deepface'] ?? null,
                'weights' => $data['weights'] ?? null,
                'message' => $data['message'] ?? null,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
            ];
        } catch (Throwable $e) {
            return $this->offlineStatus($e->getMessage(), $start);
        }
    }

    protected function offlineStatus(string $message, float $start): array
    {
        return [
            'online' => false,
            'model_ready' => false,
            'classes' => Emotion::classes(),
            'tensorflow' => null,
            'keras' => null,
            'deepface' => null,
            'weights' => null,
            'message' => $message,
            'latency_ms' => (int) round((microtime(true) - $start) * 1000),
        ];
    }

    /**
     * Kirim gambar ke microservice Python. Jika gagal dan fallback aktif,
     * hasil simulasi dikembalikan (ditandai engine = "simulasi").
     *
     * @return array{
     *     predicted_class: string,
     *     confidence: float,
     *     probabilities: array<string, float>,
     *     face: ?string, gradcam: ?string, lime: ?string,
     *     deepface_label: ?string, engine: string,
     *     latency_ms: int, note: ?string
     * }
     */
    public function predict(string $absolutePath): array
    {
        $startedAt = microtime(true);

        try {
            $contents = file_get_contents($absolutePath);

            $response = Http::connectTimeout(3)
                ->timeout(config('ml.timeout'))
                ->acceptJson()
                ->attach('image', $contents, basename($absolutePath), [
                    'Content-Type' => $this->mimeType($absolutePath),
                ])
                ->post(config('ml.service_url').'/predict');

            if ($response->status() === 503) {
                throw MlServiceException::unavailable(
                    $response->json('detail') ?: 'Model Python belum siap.'
                );
            }

            if (! $response->successful()) {
                throw MlServiceException::unavailable(
                    'Layanan Python gagal memproses gambar (HTTP '.$response->status().').'
                );
            }

            $data = $response->json();

            if (! is_array($data) || empty($data['predicted_class'])) {
                throw MlServiceException::unavailable('Respons layanan Python tidak valid.');
            }

            $probabilities = $this->normalizeProbabilities($data['probabilities'] ?? []);
            $predicted = $this->normalizeClass($data['predicted_class']);
            arsort($probabilities);

            return [
                'predicted_class' => $predicted,
                'confidence' => (float) ($data['confidence'] ?? ($probabilities[$predicted] ?? 0)),
                'probabilities' => $probabilities,
                'face' => $data['face'] ?? null,
                'gradcam' => $data['gradcam'] ?? null,
                'lime' => $data['lime'] ?? null,
                'deepface_label' => isset($data['deepface_label'])
                    ? $this->normalizeClass($data['deepface_label'])
                    : null,
                'engine' => (string) ($data['engine'] ?? 'deepface-facenet'),
                'latency_ms' => (int) ($data['latency_ms'] ?? round((microtime(true) - $startedAt) * 1000)),
                'note' => $data['note'] ?? null,
            ];
        } catch (Throwable $e) {
            Log::warning('Prediksi ML gagal, memakai fallback simulasi.', ['error' => $e->getMessage()]);

            if (! config('ml.fallback')) {
                throw $e instanceof MlServiceException
                    ? $e
                    : MlServiceException::unavailable('Layanan model Python tidak dapat dihubungi: '.$e->getMessage());
            }

            return $this->simulate($absolutePath, $startedAt);
        }
    }

    /**
     * Hasil simulasi deterministik (bukan model asli). Dipakai hanya agar
     * aplikasi tetap bisa diuji sebelum artefak model tersedia.
     */
    public function simulate(string $absolutePath, ?float $startedAt = null): array
    {
        $startedAt ??= microtime(true);
        $hash = @md5_file($absolutePath) ?: md5($absolutePath);
        mt_srand((int) hexdec(substr($hash, 0, 8)));

        $classes = Emotion::classes();
        $weights = [];

        foreach ($classes as $class) {
            // Distribusi acak 0.05 - 1.0, dengan satu kelas menonjol.
            $weights[$class] = 0.05 + (mt_rand(0, 1000) / 1000) * 0.95;
        }

        $winner = $classes[mt_rand(0, count($classes) - 1)];
        $weights[$winner] += 1.6;
        $total = array_sum($weights);

        $probabilities = [];
        foreach ($weights as $class => $weight) {
            $probabilities[$class] = round($weight / $total, 4);
        }

        arsort($probabilities);
        $predicted = array_key_first($probabilities);

        return [
            'predicted_class' => $predicted,
            'confidence' => (float) $probabilities[$predicted],
            'probabilities' => $probabilities,
            'face' => null,
            'gradcam' => null,
            'lime' => null,
            'deepface_label' => null,
            'engine' => 'simulasi',
            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'note' => 'Mode simulasi: layanan model Python belum terhubung atau bobot model belum diekspor. '
                .'Jalankan microservice di folder ml/ untuk prediksi asli (DeepFace-FaceNet + Grad-CAM + LIME).',
        ];
    }

    protected function normalizeProbabilities(array $probabilities): array
    {
        $result = [];

        foreach (Emotion::classes() as $class) {
            $value = $probabilities[$class] ?? 0;
            $result[$class] = max(0.0, min(1.0, (float) $value));
        }

        $sum = array_sum($result);

        if ($sum > 0) {
            foreach ($result as $class => $value) {
                $result[$class] = round($value / $sum, 4);
            }
        }

        return $result;
    }

    protected function normalizeClass(string $class): string
    {
        $class = strtolower(trim($class));

        return in_array($class, Emotion::classes(), true) ? $class : $class;
    }

    protected function mimeType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
