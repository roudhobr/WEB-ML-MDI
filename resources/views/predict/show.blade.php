@extends('layouts.app')

@section('title', 'Hasil Prediksi')
@section('subtitle', 'Analisis emosi beserta penjelasan Grad-CAM dan LIME')

@section('actions')
    <a href="{{ route('predict.create') }}" class="btn-primary hidden sm:inline-flex">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        Deteksi Lagi
    </a>
@endsection

@section('content')
    @php
        $meta = \App\Support\Emotion::get($prediction->predicted_class);
        $confidence = max(0, min(1, $prediction->confidence));
        $circumference = 2 * M_PI * 42;
        $offset = $circumference * (1 - $confidence);
        $isSimulation = $prediction->isSimulation();
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <x-emotion-badge :emotion="$prediction->predicted_class" :label="$prediction->predicted_label" />
            @if ($isSimulation)
                <span class="chip border-amber-400/25 bg-amber-500/10 text-amber-300">Mode simulasi</span>
            @else
                <span class="chip border-emerald-400/25 bg-emerald-500/10 text-emerald-300">DeepFace · FaceNet</span>
            @endif
            <span class="chip">{{ $prediction->source === 'webcam' ? 'Kamera' : 'Upload' }}</span>
            <span class="chip">{{ $prediction->created_at->translatedFormat('d M Y · H:i') }}</span>
        </div>

        <form action="{{ route('predictions.destroy', $prediction) }}" method="POST"
              onsubmit="return confirm('Hapus hasil prediksi ini beserta gambarnya?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-danger">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.166m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                Hapus
            </button>
        </form>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.65fr_1fr]">
        <section class="space-y-6">
            <div class="card card-pad">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="section-title">Visualisasi Prediksi &amp; Explainable AI</h3>
                    <span class="text-xs text-slate-500">Klik gambar untuk membuka ukuran penuh</span>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <figure class="overflow-hidden rounded-xl border border-white/10 bg-slate-950/40">
                        <a href="{{ $prediction->mediaUrl($prediction->original_file) }}" target="_blank" class="block aspect-square overflow-hidden bg-black">
                            <img src="{{ $prediction->mediaUrl($prediction->original_file) }}" alt="Gambar asli" class="h-full w-full object-contain">
                        </a>
                        <figcaption class="flex items-center justify-between px-3 py-2 text-xs">
                            <span class="font-semibold text-slate-300">Gambar input</span>
                            <span class="text-slate-500">Asli</span>
                        </figcaption>
                    </figure>

                    <figure class="overflow-hidden rounded-xl border border-white/10 bg-slate-950/40">
                        <div class="aspect-square overflow-hidden bg-black">
                            @if ($prediction->face_file)
                                <a href="{{ $prediction->mediaUrl($prediction->face_file) }}" target="_blank" class="block h-full w-full">
                                    <img src="{{ $prediction->mediaUrl($prediction->face_file) }}" alt="Wajah terdeteksi" class="h-full w-full object-contain">
                                </a>
                            @else
                                <img src="{{ $prediction->mediaUrl($prediction->original_file) }}" alt="Wajah terdeteksi" class="h-full w-full object-contain opacity-60">
                            @endif
                        </div>
                        <figcaption class="flex items-center justify-between px-3 py-2 text-xs">
                            <span class="font-semibold text-slate-300">Wajah (preprocessed)</span>
                            <span class="text-slate-500">160 × 160</span>
                        </figcaption>
                    </figure>

                    <figure class="overflow-hidden rounded-xl border border-white/10 bg-slate-950/40">
                        <div class="relative aspect-square overflow-hidden bg-black">
                            @if ($prediction->gradcam_file)
                                <a href="{{ $prediction->mediaUrl($prediction->gradcam_file) }}" target="_blank" class="block h-full w-full">
                                    <img src="{{ $prediction->mediaUrl($prediction->gradcam_file) }}" alt="Grad-CAM" class="h-full w-full object-contain">
                                </a>
                            @else
                                <img src="{{ $prediction->mediaUrl($prediction->original_file) }}" alt="Grad-CAM simulasi" class="h-full w-full object-contain opacity-70">
                                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_45%,rgba(239,68,68,0.55),rgba(250,204,21,0.35)_28%,rgba(59,130,246,0.18)_52%,transparent_70%)]"></div>
                                <span class="absolute left-3 top-3 rounded-full bg-night-950/80 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-300">Simulasi</span>
                            @endif
                        </div>
                        <figcaption class="flex items-center justify-between px-3 py-2 text-xs">
                            <span class="font-semibold text-slate-300">Grad-CAM</span>
                            <span class="text-slate-500">{{ $prediction->gradcam_file ? 'Feature map' : 'Tidak tersedia' }}</span>
                        </figcaption>
                    </figure>

                    <figure class="overflow-hidden rounded-xl border border-white/10 bg-slate-950/40">
                        <div class="relative aspect-square overflow-hidden bg-black">
                            @if ($prediction->lime_file)
                                <a href="{{ $prediction->mediaUrl($prediction->lime_file) }}" target="_blank" class="block h-full w-full">
                                    <img src="{{ $prediction->mediaUrl($prediction->lime_file) }}" alt="LIME" class="h-full w-full object-contain">
                                </a>
                            @else
                                <img src="{{ $prediction->mediaUrl($prediction->original_file) }}" alt="LIME simulasi" class="h-full w-full object-contain opacity-45">
                                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(90deg,transparent_0_18%,rgba(250,204,21,0.5)_18%_20%,transparent_20%_40%,rgba(250,204,21,0.5)_40%_42%,transparent_42%_70%,rgba(250,204,21,0.5)_70%_72%,transparent_72%)] bg-[length:100%_100%]"></div>
                                <span class="absolute left-3 top-3 rounded-full bg-night-950/80 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-300">Simulasi</span>
                            @endif
                        </div>
                        <figcaption class="flex items-center justify-between px-3 py-2 text-xs">
                            <span class="font-semibold text-slate-300">LIME</span>
                            <span class="text-slate-500">{{ $prediction->lime_file ? 'Superpixel' : 'Tidak tersedia' }}</span>
                        </figcaption>
                    </figure>
                </div>
            </div>

            <div class="card card-pad">
                <h3 class="section-title">Interpretasi</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="flex items-center gap-2 text-sm font-semibold text-rose-200">
                            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-rose-500/15 text-[11px] font-bold">1</span>
                            Grad-CAM
                        </p>
                        <p class="mt-2 text-xs leading-relaxed text-slate-400">
                            Area berwarna merah/kuning menunjukkan bagian wajah yang paling mendorong model memilih kelas
                            <strong class="text-slate-200">{{ $meta['label'] }}</strong>. Fokus pada mata, alis, dan mulut biasanya mengindikasikan keputusan yang wajar.
                        </p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="flex items-center gap-2 text-sm font-semibold text-amber-200">
                            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-amber-500/15 text-[11px] font-bold">2</span>
                            LIME
                        </p>
                        <p class="mt-2 text-xs leading-relaxed text-slate-400">
                            Garis kuning menandai superpixel yang mendukung prediksi. Jika area di luar wajah ikut tersorot, model mungkin mempelajari bias dataset.
                        </p>
                    </div>
                </div>

                @if ($prediction->note)
                    <div class="mt-4 rounded-xl border border-amber-400/20 bg-amber-500/[0.07] p-4 text-xs leading-relaxed text-amber-100/80">
                        {{ $prediction->note }}
                    </div>
                @endif
            </div>
        </section>

        <aside class="space-y-6">
            <section class="card card-pad text-center">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">Emosi terprediksi</p>

                <div class="relative mx-auto mt-4 h-36 w-36">
                    <svg class="h-36 w-36 -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="42" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="8" />
                        <circle cx="50" cy="50" r="42" fill="none" stroke="{{ $meta['color'] }}" stroke-width="8"
                                stroke-linecap="round" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-4xl">{{ $meta['emoji'] }}</span>
                        <span class="mt-1 text-2xl font-extrabold text-white">{{ number_format($confidence * 100, 1, ',', '.') }}%</span>
                    </div>
                </div>

                <p class="mt-3 text-2xl font-extrabold tracking-tight" style="color: {{ $meta['color'] }}">{{ $meta['label'] }}</p>
                <p class="mt-1 text-xs text-slate-400">Keyakinan model pada kelas ini</p>

                <div class="mt-5 grid grid-cols-2 gap-3 text-left">
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Sumber</p>
                        <p class="mt-1 text-sm font-semibold text-white">{{ $prediction->source === 'webcam' ? 'Kamera' : 'Upload' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Waktu proses</p>
                        <p class="mt-1 text-sm font-semibold text-white">{{ number_format($prediction->latency_ms ?? 0, 0, ',', '.') }} ms</p>
                    </div>
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">Probabilitas Tiap Kelas</h3>
                <div class="mt-4 space-y-3">
                    @foreach ($probabilities as $class => $probability)
                        @php
                            $item = \App\Support\Emotion::get($class);
                            $percent = $probability * 100;
                            $isTop = $class === $prediction->predicted_class;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-1.5 {{ $isTop ? 'font-bold text-white' : 'text-slate-400' }}">
                                    <span>{{ $item['emoji'] }}</span>
                                    {{ $item['label'] }}
                                    @if ($isTop)
                                        <span class="rounded bg-white/10 px-1 py-0.5 text-[9px] font-bold uppercase tracking-wide text-slate-300">top</span>
                                    @endif
                                </span>
                                <span class="{{ $isTop ? 'font-bold text-white' : 'text-slate-500' }}">{{ number_format($percent, 1, ',', '.') }}%</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-white/[0.06]">
                                <div class="h-full rounded-full transition-all duration-500" style="width: {{ max(1.5, $percent) }}%; background: {{ $item['color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">Perbandingan DeepFace</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-400">
                    Model emosi bawaan DeepFace dijalankan sebagai pembanding untuk gambar yang sama.
                </p>
                <div class="mt-3 flex items-center justify-between rounded-xl border border-white/10 bg-white/[0.02] p-3">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Model FER2013</p>
                        <p class="mt-1 text-sm font-bold text-white">{{ $meta['label'] }}</p>
                    </div>
                    <span class="text-xs text-slate-500">vs</span>
                    <div class="text-right">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">DeepFace bawaan</p>
                        <p class="mt-1 text-sm font-bold text-white">{{ $prediction->deepface_label ? \App\Support\Emotion::label($prediction->deepface_label) : '—' }}</p>
                    </div>
                </div>
                @if ($prediction->deepface_label)
                    <p class="mt-3 text-xs {{ $prediction->deepface_label === $prediction->predicted_class ? 'text-emerald-300' : 'text-amber-300' }}">
                        {{ $prediction->deepface_label === $prediction->predicted_class ? '✓ Kedua model sepakat.' : '! Kedua model memberi hasil berbeda.' }}
                    </p>
                @else
                    <p class="mt-3 text-xs text-slate-500">Perbandingan tidak tersedia pada mode simulasi.</p>
                @endif
            </section>

            <section class="card card-pad">
                <h3 class="section-title">Metadata</h3>
                <dl class="mt-3 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">ID</dt>
                        <dd class="truncate font-mono text-[11px] text-slate-300">{{ \Illuminate\Support\Str::limit($prediction->uuid, 18, '…') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Mesin</dt>
                        <dd class="font-semibold {{ $isSimulation ? 'text-amber-300' : 'text-emerald-300' }}">{{ $isSimulation ? 'Simulasi' : 'DeepFace-FaceNet' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">IP</dt>
                        <dd class="font-mono text-[11px] text-slate-300">{{ $prediction->ip ?: '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Dibuat</dt>
                        <dd class="text-slate-300">{{ $prediction->created_at->translatedFormat('d M Y H:i:s') }}</dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
