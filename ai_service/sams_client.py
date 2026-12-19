"""Typed HTTP client for AI-SAMS PHP Face Recognition REST API."""

from __future__ import annotations

import os
from typing import Any, Dict, List, Optional, Sequence

import requests


class SamsApiError(RuntimeError):
    """Raised when the AI-SAMS PHP API returns a non-success HTTP status."""

    def __init__(self, status_code: int, message: str) -> None:
        super().__init__(f"AI-SAMS API error ({status_code}): {message}")
        self.status_code = status_code


class SamsApiClient:
    """Communicates with api/face-enroll.php, api/face-attendance.php, and api/attendance-live.php."""

    def __init__(
        self,
        base_url: Optional[str] = None,
        api_key: Optional[str] = None,
        timeout: float = 10.0,
        session: Optional[requests.Session] = None,
    ) -> None:
        self.base_url = (base_url or os.getenv("SAMS_API_URL") or "http://127.0.0.1:8080").rstrip("/")
        self.api_key = api_key or os.getenv("FACE_API_KEY") or "change-me-local-face-api-key"
        self.timeout = float(timeout)
        self.session = session or requests.Session()

    def _headers(self) -> Dict[str, str]:
        return {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-API-Key": self.api_key,
        }

    def _handle_response(self, resp: requests.Response) -> Dict[str, Any]:
        try:
            data = resp.json()
        except ValueError as exc:
            raise SamsApiError(resp.status_code, resp.text[:300]) from exc

        if resp.status_code >= 400:
            raise SamsApiError(resp.status_code, str(data.get("message", resp.text[:200])))
        return data

    def enroll_student(
        self,
        student_id: int,
        samples: Sequence[Sequence[float]],
        model: str = "sface-128d",
    ) -> Dict[str, Any]:
        """Enroll or update a student's 128-D face embedding."""
        payload = {
            "studentId": int(student_id),
            "model": model,
            "samples": [list(map(float, s)) for s in samples],
        }
        resp = self.session.post(
            f"{self.base_url}/api/face-enroll.php",
            json=payload,
            headers=self._headers(),
            timeout=self.timeout,
        )
        return self._handle_response(resp)

    def submit_face_checkin(
        self,
        class_id: int,
        embedding: Sequence[float],
        attendance_date: Optional[str] = None,
        model: str = "sface-128d",
        client_source: str = "python-opencv",
    ) -> Dict[str, Any]:
        """Submit a detected face embedding to verify and mark class attendance."""
        payload: Dict[str, Any] = {
            "classId": int(class_id),
            "model": model,
            "embedding": [float(x) for x in embedding],
            "clientSource": client_source,
        }
        if attendance_date:
            payload["attendanceDate"] = attendance_date

        resp = self.session.post(
            f"{self.base_url}/api/face-attendance.php",
            json=payload,
            headers=self._headers(),
            timeout=self.timeout,
        )
        return self._handle_response(resp)

    def get_live_roster(
        self,
        class_id: int,
        attendance_date: Optional[str] = None,
        model: str = "sface-128d",
    ) -> Dict[str, Any]:
        """Fetch live class attendance summary, roster, and recent recognition logs."""
        params: Dict[str, Any] = {"classId": int(class_id), "model": model}
        if attendance_date:
            params["date"] = attendance_date

        resp = self.session.get(
            f"{self.base_url}/api/attendance-live.php",
            params=params,
            headers=self._headers(),
            timeout=self.timeout,
        )
        return self._handle_response(resp)
