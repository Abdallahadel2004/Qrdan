# Trained Wheat Disease Classification Model

The trained TensorFlow/Keras model file (`Final_model.keras`, ~272 MB) is intentionally excluded from Git because it exceeds GitHub's 100 MB file size limit.

## Setup

1. Download `Final_model.keras` from the project's **GitHub Releases** (or Hugging Face Hub).
2. Place it in this directory:

```text
fastapi/model/Final_model.keras
```

3. Start or restart the AI container:

```bash
docker compose up -d --build fastapi
```

4. Verify model status:

```bash
curl http://localhost:3658/health
```

Expected response when the model is loaded:

```json
{"status": "ok", "model_loaded": true, "model_path": "/app/model/Final_model.keras"}
```
