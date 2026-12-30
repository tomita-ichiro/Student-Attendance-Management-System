# AI-SAMS — AI Face Recognition Student Attendance Management System

[![AI-SAMS Verification CI](https://github.com/tomita-ichiro/Student-Attendance-Management-System/actions/workflows/ci.yml/badge.svg)](https://github.com/tomita-ichiro/Student-Attendance-Management-System/actions/workflows/ci.yml)
![PHP 8+ PDO](https://img.shields.io/badge/PHP-8%2B%20PDO-777BB4?logo=php&logoColor=white)
![SQLite & MySQL](https://img.shields.io/badge/Database-SQLite%20%7C%20MySQL%2FMariaDB-00758F)
![OpenCV YuNet + SFace](https://img.shields.io/badge/Python%20CV-OpenCV%20YuNet%20%2B%20SFace-5C3EE8?logo=opencv&logoColor=white)
![In-Browser Face Recognition](https://img.shields.io/badge/Web%20AI-128D%20Face%20Embeddings-10B981)

A full-stack **Student Attendance Management System (AI-SAMS)** with an end-to-end **biometric face recognition attendance pipeline**, role-based portals (**Admin**, **Teacher**, **Student**), dual-mode **SQLite / MySQL PDO** persistence, and automated PHP + Python verification tests.

## Live Application Screenshots

| AI Face Recognition Scanner (Live Roster + Audit Feed) | Student 128-D Face Profile Enrollment |
| :---: | :---: |
| ![AI-SAMS Face Recognition Attendance Scanner](docs/screenshots/face-scanner.png) | ![AI-SAMS Student Face Profile Enrollment](docs/screenshots/face-enroll.png) |

<details>
<summary>View Teacher Dashboard screenshot</summary>

![AI-SAMS Teacher Dashboard](docs/screenshots/teacher-dashboard.png)

</details>

---

## Project Origin & Engineering Ownership

This repository began as a UiTM undergraduate team project (**CSC577 Software Engineering / ICT502 Database Systems**) built collaboratively with teammates (`syiqi`, `Alikedah`, `suffianbakar`). During the original coursework submission, the PHP web portal ran on a local Oracle XE database and the facial recognition component was left as disconnected prototype scripts without database integration.

In this fork, **Ichiro Tomita** completed and modernized the system into a working, testable end-to-end application:
- **Original coursework contribution (preserved in Git history):** Teacher class management (`classes-teacher.php`, `view-class-teacher.php`), attendance session & management workflows (`manage-attendance.php`, `add-attendance-teacher.php`), and student attendance views (`attendance-student.php`, `course-student.php`).
- **Completed AI Face Recognition & Modernization (added on top):**
  - Engineered the **complete biometric attendance subsystem** (`api/face-enroll.php`, `api/face-attendance.php`, `api/attendance-live.php`, `includes/face_math.php`) with 128-D embedding validation, multi-sample enrollment averaging, threshold-based matching, duplicate check-in protection, and full recognition audit logging.
  - Built the **In-Browser Teacher Face Enrollment & Live Scanner** (`face-enroll-teacher.php`, `face-attendance-teacher.php`) supporting live WebRTC webcam scanning, photo upload verification, real-time roster KPIs, and a camera-free verification simulator.
  - Replaced legacy `dlib`/`.pkl` scripts with a cross-platform **Python OpenCV YuNet + SFace ONNX client** (`ai_service/`) wired directly to the PHP REST API via `X-API-Key` authentication.
  - Migrated all active pages from Oracle `oci_*` to **PHP PDO** with **zero-setup SQLite demo mode** and **MySQL/MariaDB (XAMPP)** support, bcrypt password hashing, session authorization checks, and GitHub Actions CI.

---

## System Architecture

```mermaid
flowchart LR
    subgraph Clients["Dual-Mode AI Face Clients"]
        WEB["Browser Teacher Scanner<br/>(WebRTC / Photo · faceapi-128d)"]
        PY["Python OpenCV CLI Client<br/>(YuNet + SFace ONNX · sface-128d)"]
    end

    subgraph API["Secured PHP 8 REST API"]
        AUTH["api/auth.php<br/>(Session or X-API-Key)"]
        ENROLL["api/face-enroll.php<br/>Multi-sample 128-D Upsert"]
        CHECKIN["api/face-attendance.php<br/>Enrollment & Threshold Match"]
        LIVE["api/attendance-live.php<br/>Live Roster & Audit Feed"]
        MATH["includes/face_math.php<br/>Euclidean + Cosine Vector Engine"]
    end

    subgraph DB["Unified PDO Persistence"]
        SQLITE["SQLite Demo DB<br/>(Auto-bootstrapped)"]
        MYSQL["MySQL / MariaDB<br/>(XAMPP / Production)"]
    end

    WEB -->|JSON + Session Cookie| AUTH
    PY -->|JSON + X-API-Key| AUTH
    AUTH --> ENROLL
    AUTH --> CHECKIN
    AUTH --> LIVE
    ENROLL --> MATH
    CHECKIN --> MATH
    ENROLL --> SQLITE
    CHECKIN --> SQLITE
    LIVE --> SQLITE
    ENROLL -.-> MYSQL
    CHECKIN -.-> MYSQL
    LIVE -.-> MYSQL
```

---

## Key Features

### Role-Based Academic Portal
- **Administrator:** Register & manage students, staff, teachers, subjects, and classes; view system-wide student/staff/biometric coverage.
- **Teacher:** Manage assigned classes, inspect class rosters with biometric enrollment status, create attendance sessions, launch the **AI Face Scanner**, and audit verification methods (`FACE_WEB`, `FACE_PYTHON`, `MANUAL`) with confidence scores.
- **Student:** Enroll in available classes, check personal face profile status, and view attendance history.

### Complete AI Face Recognition Pipeline
- **Multi-Sample Enrollment:** Captures 3 webcam samples (or portrait photo upload) and stores an averaged **128-D numeric embedding** in `STUDENT_FACE_PROFILES` (raw personal images are never persisted to the repository or database).
- **Dual-Model Support:**
  - `faceapi-128d` — In-browser neural embeddings matched with **Euclidean distance** (`distance <= 0.52`).
  - `sface-128d` — Python OpenCV **YuNet + SFace ONNX** L2-normalized embeddings matched with **Cosine similarity** (`cosine >= 0.38`).
- **Attendance Integrity Controls:**
  - Verifies the matched student is enrolled in the target `CLASS_ID` (`ENROLLS` join).
  - Prevents double-marking on repeat camera frames (`alreadyMarked: true`).
  - Logs every verified and rejected attempt to `FACE_RECOGNITION_LOGS` with confidence %, metric score, client source, and timestamp.

---

## Quick Start

### Option 1: Instant Local Demo (Zero Database Setup — SQLite)

Requires **PHP 8.1+** with `pdo_sqlite` enabled (bundled in XAMPP or standard PHP installations).

```bash
git clone https://github.com/tomita-ichiro/Student-Attendance-Management-System.git
cd Student-Attendance-Management-System
php -S 127.0.0.1:8080
```

Open `http://127.0.0.1:8080/login.php`. On first request, `db_config.php` automatically creates `storage/sams_demo.sqlite` from `database/schema_sqlite.sql` with synthetic demo accounts:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Teacher (AI Scanner)** | `teacher@sams.local` | `demo1234` |
| **Administrator** | `admin@sams.local` | `demo1234` |
| **Student** | `student@sams.local` | `demo1234` |

> **Tip:** Even without a webcam, you can test full end-to-end enrollment, live vector matching, duplicate protection, and audit logging directly from **Face Enroll** and **AI Face Scan** using the built-in photo upload or camera-free verification simulator.

### Option 2: MySQL / MariaDB (XAMPP)

1. Import `database/schema_mysql.sql` into phpMyAdmin or MariaDB (`sams_db`).
2. Copy `.env.example` to `.env` and set:
   ```ini
   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=sams_db
   DB_USER=root
   DB_PASS=
   FACE_API_KEY=your-local-secret-key
   ```
3. Serve via XAMPP Apache or `php -S 127.0.0.1:8080`.

### Option 3: Python OpenCV Camera Client (`YuNet + SFace ONNX`)

```bash
python -m venv ai_service/.venv
# Windows PowerShell:
.\ai_service\.venv\Scripts\Activate.ps1
# Linux/macOS:
# source ai_service/.venv/bin/activate

pip install -r ai_service/requirements.txt

# Enroll a student from a portrait photo (or omit --image to capture 3 webcam frames)
python -m ai_service.cli --api-url http://127.0.0.1:8080 --api-key change-me-local-face-api-key enroll --student-id 1001 --image path/to/portrait.jpg

# Scan a live webcam feed (or pass --image path/to/frame.jpg for single-frame verification)
python -m ai_service.cli --api-url http://127.0.0.1:8080 --api-key change-me-local-face-api-key scan --class-id 1 --camera 0

# Inspect live class attendance status & audit log JSON
python -m ai_service.cli --api-url http://127.0.0.1:8080 --api-key change-me-local-face-api-key status --class-id 1
```

On first run, `SFaceEngine` automatically downloads the official OpenCV Model Zoo ONNX weights (`face_detection_yunet_2023mar.onnx` and `face_recognition_sface_2021dec.onnx`) into `ai_service/models/` (git-ignored).

---

## Face Recognition REST API

All API endpoints accept either an active **Teacher/Admin session cookie** or the **`X-API-Key`** header configured via `FACE_API_KEY`.

| Method | Endpoint | Purpose |
| :--- | :--- | :--- |
| `GET` | `/api/face-enroll.php` | List students and registered face profiles (`faceapi-128d`, `sface-128d`). |
| `POST` | `/api/face-enroll.php` | Enroll or update a student's averaged 128-D face embedding (`samples[]` or `embedding`). |
| `DELETE` | `/api/face-enroll.php` | Remove a student's stored face profile(s). |
| `POST` | `/api/face-attendance.php` | Verify a 128-D face probe against students enrolled in `classId`, mark attendance idempotently, and record an audit log entry. |
| `GET` | `/api/attendance-live.php` | Fetch live class KPIs, enrolled roster attendance status, confidence scores, and recent recognition audit events. |

---

## Automated Verification & CI

Both test suites run locally and automatically on every push via [`.github/workflows/ci.yml`](.github/workflows/ci.yml):

```bash
# 1. PHP syntax lint (all PHP files) + pure PHP vector math + live HTTP REST API E2E suite
php tests/test_php_e2e.php

# 2. Python OpenCV face math, cooldown tracker, and REST client unit tests
python -m pytest -v ai_service/tests
```

---

## Repository Structure

```text
├── api/                         # Secured JSON REST endpoints (auth, enroll, attendance, live roster)
├── ai_service/                  # Python OpenCV YuNet + SFace ONNX client, CLI, and pytest suite
├── css/                         # Role portal styles + face-ai.css scanner layout
├── database/                    # Unified SQLite & MySQL/MariaDB schemas with synthetic demo seed
├── includes/                    # Pure PHP 128-D biometric vector math engine
├── tests/                       # Automated PHP lint & live HTTP end-to-end integration tests
├── face-enroll-teacher.php      # In-browser 128-D face enrollment UI
├── face-attendance-teacher.php  # Real-time webcam / photo AI attendance scanner UI
├── db_config.php                # Unified PDO connector (.env loader + auto-bootstrapped SQLite)
├── login.php / logout.php       # Role-based authentication with bcrypt verification
└── .github/workflows/ci.yml     # Automated PHP 8.3 + Python 3.12 verification workflow
```

---

## Security & Privacy Notes

- **No Personal Biometric Photos Committed:** Only numeric 128-D embeddings are stored at runtime in local SQLite/MySQL tables; `.gitignore` explicitly blocks local datasets, `.sqlite` files, `.pkl` dumps, `.env` files, and downloaded ONNX weights.
- **No Hardcoded Production Secrets:** Database and API credentials load from environment variables / `.env` (see `.env.example`), and all demo accounts use synthetic placeholder identities with bcrypt password hashes.

---

## License

**All Rights Reserved.** This repository is a public portfolio fork of a UiTM academic team project; the original upstream repository carries no open-source license, so original team contributions remain under their respective authors' copyright.

