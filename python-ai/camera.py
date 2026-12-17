# python-ai/camera.py
import time
import cv2


class CameraStream:
    def __init__(self, role: str, source: str, line_coords=(0, 300, 640, 300)):
        self.role = role
        self.raw_source = str(source).strip()
        # Jika angka (mis. "0", "1"), ubah ke int untuk webcam
        self.source = int(self.raw_source) if self.raw_source.isdigit() else self.raw_source
        self.line_coords = line_coords
        self.cap = None
        self.is_connected = False

    def connect(self) -> bool:
        self.release()
        # Gunakan CAP_DSHOW di Windows untuk webcam agar lebih stabil
        if isinstance(self.source, int):
            self.cap = cv2.VideoCapture(self.source, cv2.CAP_DSHOW)
        else:
            self.cap = cv2.VideoCapture(self.source)

        if self.cap is not None and self.cap.isOpened():
            self.cap.set(cv2.CAP_PROP_FRAME_WIDTH, 640)
            self.cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 480)
            self.is_connected = True
            print(f"[{self.role.upper()}] Terhubung ke sumber: {self.raw_source}")
            return True

        self.is_connected = False
        print(f"[{self.role.upper()}] Gagal membuka kamera: {self.raw_source}")
        return False

    def read_frame(self):
        if self.cap is None or not self.cap.isOpened():
            self.is_connected = False
            return False, None

        ok, frame = self.cap.read()
        if not ok or frame is None:
            self.is_connected = False
            return False, None

        # Gambar garis bantu virtual counting line
        x1, y1, x2, y2 = self.line_coords
        cv2.line(frame, (x1, y1), (x2, y2), (0, 255, 255), 2)
        cv2.putText(
            frame,
            f"KAMERA {self.role.upper()} - ONLINE",
            (10, 28),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.7,
            (0, 255, 0),
            2,
        )
        return True, frame

    def reconnect_with_delay(self, delay: float = 2.0) -> bool:
        time.sleep(delay)
        return self.connect()

    def release(self):
        if self.cap is not None:
            self.cap.release()
            self.cap = None
        self.is_connected = False
