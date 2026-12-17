# python-ai/api_client.py
import requests


class PhpApiClient:
    def __init__(self, base_url: str, api_key: str, timeout: int = 5):
        self.base_url = base_url.rstrip("/")
        self.headers = {
            "Content-Type": "application/json",
            "X-API-Key": api_key,
        }
        self.timeout = timeout

    def send_camera_status(self, camera_role: str, status: str) -> bool:
        url = f"{self.base_url}/api/camera-status.php"
        payload = {"camera_role": camera_role, "status": status}
        try:
            res = requests.post(url, json=payload, headers=self.headers, timeout=self.timeout)
            return res.status_code == 200
        except requests.RequestException as exc:
            print(f"[API] Gagal kirim status {camera_role}: {exc}")
            return False

    def send_detection(self, payload: dict) -> dict:
        """Digunakan pada Tahap 10 untuk mengirim deteksi kendaraan ke PHP."""
        url = f"{self.base_url}/api/vehicle-detection.php"
        try:
            res = requests.post(url, json=payload, headers=self.headers, timeout=self.timeout)
            return res.json()
        except requests.RequestException as exc:
            print(f"[API] Gagal kirim deteksi: {exc}")
            return {"status": "error", "message": str(exc)}
