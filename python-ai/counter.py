# python-ai/counter.py
class LineCounter:
    def __init__(self, line_coords: tuple[int, int, int, int], direction: str = "top_to_bottom"):
        self.x1, self.y1, self.x2, self.y2 = line_coords
        self.direction = direction
        self.counted_ids: set[int] = set()
        self.total_counted: int = 0

    def check_crossing(
        self,
        track_id: int,
        prev_center: tuple[int, int] | None,
        curr_center: tuple[int, int],
    ) -> bool:
        """
        Mengembalikan True hanya SEKALI saat objek melewati garis sesuai arah yang ditentukan.
        """
        if prev_center is None or track_id in self.counted_ids:
            return False

        px, py = prev_center
        cx, cy = curr_center

        # Garis horizontal menggunakan rata-rata Y; garis vertikal menggunakan rata-rata X
        line_y = (self.y1 + self.y2) / 2.0
        line_x = (self.x1 + self.x2) / 2.0

        crossed = False
        if self.direction == "top_to_bottom":
            crossed = (py < line_y <= cy)
        elif self.direction == "bottom_to_top":
            crossed = (py > line_y >= cy)
        elif self.direction == "left_to_right":
            crossed = (px < line_x <= cx)
        elif self.direction == "right_to_left":
            crossed = (px > line_x >= cx)

        if crossed:
            self.counted_ids.add(track_id)
            self.total_counted += 1
            return True

        return False
