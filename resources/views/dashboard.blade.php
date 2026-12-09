@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan sistem klasifikasi emosi wajah FER2013 dengan DeepFace-FaceNet')

@section('actions')
    <a href="{{ route('predict.create') }}" class="btn-primary hidden sm:inline-flex">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316ZM16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
        Deteksi Baru
    </a>
@endsection

@section('content')
    <section class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-indigo-600/20 via-violet-600/10 to-transparent p-6 sm:p-8">
        <div class="absolute -right-24 -top-24 h-64 w-64 rounded-full bg-fuchsia-500/20 blur-3xl"></div>
        <div class="relative grid gap-8 lg:grid-cols-[1.4fr_1fr] lg:items-center">
            <div>
                <span class="chip border-indigo-400/30 bg-indigo-500/10 text-indigo-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-300"></span>
                    Explainable AI · Grad-CAM &amp; LIME
                </span>
                <h2 class="mt-4 max-w-xl text-2xl font-extrabold leading-tight tracking-tight text-white sm:text-3xl">
                    Kenali emosi wajah, pahami alasan di balik prediksinya.
                </h2>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-slate-300">
                    Aplikasi ini memakai transfer learning <strong class="font-semibold text-white">DeepFace (FaceNet)</strong> yang dilatih pada
                    dataset FER2013. Setiap prediksi dilengkapi peta perhatian Grad-CAM dan penjelasan LIME sehingga hasil model dapat ditelusuri.
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('predict.create') }}" class="btn-primary">
                        Mulai Deteksi Emosi
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    </a>
                    <a href="{{ route('evaluation.index') }}" class="btn-ghost">Lihat Evaluasi Model</a>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xs">
                <div class="absolute inset-0 rounded-[2rem] bg-gradient-to-br from-indigo-400/20 to-fuchsia-400/10 blur-2xl"></div>
                <div class="relative rounded-[2rem] border border-white/10 bg-night-900/70 p-6 text-center shadow-2xl shadow-night-950/60">
                    <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500/30 to-fuchsia-500/20 text-5xl ring-1 ring-white/10">
                        😄
                    </div>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Emosi dominan</p>
                    <p class="mt-1 text-xl font-extrabold text-white">Senang · 92%</p>
                    <div class="mt-4 space-y-2 text-left">
                        @foreach ([['happy', 92, '#fbbf24'], ['neutral', 58, '#94a3b8'], ['surprise', 34, '#22d3ee']] as [$emoji, $value, $color])
                            <div class="flex items-center gap-2">
                                <span class="w-6 text-center text-sm">{{ \App\Support\Emotion::emoji($emoji === 'happy' ? 'happy' : $emoji) }}</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/10">
                                    <div class="h-full rounded-full" style="width: {{ $value }}%; background: {{ $color }}"></div>
                                </div>
                                <span class="w-8 text-right text-[10px] font-semibold text-slate-400">{{ $value }}%</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-4 text-[10px] uppercase tracking-[0.16em] text-slate-600">Contoh visual antarmuka</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Total Prediksi" :value="number_format($total, 0, ',', '.')" :hint="$today.' prediksi hari ini'" emoji="🗂️" accent="#818cf8" />
        <x-stat label="Prediksi Model Asli" :value="number_format($real, 0, ',', '.')" :hint="$total - $real.' hasil simulasi'" emoji="🧠" accent="#34d399" />
        <x-stat label="Akurasi Model" :value="$evaluation ? number_format($evaluation->accuracy * 100, 2, ',', '.').'%' : '—'" :hint="$evaluation ? ($evaluation->is_example ? 'Data contoh — jalankan notebook' : 'Dari metrics.json') : 'Belum ada metrik'" emoji="🎯" accent="#fbbf24" />
        <x-stat label="F1-Score Macro" :value="$evaluation ? number_format($evaluation->f1_macro, 3, ',', '.') : '—'" :hint="$evaluation ? 'F1 weighted '.number_format($evaluation->f1_weighted, 3, ',', '.') : 'Belum ada metrik'" emoji="📈" accent="#f472b6" />
    </section>

    <section class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card card-pad lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="section-title">Distribusi Emosi Terprediksi</h3>
                    <p class="muted mt-1">Akumulasi seluruh prediksi yang tersimpan di database.</p>
                </div>
                <a href="{{ route('history.index') }}" class="text-xs font-semibold text-indigo-300 hover:text-indigo-200">Lihat riwayat →</a>
            </div>

            <div class="mt-6 space-y-4">
                @forelse ($classes as $item)
                    <div class="flex items-center gap-3">
                        <span class="w-7 text-center text-lg">{{ $item['emoji'] }}</span>
                        <div class="w-20 shrink-0 text-xs font-semibold text-slate-300 sm:w-24">{{ $item['label'] }}</div>
                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-white/[0.06]">
                            <div class="h-full rounded-full transition-all" style="width: {{ max(2, round($item['total'] / $maxClass * 100)) }}%; background: linear-gradient(90deg, {{ $item['color'] }}cc, {{ $item['color'] }})"></div>
                        </div>
                        <span class="w-10 text-right text-xs font-bold text-white">{{ $item['total'] }}</span>
                    </div>
                @empty
                    <p class="muted">Belum ada data.</p>
                @endforelse

                @if ($total === 0)
                    <div class="mt-6 rounded-xl border border-dashed border-white/10 bg-white/[0.02] p-4 text-center">
                        <p class="text-sm text-slate-400">Belum ada prediksi. Mulai dengan mengunggah foto wajah atau mengambil gambar dari kamera.</p>
                        <a href="{{ route('predict.create') }}" class="btn-primary mt-3">Deteksi Sekarang</a>
                    </div>
                @endif
            </div>
        </div>

        <div class="card card-pad">
            <div class="flex items-center justify-between">
                <h3 class="section-title">Status Model</h3>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold
                    {{ $mlStatus['model_ready'] ? 'bg-emerald-500/10 text-emerald-300' : ($mlStatus['online'] ? 'bg-amber-500/10 text-amber-300' : 'bg-rose-500/10 text-rose-300') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $mlStatus['model_ready'] ? 'bg-emerald-400' : ($mlStatus['online'] ? 'bg-amber-400' : 'bg-rose-400') }}"></span>
                    {{ $mlStatus['model_ready'] ? 'Siap' : ($mlStatus['online'] ? 'Belum siap' : 'Offline') }}
                </span>
            </div>

            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-400">Arsitektur</dt>
                    <dd class="text-right font-semibold text-white">FaceNet + Dense(7)</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-400">Endpoint</dt>
                    <dd class="truncate text-right font-mono text-[11px] text-slate-300">{{ config('ml.service_url') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-400">Bobot model</dt>
                    <dd class="font-semibold {{ file_exists($mlStatus['weights'] ?? config('ml.weights_path')) ? 'text-emerald-300' : 'text-slate-400' }}">
                        {{ file_exists($mlStatus['weights'] ?? config('ml.weights_path')) ? 'Tersedia' : 'Belum ada' }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-400">Latensi cek</dt>
                    <dd class="font-semibold text-white">{{ $mlStatus['latency_ms'] }} ms</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-400">Kelas</dt>
                    <dd class="font-semibold text-white">{{ count($mlStatus['classes']) }} emosi</dd>
                </div>
            </dl>

            <div class="mt-5 rounded-xl border border-white/10 bg-slate-950/40 p-3 text-xs leading-relaxed text-slate-400">
                @if ($mlStatus['model_ready'])
                    Layanan Python aktif dan bobot model berhasil dimuat. Prediksi akan memakai model asli + Grad-CAM + LIME.
                @elseif ($mlStatus['online'])
                    Server Python aktif, tetapi bobot belum dimuat. Impor artefak dari notebook ke <code class="text-slate-300">ml/artifacts</code>.
                @else
                    Layanan Python belum berjalan, aplikasi memakai <strong class="text-amber-300">mode simulasi</strong> agar tetap dapat diuji.
                @endif
            </div>

            <a href="{{ route('documentation') }}#menjalankan" class="btn-ghost mt-4 w-full">Panduan Menjalankan</a>
        </div>
    </section>

    <section class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/5 px-5 py-4 sm:px-6">
            <div>
                <h3 class="section-title">Prediksi Terbaru</h3>
                <p class="muted mt-1">Enam hasil terakhir yang tersimpan.</p>
            </div>
            <a href="{{ route('history.index') }}" class="text-xs font-semibold text-indigo-300 hover:text-indigo-200">Semua riwayat →</a>
        </div>

        @if ($recent->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-3xl">🙂</p>
                <p class="mt-3 text-sm text-slate-400">Belum ada prediksi. Hasil deteksi akan muncul di sini.</p>
                <a href="{{ route('predict.create') }}" class="btn-primary mt-4">Deteksi Pertama</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3 font-semibold sm:px-6">Gambar</th>
                            <th class="px-5 py-3 font-semibold">Emosi</th>
                            <th class="px-5 py-3 font-semibold">Keyakinan</th>
                            <th class="px-5 py-3 font-semibold">Sumber</th>
                            <th class="px-5 py-3 font-semibold">Mesin</th>
                            <th class="px-5 py-3 font-semibold">Waktu</th>
                            <th class="px-5 py-3 sm:px-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach ($recent as $prediction)
                            <tr class="transition hover:bg-white/[0.03]">
                                <td class="px-5 py-3 sm:px-6">
                                    <img src="{{ $prediction->mediaUrl($prediction->original_file) }}" alt="Gambar {{ $prediction->predicted_label }}"
                                         class="h-11 w-11 rounded-lg border border-white/10 object-cover" loading="lazy">
                                </td>
                                <td class="px-5 py-3">
                                    <x-emotion-badge :emotion="$prediction->predicted_class" :label="$prediction->predicted_label" />
                                </td>
                                <td class="px-5 py-3 font-semibold text-white">{{ number_format($prediction->confidence * 100, 1, ',', '.') }}%</td>
                                <td class="px-5 py-3 text-slate-400 capitalize">{{ $prediction->source }}</td>
                                <td class="px-5 py-3">
                                    @if ($prediction->isSimulation())
                                        <span class="chip border-amber-400/20 bg-amber-500/10 text-amber-300">Simulasi</span>
                                    @else
                                        <span class="chip border-emerald-400/20 bg-emerald-500/10 text-emerald-300">FaceNet</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $prediction->created_at->diffForHumans() }}</td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <a href="{{ route('predictions.show', $prediction) }}" class="text-xs font-semibold text-indigo-300 hover:text-indigo-200">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
