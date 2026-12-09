@extends('layouts.app')

@section('title', 'Riwayat Prediksi')
@section('subtitle', 'Semua hasil deteksi emosi yang tersimpan di database')

@section('actions')
    <a href="{{ route('predict.create') }}" class="btn-primary hidden sm:inline-flex">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        Deteksi Baru
    </a>
@endsection

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <span class="chip">{{ number_format($total, 0, ',', '.') }} total prediksi</span>
        <span class="chip">{{ number_format($total - $simulated, 0, ',', '.') }} model asli</span>
        @if ($simulated > 0)
            <span class="chip border-amber-400/25 bg-amber-500/10 text-amber-300">{{ number_format($simulated, 0, ',', '.') }} simulasi</span>
        @endif
    </div>

    <section class="card mb-6 p-5 sm:p-6">
        <form method="GET" action="{{ route('history.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <div>
                <label for="emotion" class="label">Emosi</label>
                <select id="emotion" name="emotion" class="field">
                    <option value="">Semua emosi</option>
                    @foreach (\App\Support\Emotion::classes() as $class)
                        <option value="{{ $class }}" @selected(($filters['emotion'] ?? '') === $class)>
                            {{ \App\Support\Emotion::emoji($class) }} {{ \App\Support\Emotion::label($class) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="engine" class="label">Mesin</label>
                <select id="engine" name="engine" class="field">
                    <option value="">Semua mesin</option>
                    <option value="model" @selected(($filters['engine'] ?? '') === 'model')>Model DeepFace-FaceNet</option>
                    <option value="simulasi" @selected(($filters['engine'] ?? '') === 'simulasi')>Simulasi</option>
                </select>
            </div>
            <div>
                <label for="source" class="label">Sumber</label>
                <select id="source" name="source" class="field">
                    <option value="">Semua sumber</option>
                    <option value="upload" @selected(($filters['source'] ?? '') === 'upload')>Upload gambar</option>
                    <option value="webcam" @selected(($filters['source'] ?? '') === 'webcam')>Kamera</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary w-full sm:w-auto">Terapkan</button>
                <a href="{{ route('history.index') }}" class="btn-ghost">Reset</a>
            </div>
        </form>
    </section>

    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/5 px-5 py-4 sm:px-6">
            <div>
                <h3 class="section-title">Daftar Prediksi</h3>
                <p class="muted mt-1">Menampilkan {{ $predictions->firstItem() ?? 0 }}–{{ $predictions->lastItem() ?? 0 }} dari {{ $predictions->total() }} data.</p>
            </div>

            @if ($simulated > 0)
                <form action="{{ route('history.clear-simulations') }}" method="POST"
                      onsubmit="return confirm('Hapus semua riwayat simulasi? Tindakan ini tidak dapat dibatalkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-ghost text-amber-300">Hapus semua simulasi</button>
                </form>
            @endif
        </div>

        @if ($predictions->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="text-4xl">🗂️</p>
                <p class="mt-3 text-sm font-semibold text-white">Belum ada riwayat prediksi</p>
                <p class="mt-1 text-xs text-slate-400">Mulai deteksi emosi untuk mengisi riwayat.</p>
                <a href="{{ route('predict.create') }}" class="btn-primary mt-4">Deteksi Sekarang</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-left text-sm">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3 font-semibold sm:px-6">Gambar</th>
                            <th class="px-5 py-3 font-semibold">Emosi</th>
                            <th class="px-5 py-3 font-semibold">Keyakinan</th>
                            <th class="px-5 py-3 font-semibold">Sumber</th>
                            <th class="px-5 py-3 font-semibold">Mesin</th>
                            <th class="px-5 py-3 font-semibold">Waktu</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach ($predictions as $prediction)
                            <tr class="transition hover:bg-white/[0.03]">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('predictions.show', $prediction) }}" class="block">
                                        <img src="{{ $prediction->mediaUrl($prediction->original_file) }}" alt="Gambar {{ $prediction->predicted_label }}"
                                             class="h-12 w-12 rounded-lg border border-white/10 object-cover" loading="lazy">
                                    </a>
                                </td>
                                <td class="px-5 py-3">
                                    <x-emotion-badge :emotion="$prediction->predicted_class" :label="$prediction->predicted_label" />
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-white/10">
                                            <div class="h-full rounded-full" style="width: {{ $prediction->confidence * 100 }}%; background: {{ $prediction->emotionColor() }}"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-white">{{ number_format($prediction->confidence * 100, 1, ',', '.') }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-400 capitalize">{{ $prediction->source }}</td>
                                <td class="px-5 py-3">
                                    @if ($prediction->isSimulation())
                                        <span class="chip border-amber-400/20 bg-amber-500/10 text-amber-300">Simulasi</span>
                                    @else
                                        <span class="chip border-emerald-400/20 bg-emerald-500/10 text-emerald-300">FaceNet</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <p class="text-xs text-slate-300">{{ $prediction->created_at->translatedFormat('d M Y') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $prediction->created_at->format('H:i') }} · {{ $prediction->created_at->diffForHumans() }}</p>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('predictions.show', $prediction) }}" class="text-xs font-semibold text-indigo-300 hover:text-indigo-200">Detail</a>
                                        <form action="{{ route('predictions.destroy', $prediction) }}" method="POST"
                                              onsubmit="return confirm('Hapus prediksi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-300 hover:text-rose-200">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-white/5 px-5 py-4 sm:px-6">
                {{ $predictions->links() }}
            </div>
        @endif
    </section>
@endsection
