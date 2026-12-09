#!/usr/bin/env python
"""
Latih model FER2013 (DeepFace FaceNet + classifier head) lalu ekspor artefak
yang dipakai aplikasi Laravel:

    artifacts/fer_deepface_facenet_weights.h5
    artifacts/classes.json
    artifacts/metrics.json
    ../storage/app/ml/metrics.json   (dibaca oleh `php artisan ml:sync-evaluation`)
    artifacts/plots/*.png

Contoh:
    python train_and_export.py --data-dir "D:\\dataset\\fer2013"
    python train_and_export.py                 # unduh otomatis via kagglehub

Catatan: training penuh disarankan memakai GPU (Google Colab T4).
"""

from __future__ import annotations

import argparse
import json
import os
import sys
from datetime import datetime
from pathlib import Path

os.environ.setdefault("TF_USE_LEGACY_KERAS", "1")
os.environ.setdefault("TF_CPP_MIN_LOG_LEVEL", "2")

BASE_DIR = Path(__file__).resolve().parent
DEFAULT_OUT = BASE_DIR / "artifacts"
DEFAULT_METRICS_OUT = BASE_DIR.parent / "storage" / "app" / "ml" / "metrics.json"
SEED = 42


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Train FER2013 DeepFace-FaceNet dan ekspor artefak.")
    parser.add_argument("--data-dir", type=str, default=None,
                        help="Folder yang berisi train/ dan test/. Kosongkan untuk mengunduh via kagglehub.")
    parser.add_argument("--out", type=str, default=str(DEFAULT_OUT), help="Folder artefak output.")
    parser.add_argument("--metrics-out", type=str, default=str(DEFAULT_METRICS_OUT),
                        help="Lokasi metrics.json untuk Laravel.")
    parser.add_argument("--epochs-head", type=int, default=6)
    parser.add_argument("--epochs-ft", type=int, default=12)
    parser.add_argument("--batch", type=int, default=32)
    return parser.parse_args()


def find_split_dir(root: Path, name: str) -> Path:
    direct = root / name
    if direct.is_dir():
        return direct
    for candidate in root.rglob(name):
        if candidate.is_dir() and any(child.is_dir() for child in candidate.iterdir()):
            return candidate
    raise FileNotFoundError(f"Folder '{name}' tidak ditemukan di {root}")


def jsonable(value):
    if isinstance(value, dict):
        return {str(key): jsonable(item) for key, item in value.items()}
    if isinstance(value, (list, tuple)):
        return [jsonable(item) for item in value]
    if hasattr(value, "item"):
        return value.item()
    return value


def main() -> int:
    args = parse_args()
    out_dir = Path(args.out).resolve()
    metrics_out = Path(args.metrics_out).resolve()
    out_dir.mkdir(parents=True, exist_ok=True)
    metrics_out.parent.mkdir(parents=True, exist_ok=True)
    (out_dir / "plots").mkdir(exist_ok=True)

    if args.data_dir:
        dataset_root = Path(args.data_dir).resolve()
    else:
        import kagglehub

        print("Mengunduh dataset msambare/fer2013 ...")
        dataset_root = Path(kagglehub.dataset_download("msambare/fer2013"))

    train_dir = find_split_dir(dataset_root, "train")
    test_dir = find_split_dir(dataset_root, "test")

    import numpy as np
    import tensorflow as tf
    from tensorflow import keras
    from tensorflow.keras import layers
    from deepface import DeepFace
    from sklearn.metrics import accuracy_score, classification_report, confusion_matrix, f1_score

    tf.random.set_seed(SEED)
    np.random.seed(SEED)

    keras_version = str(getattr(tf.keras, "__version__", "2"))
    if keras_version.startswith("3"):
        print("Keras 3 terdeteksi. Pasang tf-keras dan set TF_USE_LEGACY_KERAS=1.", file=sys.stderr)
        return 1

    print(f"TensorFlow {tf.__version__} | Keras {keras_version}")
    print(f"Train: {train_dir}\nTest : {test_dir}")

    class_names = sorted([item.name for item in train_dir.iterdir() if item.is_dir()])
    num_classes = len(class_names)
    if num_classes != 7:
        print(f"Peringatan: ditemukan {num_classes} kelas: {class_names}", file=sys.stderr)

    print("Memuat backbone FaceNet dari DeepFace ...")
    try:
        try:
            client = DeepFace.build_model(model_name="Facenet", task="facial_recognition")
        except TypeError:
            client = DeepFace.build_model("Facenet")
        backbone = client.model if hasattr(client, "model") else client
    except Exception as exc:
        print(f"Gagal memuat FaceNet: {exc!r}", file=sys.stderr)
        return 1

    img_size = int(backbone.input_shape[1] or 160)
    print(f"IMG_SIZE = {img_size} | parameter backbone = {backbone.count_params():,}")

    x = backbone.output
    x = layers.Dropout(0.4)(x)
    x = layers.Dense(256, activation="relu", kernel_regularizer=keras.regularizers.l2(1e-4))(x)
    x = layers.Dropout(0.4)(x)
    outputs = layers.Dense(num_classes, activation="softmax", name="emotion_output")(x)
    model = keras.Model(inputs=backbone.input, outputs=outputs, name="FER_DeepFace_Facenet")

    batch = args.batch
    autotune = tf.data.AUTOTUNE
    common = dict(
        image_size=(img_size, img_size),
        color_mode="rgb",
        batch_size=batch,
        label_mode="int",
        class_names=class_names,
    )

    train_raw = tf.keras.utils.image_dataset_from_directory(
        train_dir, validation_split=0.2, subset="training", seed=SEED, shuffle=True, **common)
    val_raw = tf.keras.utils.image_dataset_from_directory(
        train_dir, validation_split=0.2, subset="validation", seed=SEED, shuffle=True, **common)
    test_raw = tf.keras.utils.image_dataset_from_directory(
        test_dir, shuffle=False, **common)

    augment = keras.Sequential([
        layers.RandomFlip("horizontal"),
        layers.RandomRotation(0.08),
        layers.RandomZoom(0.1),
        layers.RandomTranslation(0.05, 0.05),
    ])

    def aug_fn(images, labels):
        return augment(images, training=True), labels

    def norm_fn(images, labels):
        return tf.image.per_image_standardization(images), labels

    train_ds = train_raw.map(aug_fn, num_parallel_calls=autotune).map(norm_fn, num_parallel_calls=autotune).prefetch(autotune)
    val_ds = val_raw.map(norm_fn, num_parallel_calls=autotune).prefetch(autotune)
    test_ds = test_raw.map(norm_fn, num_parallel_calls=autotune).prefetch(autotune)

    counts = {name: len(list((train_dir / name).iterdir())) for name in class_names}
    total = sum(counts.values())
    class_weight = {index: total / (num_classes * counts[name]) for index, name in enumerate(class_names)}
    print("Class weight:", {class_names[i]: round(w, 2) for i, w in class_weight.items()})

    def make_callbacks():
        return [
            keras.callbacks.ModelCheckpoint(
                str(out_dir / "best_weights.h5"), monitor="val_accuracy",
                save_best_only=True, save_weights_only=True, verbose=1),
            keras.callbacks.EarlyStopping(
                monitor="val_accuracy", patience=4, restore_best_weights=True),
            keras.callbacks.ReduceLROnPlateau(
                monitor="val_loss", factor=0.5, patience=2, min_lr=1e-7, verbose=1),
        ]

    for layer in backbone.layers:
        layer.trainable = False

    model.compile(optimizer=keras.optimizers.Adam(1e-3),
                  loss="sparse_categorical_crossentropy", metrics=["accuracy"])

    print("\n=== Tahap 1: feature extraction (backbone dibekukan) ===")
    hist1 = model.fit(train_ds, validation_data=val_ds, epochs=args.epochs_head,
                      class_weight=class_weight, callbacks=make_callbacks())

    for layer in backbone.layers:
        layer.trainable = not isinstance(layer, layers.BatchNormalization)

    model.compile(optimizer=keras.optimizers.Adam(2e-5),
                  loss="sparse_categorical_crossentropy", metrics=["accuracy"])

    print("\n=== Tahap 2: fine-tuning (BatchNorm tetap dibekukan) ===")
    hist2 = model.fit(train_ds, validation_data=val_ds, epochs=args.epochs_ft,
                      class_weight=class_weight, callbacks=make_callbacks())

    best = out_dir / "best_weights.h5"
    if best.exists():
        model.load_weights(str(best))

    print("\nEvaluasi pada test set ...")
    x_test = np.concatenate([xb.numpy().astype("uint8") for xb, _ in test_raw])
    y_true = np.concatenate([yb.numpy() for _, yb in test_raw])
    y_prob = model.predict(test_ds, verbose=0)
    y_pred = np.argmax(y_prob, axis=1)

    accuracy = float(accuracy_score(y_true, y_pred))
    f1_macro = float(f1_score(y_true, y_pred, average="macro"))
    f1_weighted = float(f1_score(y_true, y_pred, average="weighted"))
    report = classification_report(y_true, y_pred, target_names=class_names, output_dict=True, zero_division=0)
    matrix = confusion_matrix(y_true, y_pred).tolist()

    print(f"Accuracy: {accuracy * 100:.2f}% | F1 macro: {f1_macro:.4f} | F1 weighted: {f1_weighted:.4f}")
    print(classification_report(y_true, y_pred, target_names=class_names, digits=4, zero_division=0))

    history = {
        "accuracy": [*hist1.history.get("accuracy", []), *hist2.history.get("accuracy", [])],
        "val_accuracy": [*hist1.history.get("val_accuracy", []), *hist2.history.get("val_accuracy", [])],
        "loss": [*hist1.history.get("loss", []), *hist2.history.get("loss", [])],
        "val_loss": [*hist1.history.get("val_loss", []), *hist2.history.get("val_loss", [])],
        "finetune_start": len(hist1.history.get("accuracy", [])),
    }

    metrics = {
        "name": "FER2013 DeepFace-FaceNet",
        "model": "FER_DeepFace_Facenet",
        "classes": class_names,
        "accuracy": round(accuracy, 4),
        "f1_macro": round(f1_macro, 4),
        "f1_weighted": round(f1_weighted, 4),
        "confusion_matrix": matrix,
        "report": report,
        "history": history,
        "trained_at": datetime.now().astimezone().isoformat(timespec="seconds"),
        "test_samples": int(len(y_true)),
    }
    metrics = jsonable(metrics)

    weights_path = out_dir / "fer_deepface_facenet_weights.h5"
    model.save_weights(str(weights_path))
    (out_dir / "classes.json").write_text(json.dumps(class_names, indent=2), encoding="utf-8")
    metrics_text = json.dumps(metrics, indent=2, ensure_ascii=False)
    (out_dir / "metrics.json").write_text(metrics_text, encoding="utf-8")
    metrics_out.write_text(metrics_text, encoding="utf-8")

    try:
        import matplotlib
        matplotlib.use("Agg")
        import matplotlib.pyplot as plt
        import seaborn as sns

        plt.figure(figsize=(8, 6.5))
        sns.heatmap(np.array(matrix), annot=True, fmt="d", cmap="Blues",
                    xticklabels=class_names, yticklabels=class_names)
        plt.title(f"Confusion Matrix - Accuracy {accuracy * 100:.2f}%")
        plt.xlabel("Predicted")
        plt.ylabel("Actual")
        plt.tight_layout()
        plt.savefig(out_dir / "plots" / "confusion_matrix.png", dpi=150)
        plt.close()

        epochs = range(1, len(history["accuracy"]) + 1)
        fig, axes = plt.subplots(1, 2, figsize=(13, 4))
        axes[0].plot(epochs, history["accuracy"], label="train")
        axes[0].plot(epochs, history["val_accuracy"], label="val")
        axes[0].axvline(history["finetune_start"], color="gray", ls="--", label="fine-tuning")
        axes[0].set_title("Accuracy")
        axes[0].legend()
        axes[1].plot(epochs, history["loss"], label="train")
        axes[1].plot(epochs, history["val_loss"], label="val")
        axes[1].axvline(history["finetune_start"], color="gray", ls="--")
        axes[1].set_title("Loss")
        axes[1].legend()
        plt.tight_layout()
        plt.savefig(out_dir / "plots" / "training_curves.png", dpi=150)
        plt.close()
    except Exception as exc:
        print(f"Plot dilewati: {exc!r}")

    print("\nSelesai. Artefak:")
    print(f"  weights : {weights_path}")
    print(f"  classes : {out_dir / 'classes.json'}")
    print(f"  metrics : {metrics_out}")
    print("\nLangkah selanjutnya:")
    print("  php artisan ml:sync-evaluation")
    print("  cd ml && .\\start.bat        (Windows)")

    return 0


if __name__ == "__main__":
    sys.exit(main())
