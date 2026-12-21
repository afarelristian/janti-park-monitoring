# python-ai/plate_reader.py
import os
import re
import cv2
import easyocr
from ultralytics import YOLO

# Pola dasar plat nomor Indonesia: contoh "AD 1234 XY", "AB 99", "B 1234 XYZ"
PLATE_REGEX = re.compile(r"^[A-Z]{1,2}\s?\d{1,4}\s?[A-Z]{0,3}$")


class PlateReader:
    def __init__(self, plate_model_path: str = "models/plate_best.pt", use_gpu: bool = False):
        print("[ANPR] Memuat EasyOCR...")
        self.reader = easyocr.Reader(["en"], gpu=use_gpu)
        self.plate_model = None

        if os.path.isfile(plate_model_path):
            print(f"[ANPR] Memuat model deteksi plat: {plate_model_path}")
            self.plate_model = YOLO(plate_model_path)
        else:
            print("[ANPR] models/plate_best.pt belum ada. Menggunakan crop area bawah kendaraan.")

    def _preprocess(self, img):
        """Meningkatkan kontras agar karakter plat lebih mudah dibaca."""
        if img is None or img.size == 0:
            return None
        gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
        # Perbesar jika gambar plat terlalu kecil
        h, w = gray.shape[:2]
        if w < 180:
            scale = 180.0 / max(1, w)
            gray = cv2.resize(gray, None, fx=scale, fy=scale, interpolation=cv2.INTER_CUBIC)
        gray = cv2.bilateralFilter(gray, 9, 75, 75)
        return gray

    def _clean_text(self, raw_text: str) -> str:
        text = re.sub(r"[^A-Z0-9\s]", "", raw_text.upper()).strip()
        text = re.sub(r"\s+", " ", text)
        return text

    def read_plate(self, frame, vehicle_bbox: tuple[int, int, int, int]) -> str | None:
        """
        Membaca nomor polisi dari bounding box kendaraan (x1, y1, x2, y2).
        Mengembalikan string plat (contoh: 'AD 1234 XY') atau None jika tidak terbaca.
        """
        vx1, vy1, vx2, vy2 = vehicle_bbox
        fh, fw = frame.shape[:2]
        vx1, vy1 = max(0, vx1), max(0, vy1)
        vx2, vy2 = min(fw, vx2), min(fh, vy2)

        vehicle_crop = frame[vy1:vy2, vx1:vx2]
        if vehicle_crop.size == 0:
            return None

        # 1. Tentukan crop area plat
        if self.plate_model is not None:
            res = self.plate_model(vehicle_crop, conf=0.35, verbose=False)
            if res and res[0].boxes is not None and len(res[0].boxes) > 0:
                px1, py1, px2, py2 = map(int, res[0].boxes[0].xyxy[0].tolist())
                plate_crop = vehicle_crop[py1:py2, px1:px2]
            else:
                return None
        else:
            # Fallback: fokus ke 45% bagian bawah kendaraan tempat plat berada
            vh = vehicle_crop.shape[0]
            plate_crop = vehicle_crop[int(vh * 0.55):vh, :]

        processed = self._preprocess(plate_crop)
        if processed is None:
            return None

        # 2. Jalankan OCR
        results = self.reader.readtext(
            processed,
            allowlist="ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ",
            detail=1,
        )

        # Cari teks dengan confidence tertinggi yang menyerupai format plat Indonesia
        candidates = []
        for (_, text, conf) in results:
            cleaned = self._clean_text(text)
            if len(cleaned) >= 4 and conf >= 0.35:
                is_plate_pattern = bool(PLATE_REGEX.match(cleaned))
                candidates.append((is_plate_pattern, conf, cleaned))

        if not candidates:
            return None

        # Prioritaskan yang cocok pola plat Indonesia, lalu confidence tertinggi
        candidates.sort(key=lambda item: (item[0], item[1]), reverse=True)
        return candidates[0][2]
