@extends('layouts.app')

@section('title', 'Evaluasi Model')
@section('subtitle', 'Confusion matrix, accuracy, dan F1-score hasil pengujian pada data test FER2013')

@section('actions')
    <a href="{{ route('documentation') }}#metrik" class="btn-ghost hidden sm:inline-flex">Panduan Metrik</a>
@endsection

@section('content')
    @php
        $isExample = $evaluation?->is_example ?? false;
        $classes = $evaluation?->classes ?: config('ml.classes');
        $matrix = $evaluation?->matrix() ?? [];
        $testTotal = 0;
        foreach ($matrix as $row) {
            $testTotal += array_sum($row);
        }

        $history = $evaluation?->history ?? [];
        $accSeries = $history['accuracy'] ?? [];
        $valAccSeries = $history['val_accuracy'] ?? [];
        $lossSeries = $history['loss'] ?? [];
        $valLossSeries = $history['val_loss'] ?? [];
        $finetuneStart = $history['finetune_start'] ?? null;

        $linePoints = function (array $values, float $max): string {
            $count = count($values);
            if ($count < 2 || $max <= 0) {
                return '';
            }
            $width = 640;
            $height = 200;
            $pad = 14;
            $points = [];
            foreach (array_values($values) as $index => $value) {
                $x = $pad + ($index / ($count - 1)) * ($width - 2 * $pad);
                $y = $height - $pad - ((float) $value / $max) * ($height - 2 * $pad);
                $points[] = round($x, 1).','.round(max($pad, min($height - $pad, $y)), 1);
            }
            return implode(' ', $points);
        };

        $accMax = 1.0;
        $lossMax = max(0.0001, max(array_merge($lossSeries, $valLossSeries, [1.0])) * 1.05);
        $accPoints = $linePoints($accSeries, $accMax);
        $valAccPoints = $linePoints($valAccSeries, $accMax);
        $lossPoints = $linePoints($lossSeries, $lossMax);
        $valLossPoints = $linePoints($valLossSeries, $lossMax);
        $seriesCount = max(count($accSeries), count($lossSeries));
        $finetuneX = $finetuneStart !== null && $seriesCount > 1
            ? round(14 + ($finetuneStart / ($seriesCount - 1)) * (640 - 28), 1)
            : null;
    @endphp

    @if ($isExample)
        <div class="mb-6 flex flex-wrap items-start gap-3 rounded-2xl border border-amber-400/20 bg-amber-500/[0.08] px-4 py-3 text-sm text-amber-100">
            <span class="text-lg">⚠️</span>
            <div class="flex-1">
                <p class="font-semibold text-amber-200">Ini adalah data metrik contoh.</p>
                <p class="mt-1 text-xs leading-relaxed text-amber-100/70">
                    Metrik di bawah belum berasal dari notebook Anda. Jalankan <code class="rounded bg-black/20 px-1.5 py-0.5">ml/train_and_export.py</code>
                    (atau ekspor dari Colab), lalu sinkronkan dengan perintah di bawah agar angka asli tampil.
                </p>
            </div>
            <code class="rounded-lg bg-black/25 px-3 py-1.5 font-mono text-[11px] text-amber-200">php artisan ml:sync-evaluation</code>
        </div>
    @endif

    @if (! $evaluation)
        <div class="card card-pad">
            <div class="mx-auto max-w-xl py-8 text-center">
                <p class="text-4xl">📊</p>
                <h3 class="mt-4 text-lg font-bold text-white">Metrik evaluasi belum tersedia</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-400">
                    Jalankan notebook Tugas XAI FER2013 atau <code class="text-slate-300">ml/train_and_export.py</code> untuk menghasilkan
                    <code class="text-slate-300">metrics.json</code>, lalu impor ke database.
                </p>
                <div class="mt-5 rounded-xl border border-white/10 bg-slate-950/60 p-3 text-left">
                    <code class="font-mono text-xs text-indigo-200">php artisan ml:sync-evaluation</code>
                </div>
                <a href="{{ route('documentation') }}#metrik" class="btn-primary mt-5">Buka Dokumentasi</a>
            </div>
        </div>
    @else
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Accuracy" :value="number_format($evaluation->accuracy * 100, 2, ',', '.').'%'" hint="Akurasi pada test set" emoji="🎯" accent="#34d399" />
            <x-stat label="F1-Score Macro" :value="number_format($evaluation->f1_macro, 4, ',', '.')" hint="Rata-rata 7 kelas" emoji="📈" accent="#818cf8" />
            <x-stat label="F1-Score Weighted" :value="number_format($evaluation->f1_weighted, 4, ',', '.')" hint="Bobot jumlah sampel" emoji="⚖️" accent="#f472b6" />
            <x-stat label="Data Uji" :value="number_format($testTotal, 0, ',', '.')" hint="Gambar test FER2013" emoji="🧾" accent="#22d3ee" />
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-[1.5fr_1fr]">
            <div class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="section-title">Confusion Matrix</h3>
                        <p class="muted mt-1">Baris = label aktual, kolom = prediksi model.</p>
                    </div>
                    <span class="chip">{{ $evaluation->model }}</span>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[560px] border-separate border-spacing-1 text-center text-xs">
                        <thead>
                            <tr>
                                <th class="w-24 px-2 py-1 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Aktual ↓ / Prediksi →</th>
                                @foreach ($classes as $class)
                                    <th class="px-1 py-1 text-[10px] font-semibold text-slate-400">{{ \App\Support\Emotion::label($class) }}</th>
                                @endforeach
                                <th class="px-1 py-1 text-[10px] font-semibold text-slate-500">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($classes as $row => $actual)
                                <tr>
                                    <td class="whitespace-nowrap px-2 py-1 text-left text-[11px] font-semibold text-slate-300">
                                        {{ \App\Support\Emotion::emoji($actual) }} {{ \App\Support\Emotion::label($actual) }}
                                    </td>
                                    @foreach ($classes as $col => $predicted)
                                        @php
                                            $value = (int) ($matrix[$row][$col] ?? 0);
                                            $intensity = $evaluation->cellIntensity($row, $col);
                                            $background = $row === $col
                                                ? 'rgba(16, 185, 129, '.number_format(0.12 + $intensity * 0.6, 3, '.', '').')'
                                                : 'rgba(244, 63, 94, '.number_format($intensity * 0.45, 3, '.', '').')';
                                        @endphp
                                        <td class="rounded-md px-1 py-2 font-mono text-[11px] {{ $row === $col ? 'font-bold text-emerald-200' : 'text-slate-300' }}"
                                            style="background: {{ $background }}"
                                            title="{{ \App\Support\Emotion::label($actual) }} → {{ \App\Support\Emotion::label($predicted) }}: {{ $value }}">
                                            {{ $value }}
                                        </td>
                                    @endforeach
                                    <td class="rounded-md bg-white/[0.04] px-1 py-2 font-mono text-[11px] text-slate-400">{{ $evaluation->classRowTotal($row) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-400/70"></span> Prediksi benar</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-rose-400/50"></span> Kesalahan</span>
                    <span>Warna makin pekat = proporsi makin besar.</span>
                </div>
            </div>

            <div class="card card-pad">
                <h3 class="section-title">Metrik per Kelas</h3>
                <p class="muted mt-1">Precision, recall, dan F1 dari classification report.</p>

                <div class="mt-4 space-y-4">
                    @foreach ($classes as $class)
                        @php
                            $report = $evaluation->reportFor($class);
                            $f1 = (float) ($report['f1-score'] ?? 0);
                            $meta = \App\Support\Emotion::get($class);
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-1.5 font-semibold text-slate-200">
                                    {{ $meta['emoji'] }} {{ $meta['label'] }}
                                    <span class="text-[10px] font-normal text-slate-500">n={{ number_format((int) ($report['support'] ?? 0), 0, ',', '.') }}</span>
                                </span>
                                <span class="font-bold" style="color: {{ $meta['color'] }}">{{ number_format($f1, 3, ',', '.') }}</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-white/[0.06]">
                                <div class="h-full rounded-full" style="width: {{ max(1, $f1 * 100) }}%; background: {{ $meta['color'] }}"></div>
                            </div>
                            <div class="mt-1 flex justify-between text-[10px] text-slate-500">
                                <span>Precision {{ number_format((float) ($report['precision'] ?? 0), 3, ',', '.') }}</span>
                                <span>Recall {{ number_format((float) ($report['recall'] ?? 0), 3, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($accPoints || $lossPoints)
            <section class="mt-6 grid gap-6 lg:grid-cols-2">
                @foreach ([
                    ['title' => 'Kurva Accuracy', 'train' => $accPoints, 'val' => $valAccPoints, 'max' => $accMax, 'suffix' => '%', 'unit' => 100, 'color' => '#818cf8', 'valColor' => '#34d399'],
                    ['title' => 'Kurva Loss', 'train' => $lossPoints, 'val' => $valLossPoints, 'max' => $lossMax, 'suffix' => '', 'unit' => 1, 'color' => '#f472b6', 'valColor' => '#fbbf24'],
                ] as $chart)
                    <div class="card card-pad">
                        <div class="flex items-center justify-between">
                            <h3 class="section-title">{{ $chart['title'] }}</h3>
                            <div class="flex items-center gap-3 text-[10px] text-slate-400">
                                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-4 rounded-full" style="background: {{ $chart['color'] }}"></span>Train</span>
                                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-4 rounded-full" style="background: {{ $chart['valColor'] }}"></span>Validasi</span>
                            </div>
                        </div>

                        <div class="mt-4">
                            <svg viewBox="0 0 640 200" class="w-full" role="img" aria-label="{{ $chart['title'] }}">
                                @foreach ([0, 0.25, 0.5, 0.75, 1] as $tick)
                                    <line x1="14" y1="{{ 186 - $tick * 172 }}" x2="626" y2="{{ 186 - $tick * 172 }}" stroke="rgba(148,163,184,0.12)" stroke-width="1" />
                                @endforeach

                                @if ($finetuneX)
                                    <line x1="{{ $finetuneX }}" y1="14" x2="{{ $finetuneX }}" y2="186" stroke="rgba(148,163,184,0.4)" stroke-width="1" stroke-dasharray="4 4" />
                                @endif

                                @if ($chart['train'])
                                    <polyline fill="none" stroke="{{ $chart['color'] }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $chart['train'] }}" />
                                @endif
                                @if ($chart['val'])
                                    <polyline fill="none" stroke="{{ $chart['valColor'] }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $chart['val'] }}" />
                                @endif
                            </svg>
                            <div class="flex justify-between text-[10px] text-slate-500">
                                <span>Epoch 1</span>
                                @if ($finetuneStart)
                                    <span class="text-slate-400">Garis putus-putus = mulai fine-tuning</span>
                                @endif
                                <span>Epoch {{ $seriesCount }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <section class="card card-pad mt-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="section-title">Sumber &amp; Sinkronisasi Metrik</h3>
                    <p class="muted mt-1">Metrik dibaca dari artefak notebook dan disimpan ke database.</p>
                </div>
                <span class="chip {{ $isExample ? 'border-amber-400/25 bg-amber-500/10 text-amber-300' : 'border-emerald-400/25 bg-emerald-500/10 text-emerald-300' }}">
                    {{ $isExample ? 'Data contoh' : 'Data asli' }}
                </span>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-white/10 bg-slate-950/40 p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Model</p>
                    <p class="mt-1 text-sm font-semibold text-white">{{ $evaluation->name }}</p>
                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $evaluation->model }}</p>
                    <p class="mt-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dilatih</p>
                    <p class="mt-1 text-sm text-slate-300">{{ $evaluation->trained_at?->translatedFormat('d F Y · H:i') ?? '—' }}</p>
                </div>

                <div class="rounded-xl border border-white/10 bg-slate-950/40 p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Perintah sinkronisasi</p>
                    <div class="mt-2 flex items-center gap-2">
                        <code class="flex-1 overflow-x-auto whitespace-nowrap rounded-lg bg-black/30 px-3 py-2 font-mono text-[11px] text-indigo-200">php artisan ml:sync-evaluation</code>
                        <button type="button" data-copy="php artisan ml:sync-evaluation" class="btn-ghost px-2.5 py-1.5 text-[11px]">Copy</button>
                    </div>
                    <p class="mt-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Lokasi file metrik</p>
                    <p class="mt-1 break-all font-mono text-[11px] text-slate-400">{{ $metricsFile }}</p>
                </div>
            </div>

            <p class="mt-4 text-xs leading-relaxed text-slate-500">
                Notebook: <code class="text-slate-300">docs/Tugas_XAI_FER2013_DeepFace.ipynb</code> —
                evaluasi memakai test set FER2013 yang tidak dipakai saat training, sehingga metrik mencerminkan performa generalisasi model.
            </p>
        </section>
    @endif
@endsection
