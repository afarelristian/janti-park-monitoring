# python-ai/camera_test.py
import time
import threading
import cv2
from flask import Flask, Response
from camera import CameraStream
from api_client import PhpApiClient

PHP_BASE_URL = "http://localhost:8080/janti-park-1"
API_KEY = "jp_ai_secret_key_ganti_saat_produksi_2026"

# Jika hanya punya 1 webcam di laptop, set kedua source ke "0" saat pengujian awal
CAMERAS = {
    "masuk": CameraStream("masuk", "0", (0, 300, 640, 300)),
    "keluar": CameraStream("keluar", "0", (0, 300, 640, 300)),
}

api = PhpApiClient(PHP_BASE_URL, API_KEY)
app = Flask(__name__)


def heartbeat_worker():
    while True:
        for role, cam in CAMERAS.items():
            status = "online" if cam.is_connected else "offline"
            api.send_camera_status(role, status)
        time.sleep(10)


def generate_mjpeg(role: str):
    cam = CAMERAS[role]
    cam.connect()
    while True:
        ok, frame = cam.read_frame()
        if not ok:
            cam.reconnect_with_delay(2.0)
            continue
        _, buffer = cv2.imencode(".jpg", frame)
        yield (
            b"--frame\r\n"
            b"Content-Type: image/jpeg\r\n\r\n" + buffer.tobytes() + b"\r\n"
        )


@app.route("/video_feed/<role>")
def video_feed(role: str):
    if role not in CAMERAS:
        return "Kamera tidak ditemukan", 404
    return Response(generate_mjpeg(role), mimetype="multipart/x-mixed-replace; boundary=frame")


if __name__ == "__main__":
    t = threading.Thread(target=heartbeat_worker, daemon=True)
    t.start()
    print("Server stream kamera berjalan di http://127.0.0.1:5000")
    app.run(host="127.0.0.1", port=5000, threaded=True)
