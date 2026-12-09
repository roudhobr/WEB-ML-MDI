"""
Layanan inferensi FER2013 XAI (DeepFace / FaceNet).

Menjalankan model hasil export dari notebook
Tugas_XAI_FER2013_DeepFace.ipynb, lengkap dengan Grad-CAM dan LIME.

Jalankan:
    uvicorn server:app --host 127.0.0.1 --port 8001

Endpoint:
    GET  /health   -> status server dan model
    POST /predict  -> multipart "image" -> JSON prediksi + gambar XAI (base64)
    POST /reload   -> coba muat ulang bobot model
"""

from __future__ import annotations

import base64
import io
import json
import os
import threading
import time
from pathlib import Path

os.environ.setdefault("TF_USE_LEGACY_KERAS", "1")
os.environ.setdefault("TF_CPP_MIN_LOG_LEVEL", "2")

import numpy as np
from fastapi import FastAPI, File, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from PIL import Image

BASE_DIR = Path(__file__).resolve().parent
ARTIFACTS_DIR = BASE_DIR / "artifacts"
CLASSES_FILE = ARTIFACTS_DIR / "classes.json"
WEIGHTS_CANDIDATES = [
    ARTIFACTS_DIR / "fer_deepface_facenet_weights.h5",
    ARTIFACTS_DIR / "fer_deepface_facenet.weights.h5",
]

DEFAULT_CLASSES = ["angry", "disgust", "fear", "happy", "neutral", "sad", "surprise"]
LIME_SAMPLES = int(os.environ.get("LIME_SAMPLES", "300"))
SEED = 42

STATE: dict = {
    "ready": False,
    "error": None,
    "message": None,
    "model": None,
    "grad_model": None,
    "feature_layer": None,
    "classes": DEFAULT_CLASSES,
    "tf": None,
    "keras_version": None,
    "deepface_version": None,
    "weights": None,
    "img_size": 160,
    "lime_explainer": None,
}

lock = threading.Lock()

app = FastAPI(
    title="FER2013 XAI Inference Service",
    description="DeepFace-FaceNet + Grad-CAM + LIME untuk klasifikasi emosi wajah FER2013.",
    version="1.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


def _load_classes() -> list[str]:
    if CLASSES_FILE.exists():
        try:
            classes = json.loads(CLASSES_FILE.read_text(encoding="utf-8"))
            if isinstance(classes, list) and len(classes) > 0:
                return [str(c) for c in classes]
        except Exception:
            pass
    return list(DEFAULT_CLASSES)


def _find_weights() -> Path | None:
    for candidate in WEIGHTS_CANDIDATES:
        if candidate.exists():
            return candidate
    return None


def _build_and_load() -> None:
    """Bangun arsitektur yang sama dengan notebook lalu muat bobotnya."""
    classes = _load_classes()
    STATE["classes"] = classes

    weights = _find_weights()
    if weights is None:
        raise FileNotFoundError(
            "Bobot model tidak ditemukan. Letakkan fer_deepface_facenet_weights.h5 "
            f"di folder {ARTIFACTS_DIR} (lihat ml/README.md)."
        )

    try:
        import tensorflow as tf
        from tensorflow import keras
        from tensorflow.keras import layers
        from deepface import DeepFace
    except Exception as exc:  # pragma: no cover - tergantung environment
        raise RuntimeError(
            "Dependensi TensorFlow/DeepFace belum terpasang. "
            "Jalankan: pip install -r requirements.txt. Detail: " + repr(exc)
        )

    keras_version = str(getattr(keras, "__version__", "2"))
    if keras_version.startswith("3"):
        raise RuntimeError(
            "Keras 3 terdeteksi. DeepFace membutuhkan Keras 2 (tf-keras). "
            "Pastikan TF_USE_LEGACY_KERAS=1 dan paket tf-keras terpasang sesuai requirements.txt."
        )

    try:
        try:
            client = DeepFace.build_model(model_name="Facenet", task="facial_recognition")
        except TypeError:
            client = DeepFace.build_model("Facenet")
        backbone = client.model if hasattr(client, "model") else client
    except Exception as exc:
        raise RuntimeError("Gagal memuat backbone FaceNet dari DeepFace: " + repr(exc))

    x = backbone.output
    x = layers.Dropout(0.4)(x)
    x = layers.Dense(
        256,
        activation="relu",
        kernel_regularizer=keras.regularizers.l2(1e-4),
    )(x)
    x = layers.Dropout(0.4)(x)
    outputs = layers.Dense(len(classes), activation="softmax", name="emotion_output")(x)

    model = keras.Model(inputs=backbone.input, outputs=outputs, name="FER_DeepFace_Facenet")

    try:
        model.load_weights(str(weights))
    except Exception as exc:
        raise RuntimeError(
            "Bobot tidak cocok dengan arsitektur. Pastikan bobot berasal dari notebook "
            "(FaceNet DeepFace + Dropout-Dense-Dropout-Softmax). Detail: " + repr(exc)
        )

    feature_layer = None
    for layer in reversed(backbone.layers):
        try:
            shape = layer.output.shape
        except Exception:
            continue
        if len(shape) == 4 and shape[1] is not None and int(shape[1]) >= 7:
            feature_layer = layer.name
            break

    if feature_layer is None:
        raise RuntimeError("Layer feature map untuk Grad-CAM tidak ditemukan.")

    grad_model = keras.Model(model.inputs, [model.get_layer(feature_layer).output, model.output])

    try:
        import deepface

        STATE["deepface_version"] = getattr(deepface, "__version__", None)
    except Exception:
        STATE["deepface_version"] = None

    try:
        from lime import lime_image

        STATE["lime_explainer"] = lime_image.LimeImageExplainer(random_state=SEED)
    except Exception:
        STATE["lime_explainer"] = None

    STATE.update(
        {
            "ready": True,
            "error": None,
            "message": f"Model siap · {len(classes)} kelas · bobot {weights.name}",
            "model": model,
            "grad_model": grad_model,
            "feature_layer": feature_layer,
            "tf": tf,
            "keras_version": keras_version,
            "weights": str(weights),
            "img_size": int(backbone.input_shape[1] or 160),
        }
    )


def load_model() -> None:
    STATE["ready"] = False
    STATE["error"] = None
    STATE["message"] = "Memuat model..."

    try:
        _build_and_load()
    except Exception as exc:
        STATE["ready"] = False
        STATE["error"] = str(exc)
        STATE["message"] = str(exc)


@app.on_event("startup")
def on_startup() -> None:
    load_model()


@app.get("/")
def root() -> dict:
    return {"service": "FER2013 XAI", "docs": "/docs", "health": "/health"}


@app.get("/health")
def health() -> dict:
    return {
        "status": "ok" if STATE["ready"] else "degraded",
        "model_ready": bool(STATE["ready"]),
        "message": STATE["message"],
        "error": STATE["error"],
        "classes": STATE["classes"],
        "tensorflow": STATE["tf"].__version__ if STATE["tf"] is not None else None,
        "keras": STATE["keras_version"],
        "deepface": STATE["deepface_version"],
        "weights": STATE["weights"],
        "feature_layer": STATE["feature_layer"],
        "img_size": STATE["img_size"],
    }


@app.post("/reload")
def reload_model() -> dict:
    load_model()

    if not STATE["ready"]:
        raise HTTPException(status_code=503, detail=STATE["error"] or "Model belum siap.")

    return {"status": "ok", "message": STATE["message"], "classes": STATE["classes"]}


def _rgb_from_bytes(data: bytes) -> Image.Image:
    image = Image.open(io.BytesIO(data))
    return image.convert("RGB")


def _to_base64(image: Image.Image) -> str:
    buffer = io.BytesIO()
    image.convert("RGB").save(buffer, format="JPEG", quality=92)
    return base64.b64encode(buffer.getvalue()).decode("ascii")


def _detect_face(rgb: Image.Image) -> tuple[Image.Image, dict | None]:
    """Deteksi wajah terbesar memakai DeepFace, fallback ke seluruh gambar."""
    from deepface import DeepFace
    import cv2

    np_rgb = np.asarray(rgb)
    bgr = cv2.cvtColor(np_rgb, cv2.COLOR_RGB2BGR)
    face_rgb = np_rgb

    try:
        faces = DeepFace.extract_faces(
            img_path=bgr,
            detector_backend="opencv",
            enforce_detection=False,
            align=True,
        )
        if faces:
            best = max(faces, key=lambda item: item["facial_area"]["w"] * item["facial_area"]["h"])
            face = np.asarray(best["face"])
            if face.dtype != np.uint8:
                face = (np.clip(face, 0, 1) * 255).astype("uint8")
            face_rgb = face
            return Image.fromarray(face_rgb), best.get("facial_area")
    except Exception:
        pass

    return Image.fromarray(face_rgb), None


def _preprocess(face_image: Image.Image) -> tuple[np.ndarray, np.ndarray]:
    """Wajah -> grayscale 48x48 -> IMG_SIZE -> 3 channel (sesuai notebook)."""
    import cv2

    img_size = int(STATE["img_size"])
    rgb = np.asarray(face_image.convert("RGB"))
    gray = cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY)
    gray = cv2.resize(gray, (48, 48))
    gray = cv2.resize(gray, (img_size, img_size))
    face_uint8 = np.stack([gray] * 3, axis=-1).astype("uint8")
    return rgb, face_uint8


def _standardize(batch_uint8: np.ndarray) -> "object":
    tf = STATE["tf"]
    return tf.image.per_image_standardization(tf.convert_to_tensor(batch_uint8.astype("float32")))


def _jet_colormap() -> np.ndarray:
    import matplotlib.pyplot as plt

    return plt.get_cmap("jet")(np.arange(256))[:, :3]


def _make_gradcam(face_uint8: np.ndarray, pred_index: int | None = None) -> tuple[np.ndarray, np.ndarray, int]:
    tf = STATE["tf"]
    array = _standardize(np.expand_dims(face_uint8, 0))

    with tf.GradientTape() as tape:
        conv_output, predictions = STATE["grad_model"](array, training=False)
        if pred_index is None:
            pred_index = int(tf.argmax(predictions[0]))
        class_score = predictions[:, pred_index]

    gradients = tape.gradient(class_score, conv_output)
    pooled = tf.reduce_mean(gradients, axis=(0, 1, 2))
    heatmap = tf.squeeze(conv_output[0] @ pooled[..., tf.newaxis])
    heatmap = tf.maximum(heatmap, 0) / (tf.reduce_max(heatmap) + 1e-8)

    return heatmap.numpy(), predictions.numpy()[0], int(pred_index)


def _overlay_heatmap(face_uint8: np.ndarray, heatmap: np.ndarray, alpha: float = 0.45) -> Image.Image:
    import cv2

    height, width = face_uint8.shape[:2]
    resized = cv2.resize(heatmap.astype("float32"), (width, height))
    colored = _jet_colormap()[np.uint8(255 * np.clip(resized, 0, 1))]
    output = colored * alpha + (face_uint8 / 255.0) * (1 - alpha)

    return Image.fromarray(np.uint8(np.clip(output, 0, 1) * 255))


def _make_lime(face_uint8: np.ndarray, predicted_index: int) -> Image.Image | None:
    explainer = STATE["lime_explainer"]
    if explainer is None:
        return None

    try:
        from skimage.segmentation import mark_boundaries

        def predict_fn(images):
            batch = _standardize(np.asarray(images))
            return STATE["model"].predict(batch, batch_size=64, verbose=0)

        explanation = explainer.explain_instance(
            face_uint8,
            predict_fn,
            top_labels=1,
            hide_color=0,
            num_samples=LIME_SAMPLES,
            random_seed=SEED,
        )
        label = explanation.top_labels[0]
        temp, mask = explanation.get_image_and_mask(
            label,
            positive_only=True,
            num_features=5,
            hide_rest=False,
        )
        marked = np.uint8(np.clip(mark_boundaries(temp / 255.0, mask), 0, 1) * 255)
        return Image.fromarray(marked)
    except Exception:
        return None


def _analyze_with_deepface(rgb: Image.Image) -> str | None:
    try:
        from deepface import DeepFace
        import cv2

        bgr = cv2.cvtColor(np.asarray(rgb), cv2.COLOR_RGB2BGR)
        result = DeepFace.analyze(
            img_path=bgr,
            actions=["emotion"],
            detector_backend="opencv",
            enforce_detection=False,
            silent=True,
        )
        if isinstance(result, list):
            result = result[0]
        emotion = str(result.get("dominant_emotion", "")).lower()
        return emotion if emotion in STATE["classes"] else None
    except Exception:
        return None


@app.post("/predict")
def predict(image: UploadFile = File(...)) -> dict:
    if not STATE["ready"]:
        raise HTTPException(
            status_code=503,
            detail=STATE["error"] or "Model belum siap. Periksa /health.",
        )

    started = time.time()

    try:
        raw = image.file.read()
        rgb = _rgb_from_bytes(raw)
    except Exception:
        raise HTTPException(status_code=400, detail="Berkas bukan gambar yang valid.")

    try:
        with lock:
            face_image, _ = _detect_face(rgb)
            _, face_uint8 = _preprocess(face_image)

            heatmap, probabilities, predicted_index = _make_gradcam(face_uint8)
            gradcam_image = _overlay_heatmap(face_uint8, heatmap)
            probabilities = np.asarray(probabilities, dtype="float64")
            probabilities = np.clip(probabilities, 0, 1)
            probabilities = probabilities / (probabilities.sum() + 1e-8)

            lime_image_result = _make_lime(face_uint8, predicted_index)

        predicted_index = int(predicted_index)
        predicted_class = STATE["classes"][predicted_index]
        probability_map = {
            str(label): float(probabilities[index])
            for index, label in enumerate(STATE["classes"])
        }

        deepface_label = _analyze_with_deepface(rgb) if os.environ.get("DEEPFACE_COMPARE", "1") == "1" else None

        return {
            "engine": "deepface-facenet",
            "predicted_class": predicted_class,
            "confidence": float(probabilities[predicted_index]),
            "probabilities": probability_map,
            "classes": STATE["classes"],
            "face": _to_base64(Image.fromarray(face_uint8)),
            "gradcam": _to_base64(gradcam_image),
            "lime": _to_base64(lime_image_result) if lime_image_result is not None else None,
            "deepface_label": deepface_label,
            "feature_layer": STATE["feature_layer"],
            "latency_ms": int((time.time() - started) * 1000),
            "note": None if lime_image_result is not None else "LIME tidak tersedia pada server ini (periksa paket lime/scikit-image).",
        }
    except HTTPException:
        raise
    except Exception as exc:
        raise HTTPException(status_code=500, detail="Gagal memproses gambar: " + repr(exc))
