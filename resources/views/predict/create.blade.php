@extends('layouts.app')

@section('title', 'Deteksi Emosi')
@section('subtitle', 'Unggah gambar atau ambil foto, lalu lihat prediksi beserta penjelasan visualnya')

@section('actions')
    <a href="{{ route('history.index') }}" class="btn-ghost hidden sm:inline-flex">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        Riwayat
    </a>
@endsection

@section('content')
    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="card card-pad">
            <form action="{{ route('predict.store') }}" method="POST" enctype="multipart/form-data" data-predict-form>
                @csrf

                <div class="mb-5 inline-flex rounded-xl border border-white/10 bg-white/[0.03] p-1">
                    <button type="button" data-tab="upload"
                            class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold text-white transition"
                            aria-selected="true">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 7.5 7.5 12M12 7.5V21" /></svg>
                        Upload Gambar
                    </button>
                    <button type="button" data-tab="camera"
                            class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-slate-400 transition hover:text-white"
                            aria-selected="false">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316ZM16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                        Kamera
                    </button>
                </div>

                <div data-panel="upload">
                    <label for="image" data-dropzone
                           class="group flex min-h-[320px] cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-white/15 bg-slate-950/30 p-6 text-center transition hover:border-indigo-400/50 hover:bg-indigo-500/5">
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                               class="sr-only" data-upload-input>

                        <div data-upload-placeholder class="flex flex-col items-center">
                            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-500/10 text-indigo-300 ring-1 ring-inset ring-indigo-400/20">
                                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3.75 3.75M12 9.75 8.25 13.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </span>
                            <p class="mt-4 text-sm font-semibold text-white">Tarik gambar ke sini atau klik untuk memilih</p>
                            <p class="mt-1 text-xs text-slate-400">JPG, PNG, atau WEBP · maksimal 8 MB</p>
                            <p class="mt-4 text-[11px] text-slate-500">Gunakan foto wajah yang jelas, frontal, dan hanya berisi satu wajah.</p>
                        </div>

                        <div class="w-full">
                            <img data-upload-preview src="" alt="Pratinjau gambar" class="mx-auto hidden max-h-72 w-auto rounded-xl border border-white/10 object-contain">
                        </div>

                        <div class="mt-4 flex items-center gap-3">
                            <span data-upload-name class="text-xs font-medium text-slate-400"></span>
                            <button type="button" data-upload-remove class="hidden text-xs font-semibold text-rose-300 hover:text-rose-200">Hapus</button>
                        </div>
                    </label>
                </div>

                <div data-panel="camera" class="hidden">
                    <div class="relative flex min-h-[320px] flex-col items-center justify-center overflow-hidden rounded-2xl border border-white/10 bg-slate-950/50 p-4">
                        <video data-camera-video class="hidden max-h-72 w-full rounded-xl bg-black object-cover" autoplay playsinline muted></video>
                        <img data-camera-shot src="" alt="Hasil foto kamera" class="hidden max-h-72 w-full rounded-xl border border-white/10 object-contain">
                        <canvas data-camera-canvas class="hidden"></canvas>

                        <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                            <button type="button" data-camera-start class="btn-primary">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316ZM16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                                Nyalakan Kamera
                            </button>
                            <button type="button" data-camera-capture class="btn-ghost hidden">Ambil Foto</button>
                            <button type="button" data-camera-retake class="btn-ghost hidden">Ambil Ulang</button>
                        </div>

                        <p class="mt-3 text-center text-[11px] text-slate-500">
                            Kamera memerlukan izin browser dan koneksi aman (localhost atau HTTPS).
                        </p>
                    </div>
                </div>

                <input type="hidden" name="webcam_data" value="" data-webcam-data>

                <div data-form-error class="mt-4 hidden rounded-xl border border-rose-400/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-200"></div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-xs text-slate-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                        Gambar hanya dipakai untuk prediksi dan disimpan sebagai riwayat lokal.
                    </p>
                    <button type="submit" data-submit-button class="btn-primary w-full sm:w-auto">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" /></svg>
                        Analisis Emosi
                    </button>
                </div>
            </form>
        </section>

        <div class="space-y-6">
            <section class="card card-pad">
                <h3 class="section-title">Cara Kerja</h3>
                <ol class="mt-4 space-y-4">
                    @foreach ([
                        ['1', 'Deteksi wajah', 'DeepFace mendeteksi wajah, lalu area wajah diubah ke grayscale 48×48 dan diskalakan ke 160×160.'],
                        ['2', 'Klasifikasi emosi', 'Backbone FaceNet mengekstrak embedding 128-d, dilanjutkan classifier head Dense(256) → Softmax(7).'],
                        ['3', 'Grad-CAM', 'Gradien kelas prediksi dipetakan kembali ke feature map konvolusi untuk melihat area wajah yang paling berpengaruh.'],
                        ['4', 'LIME', 'Superpixel gambar diacak untuk menemukan bagian yang mendukung kelas prediksi (batas kuning).'],
                    ] as [$step, $title, $description])
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-500/10 text-xs font-bold text-indigo-300 ring-1 ring-inset ring-indigo-400/20">{{ $step }}</span>
                            <div>
                                <p class="text-sm font-semibold text-white">{{ $title }}</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-400">{{ $description }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card card-pad">
                <div class="flex items-center justify-between">
                    <h3 class="section-title">Status Inferensi</h3>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold
                        {{ $mlStatus['model_ready'] ? 'bg-emerald-500/10 text-emerald-300' : ($mlStatus['online'] ? 'bg-amber-500/10 text-amber-300' : 'bg-rose-500/10 text-rose-300') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $mlStatus['model_ready'] ? 'bg-emerald-400' : ($mlStatus['online'] ? 'bg-amber-400' : 'bg-rose-400') }}"></span>
                        {{ $mlStatus['model_ready'] ? 'Siap' : ($mlStatus['online'] ? 'Belum siap' : 'Offline') }}
                    </span>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-slate-400">
                    @if ($mlStatus['model_ready'])
                        Layanan Python <span class="font-mono text-slate-300">{{ config('ml.service_url') }}</span> terhubung. Hasil akan memakai model DeepFace-FaceNet asli serta Grad-CAM dan LIME.
                    @elseif ($mlStatus['online'])
                        Server Python aktif tetapi bobot model belum dimuat. Hasil akan memakai mode simulasi hingga artefak model tersedia.
                    @else
                        Server Python belum berjalan. Aplikasi memakai <span class="font-semibold text-amber-300">mode simulasi</span>; lihat Dokumentasi untuk menjalankan layanan model.
                    @endif
                </p>
                <a href="{{ route('documentation') }}#menjalankan" class="btn-ghost mt-4 w-full">Buka Panduan</a>
            </section>

            <section class="rounded-2xl border border-amber-400/15 bg-amber-500/[0.06] p-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-amber-200">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 0 0 1.5-.189m-1.5.189a6.01 6.01 0 0 1-1.5-.189m3.75 7.478a12.06 12.06 0 0 1-4.5 0m3.75 2.383a14.406 14.406 0 0 1-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 1 0-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" /></svg>
                    Tips agar hasil akurat
                </h3>
                <ul class="mt-3 space-y-2 text-xs leading-relaxed text-amber-100/70">
                    <li>• Pastikan wajah terlihat jelas, tidak terhalang masker atau tangan.</li>
                    <li>• Hindari pencahayaan terlalu gelap atau kontras berlebihan.</li>
                    <li>• Gunakan satu wajah per gambar agar deteksi tidak ambigu.</li>
                    <li>• Ekspresi yang tegas lebih mudah dikenali daripada ekspresi campuran.</li>
                </ul>
            </section>
        </div>
    </div>

    <div data-loading-overlay class="fixed inset-0 z-[60] hidden items-center justify-center bg-night-950/85 px-6 backdrop-blur-sm">
        <div class="w-full max-w-sm rounded-2xl border border-white/10 bg-night-900 p-6 text-center shadow-2xl">
            <div class="mx-auto h-12 w-12 animate-spin rounded-full border-2 border-indigo-400/20 border-t-indigo-400"></div>
            <p class="mt-4 text-sm font-semibold text-white">Menganalisis emosi wajah…</p>
            <p class="mt-1 text-xs leading-relaxed text-slate-400">
                Model menghitung prediksi, Grad-CAM, dan LIME. Proses ini dapat memakan waktu beberapa detik hingga satu menit.
            </p>
        </div>
    </div>
@endsection
