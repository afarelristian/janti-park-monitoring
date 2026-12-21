# python-ai/main.py
import time
import threading
import cv2
from plate_reader import PlateReader
from flask import Flask, Response
from camera import CameraStream
from detector import VehicleDetector
from tracker import VehicleTracker
from counter import LineCounter
from api_client import PhpApiClient

# ==========================================================
# KONFIGURASI UTAMA (Sesuaikan dengan Laragon & Kameramu)
# ==========================================================
PHP_BASE_URL = "http://localhost:8080/janti-park-1"
API_KEY = "jp_ai_secret_key_ganti_saat_produksi_2026"
MODEL_PATH = "models/janti_park_best.pt"  # Otomatis fallback ke yolov8n.pt jika belum ada

# Jika laptop hanya punya 1 webcam, set True agar kamera 'masuk' saja yang aktif
USE_SINGLE_WEBCAM = False

CAMERA_CONFIGS = {
    "masuk": {
        "source": "1",  # Ubah ke "rtsp://user:pass@ip:554/stream" untuk CCTV
        "line": (0, 300, 640, 300),
        "direction": "top_to_bottom",
    },
    "keluar": {
        "source": "0",
        "line": (0, 300, 640, 300),
        "direction": "bottom_to_top",
    },
}

api = PhpApiClient(PHP_BASE_URL, API_KEY)
app = Flask(__name__)

plate_reader = PlateReader(plate_model_path="models/plate_best.pt", use_gpu=False)

# Inisialisasi modul per kamera
active_roles = ["masuk"] if USE_SINGLE_WEBCAM else ["masuk", "keluar"]
streams = {}
detectors = {}
trackers = {}
counters = {}

for role in active_roles:
    cfg = CAMERA_CONFIGS[role]
    streams[role] = CameraStream(role, cfg["source"], cfg["line"])
    detectors[role] = VehicleDetector(model_path=MODEL_PATH, conf_threshold=0.4)
    trackers[role] = VehicleTracker(max_history=10, max_idle_seconds=5.0)
    counters[role] = LineCounter(cfg["line"], cfg["direction"])


def heartbeat_worker():
    while True:
        for role in active_roles:
            status = "online" if streams[role].is_connected else "offline"
            api.send_camera_status(role, status)
        time.sleep(10)


def process_and_stream(role: str):
    cam = streams[role]
    detector = detectors[role]
    tracker = trackers[role]
    counter = counters[role]
    cam.connect()

    frame_idx = 0
    while True:
        ok, frame = cam.read_frame()
        if not ok:
            cam.reconnect_with_delay(2.0)
            continue

        frame_idx += 1
        detections = detector.detect_and_track(frame)

        for det in detections:
            tid = det["tracking_id"]
            cat = det["category"]
            conf = det["confidence"]
            x1, y1, x2, y2 = det["bbox"]
            cx, cy = det["center"]

            prev_center, curr_center = tracker.update(tid, (cx, cy))
            crossed = counter.check_crossing(tid, prev_center, curr_center)

            # Kirim ke REST API PHP tepat sekali saat melewati garis hitung
            if crossed:
                plate_number = plate_reader.read_plate(frame, (x1, y1, x2, y2))
                payload = {
                    "camera_role": role,
                    "tracking_id": str(tid),
                    "vehicle_category": cat,
                    "confidence": conf,
                    "plate_number": plate_number,
                }
                print(f"[{role.upper()}] MELEWATI GARIS -> {payload}")
                resp = api.send_detection(payload)
                print(f"[{role.upper()}] Respon PHP: {resp}")

            # Gambar bounding box, ID, label, dan titik tengah
            color = (0, 255, 0) if tid not in counter.counted_ids else (255, 165, 0)
            cv2.rectangle(frame, (x1, y1), (x2, y2), color, 2)
            label = f"{cat} #{tid} ({conf:.2f})"
            cv2.putText(frame, label, (x1, max(20, y1 - 8)), cv2.FONT_HERSHEY_SIMPLEX, 0.55, color, 2)
            cv2.circle(frame, (cx, cy), 4, (0, 0, 255), -1)

        # Bersihkan track lama tiap 30 frame
        if frame_idx % 30 == 0:
            tracker.cleanup()

        # Tampilkan counter lokal di pojok kanan atas
        cv2.putText(
            frame,
            f"COUNT: {counter.total_counted}",
            (460, 28),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.75,
            (0, 255, 255),
            2,
        )

        _, buffer = cv2.imencode(".jpg", frame)
        yield (
            b"--frame\r\n"
            b"Content-Type: image/jpeg\r\n\r\n" + buffer.tobytes() + b"\r\n"
        )


@app.route("/video_feed/<role>")
def video_feed(role: str):
    if role not in streams:
        return f"Kamera '{role}' tidak aktif (USE_SINGLE_WEBCAM={USE_SINGLE_WEBCAM})", 404
    return Response(process_and_stream(role), mimetype="multipart/x-mixed-replace; boundary=frame")


if __name__ == "__main__":
    t = threading.Thread(target=heartbeat_worker, daemon=True)
    t.start()
    print(f"Janti Park AI Server berjalan di http://127.0.0.1:5000 (Kamera aktif: {active_roles})")
    app.run(host="127.0.0.1", port=5000, threaded=True)
