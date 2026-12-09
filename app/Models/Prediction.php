<?php

namespace App\Models;

use App\Support\Emotion;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Prediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'source',
        'engine',
        'original_file',
        'face_file',
        'gradcam_file',
        'lime_file',
        'predicted_class',
        'predicted_label',
        'confidence',
        'probabilities',
        'deepface_label',
        'latency_ms',
        'note',
        'ip',
    ];

    protected $casts = [
        'probabilities' => 'array',
        'confidence' => 'float',
        'latency_ms' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Prediction $prediction) {
            $prediction->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isSimulation(): bool
    {
        return $this->engine === 'simulasi';
    }

    public function emotionColor(): string
    {
        return Emotion::color($this->predicted_class);
    }

    /**
     * Probabilities terurut dari yang paling tinggi, selalu 7 kelas.
     */
    public function sortedProbabilities(): array
    {
        $probabilities = $this->probabilities ?: [];
        $result = [];

        foreach (Emotion::classes() as $class) {
            $result[$class] = (float) ($probabilities[$class] ?? 0);
        }

        arsort($result);

        return $result;
    }

    public function mediaUrl(?string $file): ?string
    {
        return $file ? route('media.show', ['file' => $file]) : null;
    }

    protected function predictedLabel(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ?: Emotion::label($this->predicted_class),
        );
    }
}
