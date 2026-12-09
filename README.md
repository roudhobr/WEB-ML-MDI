# FER2013 XAI — Laravel + Tailwind + DeepFace

Aplikasi web untuk memakai model dari notebook **Tugas_XAI_FER2013_DeepFace.ipynb**:
klasifikasi emosi wajah FER2013 dengan **DeepFace (FaceNet)**, dilengkapi penjelasan
**Grad-CAM** dan **LIME**, serta halaman evaluasi **confusion matrix, accuracy, F1-score**.

- **Framework**: Laravel 12
- **Styling**: Tailwind CSS 4 (Vite)
- **Database**: MySQL/MariaDB XAMPP (`fer_xai`)
- **Inference**: microservice Python FastAPI (`ml/`, port 8001)

## Fitur

| Halaman | Isi |
| --- | --- |
| Dashboard | Statistik prediksi, distribusi emosi, status model, prediksi terbaru |
| Deteksi Emosi | Upload/drag-drop gambar atau ambil foto dari webcam; hasil + probabilitas |
| Hasil Prediksi | Gambar input, wajah ter-crop, Grad-CAM, LIME, perbandingan DeepFace, metadata |
| Riwayat | Filter emosi/mesin/sumber, pagination, hapus data, bersihkan hasil simulasi |
| Evaluasi Model | Confusion matrix interaktif, accuracy, F1 macro/weighted, metrik per kelas, kurva training |
| Dokumentasi | Panduan instalasi, cara ekspor model, format `metrics.json`, troubleshooting |

Hasil prediksi dan metrik evaluasi disimpan di **MySQL**, sedangkan gambar disimpan di
`storage/app/public/predictions` dan disajikan lewat route `/media/{file}` (tanpa perlu
`storage:link`).

Jika layanan Python belum berjalan, aplikasi otomatis memakai **mode simulasi** agar
semua alur tetap bisa diuji. Hasil simulasi selalu ditandai jelas dan tidak mengklaim
sebagai keluaran model.

## Struktur Proyek

```
fer-xai/
├─ app/
│  ├─ Console/Commands/SyncEvaluation.php   # php artisan ml:sync-evaluation
│  ├─ Http/Controllers/
│  ├─ Models/Prediction.php, Evaluation.php
│  ├─ Services/MlService.php                # HTTP client + fallback simulasi
│  └─ Support/Emotion.php                   # label, emoji, warna 7 kelas
├─ database/migrations/                     # predictions, evaluations
├─ database/seeders/EvaluationSeeder.php
├─ docs/Tugas_XAI_FER2013_DeepFace.ipynb    # notebook asli
├─ ml/                                      # layanan model Python
├─ resources/css/app.css                    # Tailwind + komponen
├─ resources/js/app.js                      # upload, webcam, tab, copy
├─ resources/views/                         # Blade + Tailwind
├─ routes/web.php
├─ storage/app/ml/metrics.example.json      # metrik contoh (ditandai di UI)
└─ README.md
```

## Prasyarat

- PHP **8.2+** dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`
- Composer dan Node.js 20+
- XAMPP (MySQL/MariaDB)
- Python 3.11/3.12 untuk layanan model (opsional untuk mencoba mode simulasi)

## Instalasi

```bash
# 1. Database
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE fer_xai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 2. Dependensi
cd fer-xai
composer install
cp .env.example .env
php artisan key:generate

# 3. Konfigurasi database ada di .env:
#    DB_CONNECTION=mysql
#    DB_DATABASE=fer_xai
#    DB_USERNAME=root
#    DB_PASSWORD=

# 4. Migrasi + data contoh evaluasi
php artisan migrate --seed

# 5. Aset frontend
npm install
npm run build

# 6. Jalankan
php artisan serve
```

Buka **http://localhost:8000**.

> Proyek ini sudah dikonfigurasi untuk XAMPP dan sudah menjalankan migrasi + seeder.
> Jika memakai Apache XAMPP, arahkan DocumentRoot ke folder `fer-xai/public`.

### Menjalankan dengan Apache XAMPP (opsional)

Tambahkan VirtualHost, misalnya:

```apache
<VirtualHost *:80>
    DocumentRoot "D:/MDI WEB ML/fer-xai/public"
    ServerName fer-xai.local
    <Directory "D:/MDI WEB ML/fer-xai/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Lalu tambahkan `127.0.0.1 fer-xai.local` ke `C:\Windows\System32\drivers\etc\hosts`.

## Menghubungkan Model Asli

### 1. Siapkan layanan Python

```powershell
cd ml
.\start.bat
```

`start.bat` membuat virtual environment dan memasang dependensi pada run pertama
(TensorFlow 2.16 + tf-keras + DeepFace + FastAPI). Server berjalan di
`http://127.0.0.1:8001`.

### 2. Siapkan bobot & metrik

Opsi A — latih ulang:

```powershell
cd ml
python train_and_export.py --data-dir "D:\dataset\fer2013"
```

Opsi B — ekspor dari Google Colab: jalankan notebook sampai evaluasi, lalu tambahkan
cell dari `ml/colab_export.py`. Salin hasilnya:

```
classes.json                     -> ml/artifacts/classes.json
fer_deepface_facenet_weights.h5  -> ml/artifacts/
metrics.json                     -> storage/app/ml/metrics.json
```

### 3. Impor metrik ke database

```bash
php artisan ml:sync-evaluation
```

Halaman **Evaluasi Model** akan menampilkan data asli (bukan contoh), dan halaman
**Dashboard** membaca accuracy/F1 dari hasil sinkronisasi.

## Konfigurasi ML

`.env`:

```env
ML_SERVICE_URL=http://127.0.0.1:8001
ML_TIMEOUT=180
ML_FALLBACK=true
```

| Variabel | Arti |
| --- | --- |
| `ML_SERVICE_URL` | Alamat FastAPI |
| `ML_TIMEOUT` | Batas waktu prediksi + Grad-CAM + LIME (detik) |
| `ML_FALLBACK` | `true`: pakai simulasi bila layanan mati; `false`: tampilkan error |

## Database

Tabel `predictions`:

- `uuid`, `source` (upload/webcam), `engine` (deepface-facenet/simulasi)
- `original_file`, `face_file`, `gradcam_file`, `lime_file`
- `predicted_class`, `predicted_label`, `confidence`, `probabilities` (JSON)
- `deepface_label`, `latency_ms`, `note`, `ip`, timestamp

Tabel `evaluations`:

- `name`, `model`, `accuracy`, `f1_macro`, `f1_weighted`
- `classes`, `confusion_matrix`, `report`, `history` (JSON)
- `trained_at`, `is_example`, `is_active`

## Pengujian

```bash
php artisan test
```

Test memakai database `fer_xai_test` (MySQL) dan `Storage::fake`. Semua test lulus,
termasuk alur upload → simpan → halaman hasil → hapus.

## Troubleshooting

| Masalah | Solusi |
| --- | --- |
| `Vite manifest not found` | `npm install && npm run build` |
| `could not find driver` | Aktifkan `pdo_mysql` pada `C:\xampp\php\php.ini`, restart |
| Halaman menampilkan "Mode simulasi" | Jalankan `ml/start.bat`, pastikan `/health` mengembalikan `model_ready: true` |
| Prediksi sangat lambat | Wajar di CPU; turunkan `LIME_SAMPLES` atau gunakan GPU |
| `Bobot tidak cocok dengan arsitektur` | Gunakan bobot dari notebook/`train_and_export.py` yang sama |
| Kamera tidak bisa dibuka | Akses lewat `localhost`/HTTPS dan izinkan kamera di browser |
| Metrik masih bertanda "Data contoh" | Ekspor `metrics.json` lalu `php artisan ml:sync-evaluation` |

## Catatan Akademik

- Model dilatih pada FER2013 (35.887 gambar, 7 kelas) dengan pembagian
  80% train / 20% validation dari folder `train`, dan evaluasi pada folder `test`.
- Metrik contoh di dashboard **bukan** hasil model Anda; selalu tandai dan ganti dengan
  hasil `metrics.json` sebelum pengumpulan tugas.
- Referensi notebook: `docs/Tugas_XAI_FER2013_DeepFace.ipynb`.
