"""Command-line interface for AI-SAMS Python OpenCV (YuNet + SFace) camera client."""

from __future__ import annotations

import argparse
import json
import sys
import time
from pathlib import Path
from typing import List

from .face_engine import CooldownTracker, SFaceEngine
from .sams_client import SamsApiClient


def cmd_enroll(args: argparse.Namespace) -> int:
    engine = SFaceEngine()
    client = SamsApiClient(base_url=args.api_url, api_key=args.api_key)
    samples: List[List[float]] = []

    if args.image:
        faces = engine.extract_from_file(Path(args.image))
        if not faces:
            print("Error: No face detected in image.", file=sys.stderr)
            return 1
        # Select highest-confidence face
        best = max(faces, key=lambda f: f.det_score)
        samples.append(best.embedding)
    else:
        import cv2

        cap = cv2.VideoCapture(args.camera)
        if not cap.isOpened():
            print(f"Error: Unable to open camera index {args.camera}.", file=sys.stderr)
            return 1
        try:
            print(f"Capturing {args.samples} face samples from camera {args.camera}...")
            while len(samples) < args.samples:
                ok, frame = cap.read()
                if not ok:
                    continue
                faces = engine.extract_faces(frame)
                if faces:
                    best = max(faces, key=lambda f: f.det_score)
                    samples.append(best.embedding)
                    print(f"  Captured sample {len(samples)}/{args.samples} (det_score={best.det_score:.3f})")
                    time.sleep(0.35)
        finally:
            cap.release()

    result = client.enroll_student(student_id=args.student_id, samples=samples, model="sface-128d")
    print(json.dumps(result, indent=2))
    return 0


def cmd_scan(args: argparse.Namespace) -> int:
    engine = SFaceEngine()
    client = SamsApiClient(base_url=args.api_url, api_key=args.api_key)

    if args.image:
        faces = engine.extract_from_file(Path(args.image))
        if not faces:
            print("No face detected in image.")
            return 0
        for idx, face in enumerate(faces, start=1):
            res = client.submit_face_checkin(
                class_id=args.class_id,
                embedding=face.embedding,
                attendance_date=args.date,
                model="sface-128d",
                client_source="python-opencv",
            )
            print(f"[Face #{idx}] {json.dumps(res)}")
        return 0

    import cv2

    cap = cv2.VideoCapture(args.camera)
    if not cap.isOpened():
        print(f"Error: Unable to open camera index {args.camera}.", file=sys.stderr)
        return 1

    cooldown = CooldownTracker(cooldown_seconds=args.cooldown)
    print(f"Live OpenCV SFace scan started for class #{args.class_id}. Press Ctrl+C to stop.")
    try:
        while True:
            ok, frame = cap.read()
            if not ok:
                time.sleep(0.1)
                continue
            faces = engine.extract_faces(frame)
            for face in faces:
                res = client.submit_face_checkin(
                    class_id=args.class_id,
                    embedding=face.embedding,
                    attendance_date=args.date,
                    model="sface-128d",
                    client_source="python-opencv",
                )
                if res.get("matched"):
                    sid = int(res["student"]["studentId"])
                    if cooldown.should_report(sid):
                        print(
                            f"[VERIFIED] #{sid} {res['student']['name']} "
                            f"({res['confidence']}% | {res['message']})"
                        )
                else:
                    print(f"[UNMATCHED] score={res.get('score')} ({res.get('message')})")
            time.sleep(args.interval)
    except KeyboardInterrupt:
        print("\nScanner stopped.")
    finally:
        cap.release()

    return 0


def cmd_status(args: argparse.Namespace) -> int:
    client = SamsApiClient(base_url=args.api_url, api_key=args.api_key)
    res = client.get_live_roster(class_id=args.class_id, attendance_date=args.date, model="sface-128d")
    print(json.dumps(res, indent=2))
    return 0


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(description="AI-SAMS OpenCV YuNet + SFace Attendance Client")
    parser.add_argument("--api-url", default=None, help="Base URL of AI-SAMS PHP server (default: http://127.0.0.1:8080)")
    parser.add_argument("--api-key", default=None, help="FACE_API_KEY value (default: env FACE_API_KEY)")

    sub = parser.add_subparsers(dest="command", required=True)

    p_enroll = sub.add_parser("enroll", help="Enroll a student's face profile via image or webcam")
    p_enroll.add_argument("--student-id", type=int, required=True)
    p_enroll.add_argument("--image", type=str, default=None, help="Path to portrait photo (JPG/PNG)")
    p_enroll.add_argument("--camera", type=int, default=0, help="Webcam index when --image is omitted")
    p_enroll.add_argument("--samples", type=int, default=3, help="Number of webcam samples to average")
    p_enroll.set_defaults(func=cmd_enroll)

    p_scan = sub.add_parser("scan", help="Scan a photo or live webcam feed and mark attendance")
    p_scan.add_argument("--class-id", type=int, required=True)
    p_scan.add_argument("--date", type=str, default=None, help="Attendance date (YYYY-MM-DD)")
    p_scan.add_argument("--image", type=str, default=None, help="Path to single test frame")
    p_scan.add_argument("--camera", type=int, default=0, help="Webcam index when --image is omitted")
    p_scan.add_argument("--interval", type=float, default=1.0, help="Seconds between webcam recognition polls")
    p_scan.add_argument("--cooldown", type=float, default=10.0, help="Per-student console log cooldown in seconds")
    p_scan.set_defaults(func=cmd_scan)

    p_status = sub.add_parser("status", help="Display live attendance roster for a class")
    p_status.add_argument("--class-id", type=int, required=True)
    p_status.add_argument("--date", type=str, default=None, help="Attendance date (YYYY-MM-DD)")
    p_status.set_defaults(func=cmd_status)

    return parser


def main(argv: List[str] | None = None) -> int:
    parser = build_parser()
    args = parser.parse_args(argv)
    return int(args.func(args))


if __name__ == "__main__":
    raise SystemExit(main())
