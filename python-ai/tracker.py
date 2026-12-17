# python-ai/tracker.py
from collections import deque
import time


class VehicleTracker:
    def __init__(self, max_history: int = 10, max_idle_seconds: float = 5.0):
        self.max_history = max_history
        self.max_idle_seconds = max_idle_seconds
        self.histories: dict[int, deque] = {}
        self.last_seen: dict[int, float] = {}

    def update(self, track_id: int, center: tuple[int, int]) -> tuple[tuple[int, int] | None, tuple[int, int]]:
        """
        Menyimpan titik tengah terbaru untuk track_id.
        Mengembalikan (titik_sebelumnya, titik_sekarang).
        """
        now = time.time()
        if track_id not in self.histories:
            self.histories[track_id] = deque(maxlen=self.max_history)

        prev_center = self.histories[track_id][-1] if self.histories[track_id] else None
        self.histories[track_id].append(center)
        self.last_seen[track_id] = now
        return prev_center, center

    def cleanup(self):
        """Menghapus track_id yang sudah lama keluar dari frame agar memori hemat."""
        now = time.time()
        expired = [tid for tid, t in self.last_seen.items() if (now - t) > self.max_idle_seconds]
        for tid in expired:
            self.histories.pop(tid, None)
            self.last_seen.pop(tid, None)
