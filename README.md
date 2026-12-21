# Janti Park Vehicle Monitoring System

Sistem monitoring dan pengelolaan parkir berbasis web dengan **Automatic Vehicle Counting** menggunakan **YOLO**, **OpenCV**, dan **Object Tracking (ByteTrack)** yang terintegrasi dengan **PHP Native**, **MySQL**, dan **Bootstrap 5**.

## Fitur Utama

- **Deteksi & Penghitungan Otomatis (AI)**: Mengenali kategori **Motor, Mobil, Mini Bus** (dan mendukung custom training untuk **Kereta Kelinci**) menggunakan virtual counting line dan Tracking ID unik.
- **Dashboard Real-Time**: Kartu statistik, status kamera & AI, notifikasi **AREA PARKIR PENUH**, serta grafik **Chart.js** yang diperbarui otomatis setiap 5 detik melalui **Fetch API**.
- **Transaksi Masuk & Keluar**: Mendukung pencatatan otomatis dari kamera AI maupun pencatatan manual sebagai cadangan, dengan *snapshot* tarif saat kendaraan masuk.
- **Pembayaran Flat & Struk Thermal**: Mendukung **Tunai** (kalkulasi kembalian otomatis) dan **QRIS Statis** (wajib centang verifikasi penjaga), anti-pembayaran ganda, serta cetak struk siap printer thermal 58mm/80mm.
- **CRUD & Audit Trail**: Pengelolaan data kendaraan, tarif, kapasitas, pengguna, pembatalan transaksi aman (transaksi lunas tidak dapat dihapus), dan pencatatan `activity_logs`.
- **Laporan Kendaraan & Keuangan**: Rekap harian/bulanan, rincian per kategori, pemisahan Tunai/QRIS, dan siap cetak.
- **Keamanan**: PHP PDO Prepared Statements, Password Hashing (Bcrypt), PHP Session, proteksi CSRF & XSS, pembatasan role (`admin` / `penjaga`), dan autentikasi `X-API-Key` pada REST API.

## Teknologi

- **Frontend**: HTML5 Semantic, CSS3, JavaScript Vanilla, Bootstrap 5, Chart.js
- **Backend**: PHP Native (PDO, Session), MySQL (InnoDB)
- **AI & Computer Vision**: Python 3.13, OpenCV, Ultralytics YOLO, ByteTrack, Flask
- **Server Lokal**: Laragon (Apache + MySQL)

## Akun Default & Tarif Awal

| Role | Username | Password Default |
| :--- | :--- | :--- |
| Admin | `admin` | `password` |
| Penjaga | `penjaga` | `password` |

*(Wajib segera ganti password melalui menu **Manajemen User** sebelum pemakaian nyata).*

| Kategori | Tarif Flat |
| :--- | :--- |
| Motor | Rp2.000 |
| Mobil | Rp5.000 |
| Kereta Kelinci | Rp15.000 |
| Mini Bus | Rp15.000 |

## Panduan Instalasi Lokal (Laragon)

### 1. Instalasi Laragon
- Unduh dan instal **Laragon** di Windows.
- Letakkan folder proyek ini di `C:\laragon\www\janti-park-1`.
- Jalankan Laragon lalu klik **Start All** (pastikan **Apache** dan **MySQL** aktif).

### 2. Pembuatan Database MySQL
- Buka **phpMyAdmin** (`http://localhost:8080/phpmyadmin` — sesuaikan port Apache Laragon Anda).
- Buat database baru bernama **`janti_park_db`** (collation `utf8mb4_unicode_ci`).

### 3. Import File SQL
- Pilih database `janti_park_db` → tab **Import**.
- Pilih file `database/janti_park_db.sql` → klik **Import** (atau paste isinya di tab **SQL** → **Go**).

### 4. Konfigurasi Koneksi PHP
- Buka `app/config/app.php`, sesuaikan `BASE_URL` dengan alamat & port Laragon Anda:
  ```php
  define('BASE_URL', 'http://localhost:8080/janti-park-1/public');
  ```
- Buka `app/config/database.php`, sesuaikan `$username` dan `$password` MySQL Anda.

### 5. Instalasi Python
- Instal **Python 3.13** (centang opsi *Add Python to PATH*).
- Jika komputer memiliki lebih dari satu versi Python, gunakan perintah `py -3.13`.

### 6. Instalasi Dependency Python
Buka terminal dan jalankan:
```powershell
cd C:\laragon\www\janti-park-1\python-ai
py -3.13 -m pip install -r requirements.txt
```

### 7. Instalasi Model YOLO & Custom Training (`kereta_kelinci`)
- Model bawaan **`yolov8n.pt`** otomatis diunduh saat `main.py` pertama kali dijalankan (mendeteksi `motor`, `mobil`, dan `mini_bus`).
- Karena model bawaan COCO **belum memiliki kelas `kereta_kelinci`**, untuk menambahkannya:
  1. Kumpulkan foto & beri label (`motor`, `mobil`, `kereta_kelinci`, `mini_bus`) menggunakan Roboflow/LabelImg.
  2. Ekspor dataset ke `python-ai/models/dataset/`.
  3. Salin `python-ai/models/data.yaml.example` menjadi `python-ai/models/data.yaml`.
  4. Jalankan training (disarankan di Google Colab jika tanpa GPU):
     ```powershell
     yolo detect train data=models/data.yaml model=yolov8n.pt epochs=50 imgsz=640
     ```
  5. Salin hasil `runs/detect/train/weights/best.pt` ke `python-ai/models/janti_park_best.pt`. Sistem akan otomatis memakainya.

### 8. Menjalankan Server PHP
- Pastikan **Apache** dan **MySQL** di Laragon aktif.
- Buka browser: **`http://localhost:8080/janti-park-1/public/`**.

### 9. Menjalankan Sistem AI
Buka terminal di folder `python-ai/` dan jalankan:
```powershell
py -3.13 main.py
```
Server stream video lokal berjalan di `http://127.0.0.1:5000` dan otomatis mengirim *heartbeat* status serta hasil deteksi ke REST API PHP.

### 10. Menghubungkan Webcam / CCTV RTSP
- Untuk **webcam laptop/USB**, atur `"source": "0"` atau `"1"` di `python-ai/main.py` (dan di menu **Monitoring Kamera** → *Atur Kamera & Garis Hitung*).
- Untuk **CCTV IP (RTSP)**, ubah `"source"` menjadi URL RTSP kamera, misalnya:
  `rtsp://user:password@192.168.1.100:554/stream1`

### 11. Pengujian Kamera Masuk & Keluar
- Jika hanya memiliki **1 webcam** saat pengujian, biarkan `USE_SINGLE_WEBCAM = True` di `python-ai/main.py` (mengaktifkan kamera `masuk`).
- Jika sudah memiliki **2 sumber kamera berbeda** (2 webcam atau webcam + RTSP), ubah menjadi `USE_SINGLE_WEBCAM = False`.
- Buka menu **Monitoring Kamera** di web dan arahkan kendaraan/video kendaraan melewati garis kuning virtual.
- Pastikan transaksi otomatis masuk ke menu **Transaksi Parkir** (`entry_source = ai_camera`).

## Konfigurasi Tambahan Sebelum Produksi

1. Unggah gambar QRIS resmi Janti Park ke `public/assets/images/qris-janti-park.png`.
2. Ganti `ai_api_key` di tabel `parking_settings` dan samakan nilainya dengan `API_KEY` di `python-ai/main.py`.
3. Ganti password akun default `admin` dan `penjaga`.

## Keterbatasan Sistem Saat Ini

- **Belum Mendukung ANPR/OCR Plat Nomor**: Kamera AI baru mengidentifikasi *kategori* kendaraan, bukan membaca teks plat nomor.
- **Belum Menyimpan Foto Snapshot Otomatis**: Kolom `snapshot_path` sudah tersedia di database, tetapi penyimpanan file `.jpg` ke `uploads/snapshots/` belum diaktifkan di `main.py`.
- **QRIS Statis**: Konfirmasi pembayaran QRIS masih memerlukan verifikasi manual penjaga terhadap notifikasi/mutasi merchant.
- **Kategori `kereta_kelinci`**: Membutuhkan custom dataset dan custom training sebelum dapat dikenali otomatis oleh YOLO.
- **Rekaman Keamanan**: Untuk bukti video 24 jam (misalnya kasus kehilangan kendaraan), tetap disarankan menggunakan NVR/rekaman kontinu CCTV RTSP terpisah.

### Pembacaan Plat Nomor Otomatis (ANPR / OCR)
- Instal dependency tambahan di folder `python-ai/`:
  ```powershell
  py -3.13 -m pip install easyocr

### Deteksi Plat Nomor Otomatis (ANPR / EasyOCR)

1. Install dependency EasyOCR:
   - Windows: `py -3.13 -m pip install easyocr`
   - macOS/Linux: `pip3 install easyocr`
2. Download model deteksi plat nomor YOLOv8 (`best.pt`) dari [Hugging Face — Koushim/yolov8-license-plate-detection](https://huggingface.co/Koushim/yolov8-license-plate-detection) (tab **Files and versions**).
3. Rename file tersebut menjadi **`plate_best.pt`**, lalu simpan di:
   ```text
   python-ai/models/plate_best.pt
