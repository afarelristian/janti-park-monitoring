# python-ai/detector.py
import os
from ultralytics import YOLO

# Pemetaan kelas COCO bawaan YOLO ke kategori Janti Park
COCO_CLASS_MAP = {
    "motorcycle": "motor",
    "car": "mobil",
    "bus": "mini_bus",
    # "truck" sengaja tidak dihitung kecuali dibutuhkan
}

# Pemetaan kelas jika sudah memakai custom model (janti_park_best.pt)
CUSTOM_CLASS_MAP = {
    "motor": "motor",
    "mobil": "mobil",
    "kereta_kelinci": "kereta_kelinci",
    "mini_bus": "mini_bus",
}


class VehicleDetector:
    def __init__(self, model_path: str = "models/janti_park_best.pt", conf_threshold: float = 0.4):
        self.conf_threshold = conf_threshold

        if os.path.isfile(model_path):
            print(f"[YOLO] Memuat CUSTOM model: {model_path}")
            self.model = YOLO(model_path)
            self.is_custom = True
            self.class_map = CUSTOM_CLASS_MAP
        else:
            print("[YOLO] Custom model belum ditemukan. Menggunakan model bawaan: yolov8n.pt")
            print("[YOLO] Catatan: Kelas 'kereta_kelinci' membutuhkan custom training terlebih dahulu.")
            self.model = YOLO("yolov8n.pt")
            self.is_custom = False
            self.class_map = COCO_CLASS_MAP

    def detect_and_track(self, frame) -> list[dict]:
        """
        Mendeteksi dan melacak kendaraan pada 1 frame video.
        Mengembalikan daftar dictionary berisi tracking_id, category, confidence, bbox, center.
        """
        results = self.model.track(
            source=frame,
            persist=True,
            conf=self.conf_threshold,
            tracker="bytetrack.yaml",
            verbose=False,
        )

        detections = []
        if not results or results[0].boxes is None:
            return detections

        boxes = results[0].boxes
        names = self.model.names

        for box in boxes:
            # Lewati jika objek belum mendapat Tracking ID
            if box.id is None:
                continue

            cls_id = int(box.cls[0].item())
            raw_name = str(names.get(cls_id, "")).lower().strip()

            if raw_name not in self.class_map:
                continue

            category = self.class_map[raw_name]
            track_id = int(box.id[0].item())
            conf = float(box.conf[0].item())
            x1, y1, x2, y2 = map(int, box.xyxy[0].tolist())
            cx = (x1 + x2) // 2
            cy = (y1 + y2) // 2

            detections.append({
                "tracking_id": track_id,
                "category": category,
                "confidence": round(conf, 4),
                "bbox": (x1, y1, x2, y2),
                "center": (cx, cy),
            })

        return detections
