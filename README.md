# Qrdan — Smart Wheat Monitoring & Disease Detection System

**Qrdan** is a backend platform and AI inference microservice for **smart wheat agriculture** (Graduation Project). It combines **IoT field telemetry** (soil humidity, NPK nutrients, temperature, ambient humidity), **deep-learning leaf disease detection**, **growth-stage agronomic rules**, and a **farmer mobile REST API**.

---

## Architecture

```mermaid
flowchart LR
    subgraph Clients["Clients & Field Hardware"]
        IoT["IoT Sensors & Field Cameras"]
        Mobile["Farmer Mobile App"]
    end

    subgraph Docker["Docker Compose Stack"]
        Nginx["Nginx Reverse Proxy (:8000)"]
        Laravel["Laravel 11 REST API (PHP 8.2-FPM)"]
        FastAPI["FastAPI AI Service (:3658)<br/>TensorFlow / Keras 14-Class CNN"]
        MySQL[("MySQL 8.0 (:3307)")]
    end

    subgraph External["External Services"]
        Infobip["Infobip WhatsApp / SMS"]
        Weather["OpenWeatherMap API"]
    end

    IoT -->|"POST Telemetry & Images (X-API-Key)"| Nginx
    Mobile -->|"REST API (Sanctum Bearer Token)"| Nginx
    Nginx --> Laravel
    Laravel --> MySQL
    Laravel -->|"POST /api/v1/analyze"| FastAPI
    Laravel --> Infobip
    Laravel --> Weather
```

---

## Key Features

- **IoT Sensor Telemetry & Rule Engine:** Ingests multi-sector readings (`temperature`, `humidity`, `soil_humidity`, `nitrogen`, `phosphorus`, `potassium`), evaluates them against 12 wheat growth stages (days 1–180), flags irrigation/fertilization needs, predicts environmental disease risks, and triggers scheduled preventive-program tasks.
- **Deep Learning Wheat Disease Diagnosis:** FastAPI microservice serving a TensorFlow/Keras CNN trained on 14 wheat leaf classes (`Aphid`, `Black/Brown/Yellow Rust`, `Septoria`, `Mildew`, `Healthy Wheat`, etc.), mapped to stage-specific Arabic agronomic treatment recommendations and automatic farmer alerts.
- **Dual Image Pipelines:** Supports automated IoT field camera uploads and authenticated farmer smartphone uploads (with a per-sector daily quota of 200 images).
- **Nutrient Analytics & Reports:** SQL-aggregated weekly, monthly, and yearly NPK/humidity reports compared against the active growth stage's target ranges.
- **Farmer Mobile API:** Sanctum token authentication with UUID primary keys, WhatsApp login-code recovery via Infobip, GPS location updates, and localized weather forecasts via OpenWeatherMap.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Core Backend API** | Laravel 11, PHP 8.2, Laravel Sanctum |
| **AI Inference Service** | Python 3.11, FastAPI, Uvicorn, TensorFlow / Keras, NumPy, Pillow |
| **Database** | MySQL 8.0 (SQLite `:memory:` for PHPUnit CI tests) |
| **Web Server & Containers** | Nginx Alpine, Docker, Docker Compose |
| **Integrations** | Infobip (WhatsApp/SMS), OpenWeatherMap |

---

## Project Structure

```text
.
├── app/
│   ├── Http/
│   │   ├── Controllers/         # Auth, Farmer, SensorData, Camera, PhoneCamera, Reports, Alerts, WheatDisease
│   │   └── Middleware/          # Sanctum auth & VerifyIoTApiKey (X-API-Key)
│   ├── Models/                  # UUID-backed Farmer, Sector, SensorData, GrowthStage, WheatDisease, Alerts...
│   └── Services/                # AiVisionService, WheatDiseaseDiagnosisService, InfobipService
├── database/
│   ├── migrations/              # Full schema (farmers, sectors, sensor_data, growth_stages, diseases, alerts...)
│   └── seeders/                 # Growth stages, preventive calendar, disease stages/solutions, demo farmer & sectors
├── fastapi/
│   ├── Dockerfile
│   ├── main.py                  # FastAPI TensorFlow inference service (/health, /api/v1/analyze)
│   ├── requirements.txt
│   └── model/                   # Place Final_model.keras here (gitignored; see fastapi/model/README.md)
├── routes/api.php               # REST API routes
├── tests/Feature/               # PHPUnit feature tests covering auth, telemetry, AI diagnosis & IDOR protection
├── docker-compose.yml
├── Dockerfile
└── nginx.conf
```

---

## Quick Start (Docker)

### 1. Clone & Configure Environment

```bash
git clone https://github.com/Abdallahadel2004/Qrdan.git
cd Qrdan
cp .env.example .env
```

Fill in `.env` values (`DB_PASSWORD`, `INFOBIP_*`, `OPENWEATHER_API_KEY`, and optionally `IOT_API_KEY`).

### 2. Add the Trained AI Model

The trained model is not included in this repository and is not currently published as a GitHub Release. Obtain `Final_model.keras` from the project maintainer (see [fastapi/model/README.md](fastapi/model/README.md)) and place it at:

```text
fastapi/model/Final_model.keras
```

### 3. Build & Run Containers

```bash
docker compose up -d --build
```

### 4. Initialize Laravel Key, Migrations & Seeders

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```

Services will be available at:
- **Laravel API:** `http://localhost:8000/api/health`
- **FastAPI AI Service:** `http://localhost:3658/health` (interactive Swagger docs at `http://localhost:3658/docs`)

---

## Local Testing (Without Docker)

PHPUnit is configured to run against an in-memory SQLite database:

```bash
composer install
php artisan test
```

---

## API Endpoints Overview

### Health & Authentication

| Method | Endpoint | Auth | Description |
| :--- | :--- | :---: | :--- |
| `GET` | `/api/health` | Public | API health check |
| `POST` | `/api/farmers/retrieve-login-code` | Public | Send login code to farmer via Infobip WhatsApp |
| `POST` | `/api/farmers/login` | Public | Exchange `login_code` for Sanctum Bearer token |
| `POST` | `/api/farmers/logout` | Sanctum | Revoke current access token |

### IoT Field Device Ingestion

> Protected by `X-API-Key` header whenever `IOT_API_KEY` is configured in `.env`.

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `POST` | `/api/sensor-data/receive` | Ingest batched sector NPK, soil humidity, temp & optional image; runs alert engine |
| `POST` | `/api/camera/upload` | Upload multipart field image & run AI disease diagnosis |
| `POST` | `/api/sensor/camera/upload` | Upload Base64 field image & run AI disease diagnosis |
| `POST` | `/api/wheat-diseases/store` | Record a detected disease and resolve stage-specific treatment |

### Farmer Mobile App (`Authorization: Bearer <token>`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/farmer/profile` | Get authenticated farmer profile |
| `POST` | `/api/farmers/update-profile` | Update farmer name / phone |
| `POST` | `/api/farmers/update-location` | Update farmer GPS `latitude` & `longitude` |
| `GET` | `/api/sectors/farm-data` | List farmer's sectors with active growth stage & latest sensor readings |
| `GET` | `/api/sectors/{internal_id}/nutrients-report` | Weekly / monthly / yearly NPK & humidity averages vs. stage targets |
| `GET` | `/api/sectors/{id}/latest-image` | Latest field camera image URL for an owned sector |
| `GET` | `/api/camera/images/{sector_id}` | Camera image history for an owned sector |
| `POST` | `/api/phone-camera/upload` | Upload Base64 phone photo for AI diagnosis (200/day sector limit) |
| `GET` | `/api/phone-camera/images/{sector_id}` | Phone photo history for an owned sector |
| `GET` | `/api/alerts/notifications` | Non-preventive agronomic & disease alerts |
| `GET` | `/api/preventive-tasks` | Scheduled preventive wheat program tasks by sector age |
| `GET` | `/api/weather` | Localized current weather for farmer's GPS coordinates |

### FastAPI AI Microservice (`:3658`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/health` | Returns service health and whether `Final_model.keras` is loaded |
| `POST` | `/api/v1/analyze` | Accepts `image_base64` (or trusted `image_url`) and returns normalized disease class & confidence scores |

---

## License

This project is open-sourced under the [MIT License](LICENSE).
