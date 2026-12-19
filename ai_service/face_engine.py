"""OpenCV YuNet + SFace ONNX face detection and 128-D embedding extraction."""

from __future__ import annotations

import math
import time
import urllib.request
from dataclasses import dataclass
from pathlib import Path
from typing import Iterable, List, Optional, Sequence, Tuple

import numpy as np

YUNET_MODEL_NAME = "face_detection_yunet_2023mar.onnx"
SFACE_MODEL_NAME = "face_recognition_sface_2021dec.onnx"

YUNET_MODEL_URL = (
    "https://github.com/opencv/opencv_zoo/raw/main/models/"
    "face_detection_yunet/face_detection_yunet_2023mar.onnx"
)
SFACE_MODEL_URL = (
    "https://github.com/opencv/opencv_zoo/raw/main/models/"
    "face_recognition_sface/face_recognition_sface_2021dec.onnx"
)

EMBEDDING_DIM = 128


@dataclass(frozen=True)
class DetectedFace:
    """Single detected face bounding box, detection score, and 128-D L2-normalized embedding."""

    bbox: Tuple[int, int, int, int]
    det_score: float
    embedding: List[float]


def l2_normalize(vector: Sequence[float]) -> List[float]:
    """Return an L2-normalized 128-D embedding list."""
    arr = np.asarray(vector, dtype=np.float64).reshape(-1)
    if arr.size != EMBEDDING_DIM:
        raise ValueError(f"Expected {EMBEDDING_DIM}-D vector, got {arr.size}-D.")
    if not np.all(np.isfinite(arr)):
        raise ValueError("Vector contains NaN or infinite values.")
    norm = float(np.linalg.norm(arr))
    if norm <= 1e-12:
        raise ValueError("Cannot normalize a zero-magnitude vector.")
    return (arr / norm).tolist()


def cosine_similarity(vec_a: Sequence[float], vec_b: Sequence[float]) -> float:
    """Compute cosine similarity in [-1.0, 1.0] between two 128-D embeddings."""
    a = np.asarray(vec_a, dtype=np.float64).reshape(-1)
    b = np.asarray(vec_b, dtype=np.float64).reshape(-1)
    if a.size != b.size or a.size == 0:
        raise ValueError("Vectors must have identical non-zero length.")
    denom = float(np.linalg.norm(a) * np.linalg.norm(b))
    if denom <= 1e-12:
        return 0.0
    sim = float(np.dot(a, b) / denom)
    return max(-1.0, min(1.0, sim))


def average_embeddings(samples: Iterable[Sequence[float]]) -> List[float]:
    """Average multiple 128-D samples and return a unit-length L2-normalized embedding."""
    normalized = [np.asarray(l2_normalize(s), dtype=np.float64) for s in samples]
    if not normalized:
        raise ValueError("At least one embedding sample is required.")
    mean_vec = np.mean(np.stack(normalized, axis=0), axis=0)
    return l2_normalize(mean_vec.tolist())


class CooldownTracker:
    """Prevents spamming the attendance API with repeated frames of the same student."""

    def __init__(self, cooldown_seconds: float = 10.0) -> None:
        if cooldown_seconds < 0:
            raise ValueError("cooldown_seconds must be non-negative.")
        self.cooldown_seconds = float(cooldown_seconds)
        self._last_seen: dict[int, float] = {}

    def should_report(self, student_id: int, now: Optional[float] = None) -> bool:
        ts = time.monotonic() if now is None else float(now)
        prev = self._last_seen.get(student_id)
        if prev is not None and (ts - prev) < self.cooldown_seconds:
            return False
        self._last_seen[student_id] = ts
        return True

    def reset(self) -> None:
        self._last_seen.clear()


def ensure_models(models_dir: Optional[Path] = None) -> Tuple[Path, Path]:
    """Ensure official OpenCV Zoo YuNet and SFace ONNX weights exist locally."""
    target_dir = models_dir or (Path(__file__).resolve().parent / "models")
    target_dir.mkdir(parents=True, exist_ok=True)

    yunet_path = target_dir / YUNET_MODEL_NAME
    sface_path = target_dir / SFACE_MODEL_NAME

    if not yunet_path.exists():
        urllib.request.urlretrieve(YUNET_MODEL_URL, yunet_path)
    if not sface_path.exists():
        urllib.request.urlretrieve(SFACE_MODEL_URL, sface_path)

    return yunet_path, sface_path


class SFaceEngine:
    """Cross-platform OpenCV YuNet detector + SFace 128-D face recognizer."""

    def __init__(
        self,
        models_dir: Optional[Path] = None,
        score_threshold: float = 0.75,
        nms_threshold: float = 0.3,
    ) -> None:
        import cv2  # Imported lazily so pure-math tests work without GUI dependencies

        self._cv2 = cv2
        yunet_path, sface_path = ensure_models(models_dir)
        self._detector = cv2.FaceDetectorYN.create(
            str(yunet_path),
            "",
            (320, 320),
            score_threshold,
            nms_threshold,
            5000,
        )
        self._recognizer = cv2.FaceRecognizerSF.create(str(sface_path), "")

    def extract_faces(self, bgr_image: np.ndarray) -> List[DetectedFace]:
        """Detect faces in a BGR image and return normalized 128-D SFace embeddings."""
        if bgr_image is None or bgr_image.ndim != 3:
            raise ValueError("Expected a 3-channel BGR image array.")

        height, width = bgr_image.shape[:2]
        self._detector.setInputSize((width, height))
        _, raw_faces = self._detector.detect(bgr_image)

        if raw_faces is None or len(raw_faces) == 0:
            return []

        results: List[DetectedFace] = []
        for face in raw_faces:
            aligned = self._recognizer.alignCrop(bgr_image, face)
            feat = self._recognizer.feature(aligned)
            embedding = l2_normalize(feat.reshape(-1).tolist())
            x, y, w, h = [int(round(float(v))) for v in face[:4]]
            score = float(face[-1])
            if math.isfinite(score):
                results.append(DetectedFace(bbox=(x, y, w, h), det_score=score, embedding=embedding))

        return results

    def extract_from_file(self, image_path: Path) -> List[DetectedFace]:
        """Load an image file from disk and extract all detected face embeddings."""
        img = self._cv2.imread(str(image_path))
        if img is None:
            raise FileNotFoundError(f"Could not read image file: {image_path}")
        return self.extract_faces(img)
