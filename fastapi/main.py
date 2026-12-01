import base64
import logging
import os
import re
from urllib.parse import urlparse

import numpy as np
import requests
import tensorflow as tf
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("wheat-ai")

app = FastAPI(
    title="Smart Wheat Disease Detection AI Service",
    version="1.0.0",
)

MODEL_PATH = os.getenv("MODEL_PATH", "model/Final_model.keras")
CONFIDENCE_THRESHOLD = float(os.getenv("CONFIDENCE_THRESHOLD", "0.5"))
ALLOWED_IMAGE_HOSTS = {
    host.strip().lower()
    for host in os.getenv("ALLOWED_IMAGE_HOSTS", "nginx,localhost,127.0.0.1").split(",")
    if host.strip()
}

CLASSES = [
    "Aphid",
    "Black Rust",
    "Blast",
    "Brown Rust",
    "Fusarium Head Blight",
    "Healthy Wheat",
    "Leaf Blight",
    "Mildew",
    "Mite",
    "Septoria",
    "Smut",
    "Stem fly",
    "Tan spot",
    "Yellow Rust",
]

DISEASE_MAPPING = {
    "aphid": "aphid",
    "brown rust": "rust",
    "yellow rust": "rust",
    "black rust": "rust",
    "septoria": "septoria_blotch",
    "mildew": "powdery_mildew",
    "healthy wheat": "healthy_wheat",
    "blast": "unknown",
    "fusarium head blight": "unknown",
    "leaf blight": "unknown",
    "mite": "unknown",
    "smut": "unknown",
    "stem fly": "unknown",
    "tan spot": "unknown",
}

model = None
if os.path.exists(MODEL_PATH):
    try:
        model = tf.keras.models.load_model(MODEL_PATH)
        logger.info(
            "Model loaded from %s (input=%s, output=%s)",
            MODEL_PATH,
            model.input_shape,
            model.output_shape,
        )
    except Exception as exc:
        logger.exception("Failed to load Keras model from %s: %s", MODEL_PATH, exc)
else:
    logger.warning(
        "Model file not found at %s. Download Final_model.keras before running predictions.",
        MODEL_PATH,
    )


class ImageRequest(BaseModel):
    image_base64: str | None = None
    image_url: str | None = None


def prepare_image_bytes(image_bytes: bytes) -> tf.Tensor:
    img = tf.image.decode_image(image_bytes, channels=3, expand_animations=False)
    img = tf.image.resize(img, [255, 255])
    img = tf.cast(img, tf.float32) / 255.0
    return tf.expand_dims(img, 0)


def fetch_trusted_image(image_url: str) -> bytes:
    parsed = urlparse(image_url)
    if parsed.scheme not in {"http", "https"} or not parsed.hostname:
        raise HTTPException(status_code=400, detail="Invalid image URL.")

    if parsed.hostname.lower() not in ALLOWED_IMAGE_HOSTS:
        raise HTTPException(status_code=403, detail="Image host is not in ALLOWED_IMAGE_HOSTS.")

    try:
        response = requests.get(image_url, timeout=10)
        response.raise_for_status()
        return response.content
    except requests.RequestException as exc:
        raise HTTPException(status_code=400, detail=f"Failed to fetch image from URL: {exc}") from exc


@app.get("/health")
def health():
    return {
        "status": "ok" if model is not None else "degraded",
        "model_loaded": model is not None,
        "model_path": MODEL_PATH,
    }


@app.post("/api/v1/analyze")
def analyze(request: ImageRequest):
    if model is None:
        raise HTTPException(
            status_code=503,
            detail="Model is not loaded. Ensure Final_model.keras is placed in fastapi/model/.",
        )

    if request.image_base64:
        clean_b64 = re.sub(r"^data:image/\w+;base64,", "", request.image_base64, flags=re.IGNORECASE)
        try:
            image_bytes = base64.b64decode(clean_b64, validate=True)
        except Exception as exc:
            raise HTTPException(status_code=400, detail="Invalid base64 image payload.") from exc
    elif request.image_url:
        image_bytes = fetch_trusted_image(request.image_url)
    else:
        raise HTTPException(status_code=400, detail="Either image_base64 or image_url must be provided.")

    try:
        image_tensor = prepare_image_bytes(image_bytes)
        predictions = model.predict(image_tensor, verbose=0)[0]
    except Exception as exc:
        logger.exception("Image preprocessing or inference failed")
        raise HTTPException(status_code=422, detail=f"Failed to process image: {exc}") from exc

    result_index = int(np.argmax(predictions))
    predicted_label = CLASSES[result_index]
    confidence = float(predictions[result_index])

    if confidence < CONFIDENCE_THRESHOLD:
        normalized_disease = "unknown"
    else:
        normalized_disease = DISEASE_MAPPING.get(predicted_label.strip().lower(), "unknown")

    return {
        "disease_name": normalized_disease,
        "original_prediction": predicted_label,
        "confidence": confidence,
        "scores": dict(zip(CLASSES, map(float, predictions))),
    }
