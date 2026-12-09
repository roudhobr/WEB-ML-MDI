# Layanan Model FER2013 XAI

Microservice Python (FastAPI) yang menjalankan model dari
`docs/Tugas_XAI_FER2013_DeepFace.ipynb`:

- **Backbone**: FaceNet pretrained dari library `deepface`
- **Classifier**: Dropout → Dense(256) → Dropout → Softmax(7)
- **XAI**: Grad-CAM + LIME
- **Pembanding**: `DeepFace.analyze` (model emosi bawaan DeepFace)

## Kebutuhan

- Python **3.11 / 3.12** 64-bit
- RAM minimal 8 GB (TensorFlow)
- GPU opsional (sangat disarankan untuk training)
- Port **8001** (Laravel memakai 8000)

## Instalasi

```powershell
cd ml
python -m venv .venv
.\.venv\Scripts\activate
pip install -r requirements.txt
```

## Menyiapkan artefak model

### Opsi A — latih ulang dari dataset

```powershell
python train_and_export.py --data-dir "D:\dataset\fer2013"
```

Tanpa `--data-dir`, dataset FER2013 diunduh otomatis via `kagglehub`
(butuh koneksi internet). Script menghasilkan:

```
ml/artifacts/fer_deepface_facenet_weights.h5
ml/artifacts/classes.json
ml/artifacts/metrics.json
ml/artifacts/plots/confusion_matrix.png
ml/artifacts/plots/training_curves.png
../storage/app/ml/metrics.json
```

### Opsi B — ekspor dari Google Colab

1. Jalankan notebook seperti biasa hingga cell evaluasi selesai.
2. Tambahkan satu cell baru, tempel isi `ml/colab_export.py`, jalankan.
3. Unduhan otomatis: `classes.json`, `metrics.json`, `fer_deepface_facenet_weights.h5`.
4. Letakkan file di:

```
classes.json                     -> ml/artifacts/classes.json
fer_deepface_facenet_weights.h5  -> ml/artifacts/
metrics.json                     -> storage/app/ml/metrics.json
```

Lalu sinkronkan metrik ke database:

```powershell
php artisan ml:sync-evaluation
```

## Menjalankan server

```powershell
cd ml
.\start.bat
# atau manual:
uvicorn server:app --host 127.0.0.1 --port 8001
```

Cek:

- Swagger UI: http://127.0.0.1:8001/docs
- Health: http://127.0.0.1:8001/health

Health yang sehat:

```json
{
  "status": "ok",
  "model_ready": true,
  "classes": ["angry", "disgust", "fear", "happy", "neutral", "sad", "surprise"]
}
```

## Endpoint

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/health` | Status server, versi TensorFlow/Keras, kesiapan model |
| POST | `/predict` | Multipart `image` → prediksi, probabilitas, Grad-CAM & LIME (base64) |
| POST | `/reload` | Muat ulang bobot tanpa restart server |

Contoh dengan curl:

```bash
curl -X POST http://127.0.0.1:8001/predict -F "image=@wajah.jpg"
```

## Variabel environment

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `LIME_SAMPLES` | `300` | Jumlah sampel LIME (lebih besar = lebih stabil, lebih lambat) |
| `DEEPFACE_COMPARE` | `1` | Set `0` untuk melewati perbandingan `DeepFace.analyze` |

## Troubleshooting

| Gejala | Solusi |
| --- | --- |
| `Keras 3 terdeteksi` | Pasang `tf-keras==2.16.0`, pastikan `TF_USE_LEGACY_KERAS=1` sebelum import TensorFlow |
| `Bobot model tidak ditemukan` | Salin `fer_deepface_facenet_weights.h5` ke `ml/artifacts/` |
| `Bobot tidak cocok dengan arsitektur` | Bobot harus dari arsitektur notebook (FaceNet + head yang sama), bukan model lain |
| Proses prediksi lambat | Wajar pada CPU (Grad-CAM + LIME). Turunkan `LIME_SAMPLES`, mis. `LIME_SAMPLES=150` |
| `ImportError: libGL.so.1` (Linux) | Pakai `opencv-python-headless` (sudah ada di requirements) |
| Port 8001 dipakai | Ubah port di `start.bat` dan `ML_SERVICE_URL` pada `.env` Laravel |

## Struktur

```
ml/
├─ server.py              # FastAPI: /health, /predict, /reload
├─ train_and_export.py    # training + ekspor bobot & metrik
├─ colab_export.py        # cell tambahan untuk Colab
├─ requirements.txt
├─ start.bat
└─ artifacts/
   ├─ classes.json
   └─ fer_deepface_facenet_weights.h5   (dihasilkan)
```
