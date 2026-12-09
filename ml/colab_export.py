"""
Tempel isi file ini sebagai satu cell BARU di notebook Colab, lalu jalankan
setelah cell evaluasi (bagian 4) dan training selesai.

Cell ini akan membuat:
    classes.json
    metrics.json
    fer_deepface_facenet_weights.h5

lalu mengunduhnya otomatis (jika di Colab). Letakkan hasilnya di:
    fer-xai/ml/artifacts/classes.json
    fer-xai/ml/artifacts/fer_deepface_facenet_weights.h5
    fer-xai/storage/app/ml/metrics.json
    (metrics.json juga boleh disalin ke ml/artifacts/)

Setelah itu jalankan di Laravel:
    php artisan ml:sync-evaluation
"""

import json
from datetime import datetime

import numpy as np
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix, f1_score

assert "model" in globals(), "Jalankan cell training dan evaluasi terlebih dahulu."
assert "y_true" in globals() and "y_pred" in globals(), "Variabel y_true/y_pred tidak ditemukan."
assert "class_names" in globals(), "Variabel class_names tidak ditemukan."

accuracy = float(accuracy_score(y_true, y_pred))
f1_macro = float(f1_score(y_true, y_pred, average="macro"))
f1_weighted = float(f1_score(y_true, y_pred, average="weighted"))

report = classification_report(
    y_true, y_pred, target_names=class_names, output_dict=True, zero_division=0
)
matrix = confusion_matrix(y_true, y_pred).tolist()

history = {}
for key in ["accuracy", "val_accuracy", "loss", "val_loss"]:
    values = []
    for hist_name in ("hist1", "hist2"):
        hist = globals().get(hist_name)
        if hist is not None and key in hist.history:
            values.extend(float(v) for v in hist.history[key])
    history[key] = values

finetune_start = 0
if "hist1" in globals() and hist1 is not None:
    finetune_start = len(hist1.history.get("accuracy", []))
history["finetune_start"] = finetune_start

metrics = {
    "name": "FER2013 DeepFace-FaceNet",
    "model": "FER_DeepFace_Facenet",
    "classes": list(class_names),
    "accuracy": round(accuracy, 4),
    "f1_macro": round(f1_macro, 4),
    "f1_weighted": round(f1_weighted, 4),
    "confusion_matrix": matrix,
    "report": report,
    "history": history,
    "trained_at": datetime.now().astimezone().isoformat(timespec="seconds"),
    "test_samples": int(len(y_true)),
}

with open("classes.json", "w", encoding="utf-8") as handle:
    json.dump(list(class_names), handle, indent=2)

with open("metrics.json", "w", encoding="utf-8") as handle:
    json.dump(metrics, handle, indent=2, ensure_ascii=False, default=float)

model.save_weights("fer_deepface_facenet_weights.h5")

print("Selesai membuat classes.json, metrics.json, dan bobot model.")
print(f"Accuracy: {accuracy * 100:.2f}% | F1 macro: {f1_macro:.4f} | F1 weighted: {f1_weighted:.4f}")

try:
    from google.colab import files

    for filename in ["classes.json", "metrics.json", "fer_deepface_facenet_weights.h5"]:
        try:
            files.download(filename)
        except Exception as exc:
            print(f"Lewati unduhan {filename}: {exc}")
except Exception:
    print("Bukan lingkungan Colab — ambil file dari direktori kerja notebook.")

print(
    "\nSalin hasil ke proyek Laravel:\n"
    "  classes.json                     -> fer-xai/ml/artifacts/classes.json\n"
    "  fer_deepface_facenet_weights.h5  -> fer-xai/ml/artifacts/\n"
    "  metrics.json                     -> fer-xai/storage/app/ml/metrics.json\n"
    "Lalu jalankan: php artisan ml:sync-evaluation"
)
