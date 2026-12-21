import os
import re
import cv2
import easyocr
from ultralytics import YOLO


class PlateReader:
    def __init__(self, plate_model_path="models/plate_best.pt", use_gpu=False, languages=None):
        self.languages = languages or ["en"]
        self.plate_model = None
        if os.path.exists(plate_model_path):
            print(f"[ANPR] Memuat model plat kustom: {plate_model_path}")
            self.plate_model = YOLO(plate_model_path)
        else:
            print("[ANPR] Model plate_best.pt belum ada, pakai mode crop otomatis bumper bawah.")

        print("[ANPR] Memuat EasyOCR...")
        self.reader = easyocr.Reader(self.languages, gpu=use_gpu)
        print("[ANPR] EasyOCR siap.")

    def _clean_plate(self, texts):
        joined = " ".join(texts).upper()
        joined = re.sub(r"[^A-Z0-9 ]", "", joined)
        joined = re.sub(r"\s+", " ", joined).strip()

        # Pola plat nomor Indonesia: 1-2 huruf, 1-4 angka, 0-3 huruf
        compact = joined.replace(" ", "")
        match = re.search(r"([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})", compact)
        if not match:
            return None

        prefix, number, suffix = match.groups()
        parts = [p for p in (prefix, number, suffix) if p]
        return " ".join(parts)

    def _crop_plate_area(self, frame, bbox):
        h_frame, w_frame = frame.shape[:2]
        x1, y1, x2, y2 = map(int, bbox)
        x1, y1 = max(0, x1), max(0, y1)
        x2, y2 = min(w_frame, x2), min(h_frame, y2)

        vehicle_crop = frame[y1:y2, x1:x2]
        if vehicle_crop.size == 0:
            return None

        if self.plate_model is not None:
            results = self.plate_model.predict(vehicle_crop, conf=0.3, verbose=False)
            if results and len(results[0].boxes) > 0:
                best = max(results[0].boxes, key=lambda b: float(b.conf[0]))
                px1, py1, px2, py2 = map(int, best.xyxy[0].tolist())
                px1, py1 = max(0, px1), max(0, py1)
                px2, py2 = min(vehicle_crop.shape[1], px2), min(vehicle_crop.shape[0], py2)
                plate_crop = vehicle_crop[py1:py2, px1:px2]
                if plate_crop.size > 0:
                    return plate_crop

        # Fallback: fokus ke area tengah-bawah bumper (hindari lampu & logo atas)
        vh, vw = vehicle_crop.shape[:2]
        cy1 = int(vh * 0.52)
        cy2 = int(vh * 0.92)
        cx1 = int(vw * 0.18)
        cx2 = int(vw * 0.82)
        return vehicle_crop[cy1:cy2, cx1:cx2]

    def _run_ocr(self, image):
        results = self.reader.readtext(
            image,
            allowlist="ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ",
            paragraph=False,
            mag_ratio=1.5,
            text_threshold=0.3,
            low_text=0.2,
            link_threshold=0.2,
        )
        raw_log = [(text, round(float(conf), 2)) for (_, text, conf) in results]
        tokens = [text for (_, text, conf) in results if conf >= 0.1]
        return raw_log, self._clean_plate(tokens)

    def read_plate(self, frame, bbox):
        crop = self._crop_plate_area(frame, bbox)
        if crop is None or crop.size == 0:
            print("[ANPR RAW] crop kosong")
            return None

        # Perbesar potongan plat + tambah padding tepi agar huruf tepi (B / XYZ) jelas
        h, w = crop.shape[:2]
        scale = max(2.0, 96.0 / max(1, h))
        crop_up = cv2.resize(crop, None, fx=scale, fy=scale, interpolation=cv2.INTER_CUBIC)
        crop_up = cv2.copyMakeBorder(crop_up, 12, 12, 16, 16, cv2.BORDER_REPLICATE)

        # Pass 1: warna asli yang sudah diperbesar
        raw1, plate1 = self._run_ocr(crop_up)
        print(f"[ANPR RAW #1 color] {raw1}")
        if plate1:
            print(f"[ANPR PLATE] {plate1}")
            return plate1

        # Pass 2: grayscale + invert (huruf hitam di atas putih)
        gray = cv2.cvtColor(crop_up, cv2.COLOR_BGR2GRAY)
        inverted = cv2.bitwise_not(gray)
        raw2, plate2 = self._run_ocr(inverted)
        print(f"[ANPR RAW #2 invert] {raw2}")
        print(f"[ANPR PLATE] {plate2}")
        return plate2

