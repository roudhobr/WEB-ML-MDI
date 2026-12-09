@extends('layouts.app')

@section('title', 'Dokumentasi')
@section('subtitle', 'Panduan menjalankan aplikasi, layanan model Python, dan sinkronisasi metrik')

@section('actions')
    <a href="{{ route('predict.create') }}" class="btn-primary hidden sm:inline-flex">Coba Deteksi</a>
@endsection

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1fr_320px]">
        <div class="space-y-6">
            <section class="card card-pad" id="ringkasan">
                <h3 class="section-title">Ringkasan Proyek</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-400">
                    Aplikasi Laravel ini membungkus model dari notebook <strong class="text-slate-200">Tugas_XAI_FER2013_DeepFace.ipynb</strong>
                    menjadi antarmuka web: unggah gambar atau ambil foto dari kamera, lihat prediksi emosi, probabilitas tiap kelas,
                    Grad-CAM, LIME, serta metrik evaluasi (confusion matrix, accuracy, F1-score).
                </p>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Dataset', 'FER2013', '35.887 gambar · 48×48 grayscale'],
                        ['Backbone', 'FaceNet', 'DeepFace pretrained · embedding 128-d'],
                        ['Classifier', 'Dense + Softmax', 'Dropout · Dense(256) · 7 kelas'],
                        ['XAI', 'Grad-CAM + LIME', 'Peta perhatian & superpixel'],
                    ] as [$label, $value, $hint])
                        <div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                            <p class="mt-1 text-sm font-bold text-white">{{ $value }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $hint }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 rounded-xl border border-white/10 bg-slate-950/40 p-4 text-xs leading-relaxed text-slate-400">
                    <p class="font-semibold text-slate-200">Alur data</p>
                    <p class="mt-2 font-mono text-[11px] text-slate-400">
                        Browser → Laravel (validasi &amp; simpan gambar) → FastAPI Python (DeepFace + FaceNet + Grad-CAM + LIME) → MariaDB (riwayat &amp; metrik) → Blade + Tailwind
                    </p>
                </div>
            </section>

            <section class="card card-pad" id="menjalankan">
                <h3 class="section-title">1 · Menjalankan Aplikasi Laravel</h3>
                <p class="muted mt-1">Prasyarat: PHP ≥ 8.2, Composer, Node.js, dan MySQL dari XAMPP.</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="label">Aktifkan MySQL XAMPP</p>
                        <p class="text-xs text-slate-400">Buka XAMPP Control Panel → Start <strong class="text-slate-200">MySQL</strong>. Database <code class="text-slate-300">fer_xai</code> sudah dibuat otomatis oleh installer; jika belum:</p>
                        <div class="mt-2 flex items-center gap-2">
                            <code class="flex-1 overflow-x-auto whitespace-nowrap rounded-lg bg-black/30 px-3 py-2 font-mono text-[11px] text-indigo-200">C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE fer_xai"</code>
                            <button type="button" data-copy='C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE fer_xai"' class="btn-ghost px-2.5 py-1.5 text-[11px]">Copy</button>
                        </div>
                    </div>

                    <div>
                        <p class="label">Instalasi &amp; migrasi</p>
                        <pre class="overflow-x-auto rounded-xl border border-white/10 bg-slate-950/60 p-3 font-mono text-[11px] leading-relaxed text-slate-300">composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build</pre>
                    </div>

                    <div>
                        <p class="label">Jalankan server</p>
                        <pre class="overflow-x-auto rounded-xl border border-white/10 bg-slate-950/60 p-3 font-mono text-[11px] leading-relaxed text-slate-300">php artisan serve</pre>
                        <p class="mt-2 text-xs text-slate-400">Buka <span class="font-mono text-indigo-300">http://localhost:8000</span>. Alternatif XAMPP: arahkan Apache ke folder <code class="text-slate-300">fer-xai/public</code>.</p>
                    </div>
                </div>
            </section>

            <section class="card card-pad" id="model">
                <h3 class="section-title">2 · Menjalankan Layanan Model Python</h3>
                <p class="muted mt-1">Model DeepFace-FaceNet dijalankan oleh FastAPI pada port 8001. Gunakan Python 3.11 atau 3.12 (64-bit).</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="label">Instalasi dependensi</p>
                        <pre class="overflow-x-auto rounded-xl border border-white/10 bg-slate-950/60 p-3 font-mono text-[11px] leading-relaxed text-slate-300">cd ml
python -m venv .venv
.\.venv\Scripts\activate
pip install -r requirements.txt</pre>
                        <p class="mt-2 text-xs text-slate-500">Di Linux/macOS: <code class="text-slate-300">source .venv/bin/activate</code>.</p>
                    </div>

                    <div>
                        <p class="label">Siapkan bobot &amp; metrik</p>
                        <p class="text-xs leading-relaxed text-slate-400">
                            Ada dua cara: latih ulang lewat <code class="text-slate-300">train_and_export.py</code> (butuh dataset, disarankan GPU),
                            atau ekspor artefak dari notebook Colab memakai skrip <code class="text-slate-300">ml/colab_export.py</code>.
                        </p>
                        <pre class="overflow-x-auto rounded-xl border border-white/10 bg-slate-950/60 p-3 font-mono text-[11px] leading-relaxed text-slate-300"># opsi A: latih + ekspor (GPU disarankan)
python train_and_export.py --data-dir "D:\dataset\fer2013"

# hasilkan file:
#   ml/artifacts/fer_deepface_facenet.weights.h5
#   ml/artifacts/classes.json
#   storage/app/ml/metrics.json</pre>
                    </div>

                    <div>
                        <p class="label">Jalankan server inferensi</p>
                        <pre class="overflow-x-auto rounded-xl border border-white/10 bg-slate-950/60 p-3 font-mono text-[11px] leading-relaxed text-slate-300">uvicorn server:app --host 127.0.0.1 --port 8001
# atau di Windows: .\start.bat</pre>
                        <p class="mt-2 text-xs text-slate-400">Buka <span class="font-mono text-indigo-300">http://127.0.0.1:8001/docs</span> untuk Swagger UI. Cek status di <span class="font-mono text-indigo-300">/health</span>.</p>
                    </div>

                    <div>
                        <p class="label">Sinkronkan metrik ke database</p>
                        <div class="flex items-center gap-2">
                            <code class="flex-1 overflow-x-auto whitespace-nowrap rounded-lg bg-black/30 px-3 py-2 font-mono text-[11px] text-indigo-200">php artisan ml:sync-evaluation</code>
                            <button type="button" data-copy="php artisan ml:sync-evaluation" class="btn-ghost px-2.5 py-1.5 text-[11px]">Copy</button>
                        </div>
                    </div>
                </div>

                <div class="mt-5 rounded-xl border border-white/10 bg-white/[0.02] p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Lokasi artefak saat ini</p>
                    <dl class="mt-2 space-y-1.5 font-mono text-[11px]">
                        <div class="flex flex-wrap justify-between gap-2">
                            <dt class="text-slate-500">Bobot</dt>
                            <dd class="break-all {{ file_exists($weightsFile) ? 'text-emerald-300' : 'text-slate-400' }}">{{ $weightsFile }} {{ file_exists($weightsFile) ? '✓' : '(belum ada)' }}</dd>
                        </div>
                        <div class="flex flex-wrap justify-between gap-2">
                            <dt class="text-slate-500">Metrik</dt>
                            <dd class="break-all {{ file_exists($metricsFile) ? 'text-emerald-300' : 'text-slate-400' }}">{{ $metricsFile }} {{ file_exists($metricsFile) ? '✓' : '(belum ada)' }}</dd>
                        </div>
                        <div class="flex flex-wrap justify-between gap-2">
                            <dt class="text-slate-500">Notebook</dt>
                            <dd class="break-all {{ file_exists($notebookFile) ? 'text-emerald-300' : 'text-slate-400' }}">{{ $notebookFile }} {{ file_exists($notebookFile) ? '✓' : '(belum ada)' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card card-pad" id="metrik">
                <h3 class="section-title">3 · Cara Metrik Dihasilkan</h3>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="text-sm font-semibold text-white">Evaluasi</p>
                        <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-400">
                            <li>• Split 80% train / 20% validation dari folder <code class="text-slate-300">train</code>.</li>
                            <li>• Folder <code class="text-slate-300">test</code> (7.178 gambar) hanya dipakai untuk evaluasi akhir.</li>
                            <li>• Metrik: accuracy, F1 macro, F1 weighted, classification report, confusion matrix.</li>
                            <li>• Class weight diterapkan karena kelas <em>disgust</em> sangat sedikit.</li>
                        </ul>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="text-sm font-semibold text-white">Explainable AI</p>
                        <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-400">
                            <li>• Grad-CAM memakai gradien kelas terhadap feature map konvolusi terakhir.</li>
                            <li>• LIME mengacak superpixel dan mengukur pengaruhnya terhadap prediksi.</li>
                            <li>• Keduanya dihitung di layanan Python lalu dikirim sebagai gambar ke Laravel.</li>
                        </ul>
                    </div>
                </div>

                <div class="mt-4">
                    <p class="label">Format metrics.json</p>
                    <pre class="overflow-x-auto rounded-xl border border-white/10 bg-slate-950/60 p-3 font-mono text-[11px] leading-relaxed text-slate-300">{
  "name": "FER2013 DeepFace-FaceNet",
  "model": "FER_DeepFace_Facenet",
  "classes": ["angry", "disgust", "fear", "happy", "neutral", "sad", "surprise"],
  "accuracy": 0.6731,
  "f1_macro": 0.6430,
  "f1_weighted": 0.6715,
  "confusion_matrix": [[...], ...],
  "report": { "angry": { "precision": 0.65, "recall": 0.60, "f1-score": 0.62, "support": 958 } },
  "history": { "accuracy": [...], "val_accuracy": [...], "loss": [...], "val_loss": [...], "finetune_start": 6 },
  "trained_at": "2026-12-08T20:15:00+07:00"
}</pre>
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">4 · API Layanan Model</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead>
                            <tr class="text-[10px] uppercase tracking-wider text-slate-500">
                                <th class="px-3 py-2 font-semibold">Metode</th>
                                <th class="px-3 py-2 font-semibold">Endpoint</th>
                                <th class="px-3 py-2 font-semibold">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <tr>
                                <td class="px-3 py-2 font-mono text-emerald-300">GET</td>
                                <td class="px-3 py-2 font-mono text-slate-300">/health</td>
                                <td class="px-3 py-2 text-slate-400">Status server, versi TensorFlow/Keras, kesiapan model &amp; bobot.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-indigo-300">POST</td>
                                <td class="px-3 py-2 font-mono text-slate-300">/predict</td>
                                <td class="px-3 py-2 text-slate-400">Multipart <code>image</code> → JSON prediksi, probabilitas, base64 Grad-CAM/LIME, pembanding DeepFace.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">5 · Troubleshooting</h3>
                <div class="mt-3 space-y-3">
                    @foreach ([
                        ['Layanan offline / mode simulasi', 'Jalankan server Python di folder ml (start.bat) lalu muat ulang halaman. Pastikan port 8001 tidak dipakai aplikasi lain.'],
                        ['Vite manifest not found', 'Jalankan npm install && npm run build, atau npm run dev saat pengembangan.'],
                        ['could not find driver (MySQL)', 'Aktifkan ekstensi pdo_mysql di C:\\xampp\\php\\php.ini lalu restart Apache/terminal.'],
                        ['Bobot model tidak termuat', 'Pastikan file ml/artifacts/fer_deepface_facenet.weights.h5 berasal dari arsitektur yang sama (FaceNet DeepFace + head FER2013).'],
                        ['Kamera tidak dapat diakses', 'Gunakan http://localhost atau HTTPS; browser memblokir kamera pada origin tidak aman.'],
                        ['TensorFlow/Keras tidak kompatibel', 'Gunakan TensorFlow 2.16.x + tf-keras 2.16.x sesuai requirements.txt, dan set TF_USE_LEGACY_KERAS=1.'],
                    ] as [$title, $description])
                        <details class="group rounded-xl border border-white/10 bg-white/[0.02] p-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-semibold text-slate-200">
                                {{ $title }}
                                <svg class="h-4 w-4 text-slate-500 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </summary>
                            <p class="mt-2 text-xs leading-relaxed text-slate-400">{{ $description }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card card-pad">
                <h3 class="section-title">Status Saat Ini</h3>
                <div class="mt-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Server Python</span>
                        <span class="inline-flex items-center gap-1.5 font-semibold {{ $mlStatus['online'] ? 'text-emerald-300' : 'text-rose-300' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $mlStatus['online'] ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>
                            {{ $mlStatus['online'] ? 'Online' : 'Offline' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Model siap</span>
                        <span class="font-semibold {{ $mlStatus['model_ready'] ? 'text-emerald-300' : 'text-amber-300' }}">{{ $mlStatus['model_ready'] ? 'Ya' : 'Belum' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">TensorFlow</span>
                        <span class="font-mono text-slate-300">{{ $mlStatus['tensorflow'] ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Keras</span>
                        <span class="font-mono text-slate-300">{{ $mlStatus['keras'] ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Bobot</span>
                        <span class="font-semibold {{ file_exists($weightsFile) ? 'text-emerald-300' : 'text-slate-400' }}">{{ file_exists($weightsFile) ? 'Tersedia' : 'Belum ada' }}</span>
                    </div>
                </div>
                @if ($mlStatus['message'])
                    <p class="mt-3 rounded-lg bg-black/20 p-2 font-mono text-[10px] leading-relaxed text-slate-500">{{ \Illuminate\Support\Str::limit($mlStatus['message'], 160) }}</p>
                @endif
            </section>

            <section class="card card-pad">
                <h3 class="section-title">Struktur Penting</h3>
                <pre class="mt-3 overflow-x-auto rounded-xl bg-black/25 p-3 font-mono text-[10px] leading-relaxed text-slate-400">fer-xai/
├─ app/
│  ├─ Http/Controllers/
│  ├─ Models/
│  ├─ Services/MlService.php
│  └─ Support/Emotion.php
├─ database/
│  ├─ migrations/
│  └─ seeders/
├─ docs/
│  └─ Tugas_XAI_FER2013_DeepFace.ipynb
├─ ml/
│  ├─ server.py
│  ├─ train_and_export.py
│  ├─ colab_export.py
│  ├─ requirements.txt
│  ├─ start.bat
│  └─ artifacts/
├─ resources/views/
└─ routes/web.php</pre>
            </section>

            <section class="rounded-2xl border border-indigo-400/20 bg-indigo-500/10 p-5">
                <p class="text-sm font-semibold text-indigo-100">Butuh hasil cepat?</p>
                <p class="mt-1 text-xs leading-relaxed text-indigo-100/70">
                    Aplikasi tetap berjalan dengan mode simulasi saat layanan Python belum siap, sehingga alur CRUD, riwayat, dan tampilan dapat diuji lebih dulu.
                </p>
                <a href="{{ route('predict.create') }}" class="btn-primary mt-4 w-full">Mulai Deteksi</a>
            </section>
        </aside>
    </div>
@endsection
