"""Unit tests for AI-SAMS Python face embedding math, cooldown throttling, and API client."""

from __future__ import annotations

import math
from typing import Any, Dict

import pytest

from ai_service.face_engine import (
    EMBEDDING_DIM,
    CooldownTracker,
    average_embeddings,
    cosine_similarity,
    l2_normalize,
)
from ai_service.sams_client import SamsApiClient, SamsApiError


def _make_vector(seed: int) -> list[float]:
    return [math.sin((i + 1) * (seed + 0.37)) for i in range(EMBEDDING_DIM)]


def test_l2_normalize_unit_norm() -> None:
    vec = _make_vector(7)
    normed = l2_normalize(vec)
    assert len(normed) == EMBEDDING_DIM
    magnitude = math.sqrt(sum(x * x for x in normed))
    assert math.isclose(magnitude, 1.0, rel_tol=1e-6)


def test_l2_normalize_rejects_bad_dimension_and_zero() -> None:
    with pytest.raises(ValueError):
        l2_normalize([0.1] * 64)
    with pytest.raises(ValueError):
        l2_normalize([0.0] * EMBEDDING_DIM)


def test_cosine_similarity_identical_and_orthogonal() -> None:
    v1 = l2_normalize(_make_vector(1))
    assert math.isclose(cosine_similarity(v1, v1), 1.0, rel_tol=1e-6)

    basis_a = [1.0] + [0.0] * (EMBEDDING_DIM - 1)
    basis_b = [0.0, 1.0] + [0.0] * (EMBEDDING_DIM - 2)
    assert math.isclose(cosine_similarity(basis_a, basis_b), 0.0, abs_tol=1e-6)


def test_average_embeddings_returns_normalized_centroid() -> None:
    base = _make_vector(3)
    perturbed = [x + 0.01 for x in base]
    avg = average_embeddings([base, perturbed])
    assert len(avg) == EMBEDDING_DIM
    assert cosine_similarity(avg, l2_normalize(base)) > 0.99


def test_cooldown_tracker_throttles_repeat_scans() -> None:
    tracker = CooldownTracker(cooldown_seconds=10.0)
    assert tracker.should_report(1001, now=100.0) is True
    assert tracker.should_report(1001, now=105.0) is False
    assert tracker.should_report(1002, now=105.0) is True
    assert tracker.should_report(1001, now=110.1) is True


class _FakeResponse:
    def __init__(self, status_code: int, body: Dict[str, Any]) -> None:
        self.status_code = status_code
        self._body = body
        self.text = str(body)

    def json(self) -> Dict[str, Any]:
        return self._body


class _FakeSession:
    def __init__(self, response: _FakeResponse) -> None:
        self.response = response
        self.last_call: Dict[str, Any] = {}

    def post(self, url: str, json: Dict[str, Any], headers: Dict[str, str], timeout: float) -> _FakeResponse:
        self.last_call = {"method": "POST", "url": url, "json": json, "headers": headers, "timeout": timeout}
        return self.response

    def get(self, url: str, params: Dict[str, Any], headers: Dict[str, str], timeout: float) -> _FakeResponse:
        self.last_call = {"method": "GET", "url": url, "params": params, "headers": headers, "timeout": timeout}
        return self.response


def test_sams_api_client_submits_face_checkin_with_api_key() -> None:
    fake_session = _FakeSession(_FakeResponse(200, {"status": "ok", "matched": True, "confidence": 95.2}))
    client = SamsApiClient(base_url="http://localhost:8088", api_key="secret-test-key", session=fake_session)  # type: ignore[arg-type]

    res = client.submit_face_checkin(class_id=1, embedding=l2_normalize(_make_vector(2)), attendance_date="2026-12-19")
    assert res["matched"] is True
    assert fake_session.last_call["url"] == "http://localhost:8088/api/face-attendance.php"
    assert fake_session.last_call["headers"]["X-API-Key"] == "secret-test-key"
    assert fake_session.last_call["json"]["model"] == "sface-128d"
    assert fake_session.last_call["json"]["clientSource"] == "python-opencv"


def test_sams_api_client_raises_on_http_error() -> None:
    fake_session = _FakeSession(_FakeResponse(401, {"status": "error", "message": "Unauthorized"}))
    client = SamsApiClient(base_url="http://localhost:8088", api_key="bad-key", session=fake_session)  # type: ignore[arg-type]

    with pytest.raises(SamsApiError) as exc_info:
        client.get_live_roster(class_id=1)
    assert exc_info.value.status_code == 401
