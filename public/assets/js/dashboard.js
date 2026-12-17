// public/assets/js/dashboard.js
document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.DASHBOARD_CONFIG;
    if (!cfg) return;

    const formatRupiah = (angka) => {
        return 'Rp' + Number(angka || 0).toLocaleString('id-ID');
    };

    const formatKategori = (kat) => {
        const map = {
            motor: 'Motor',
            mobil: 'Mobil',
            kereta_kelinci: 'Kereta Kelinci',
            mini_bus: 'Mini Bus'
        };
        return map[kat] || kat;
    };

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    // Inisialisasi Grafik
    const trafficChart = new Chart(document.getElementById('trafficChart'), {
        type: 'bar',
        data: {
            labels: cfg.initialData.charts.labels,
            datasets: [
                { label: 'Masuk', data: cfg.initialData.charts.masuk, backgroundColor: '#0d6efd' },
                { label: 'Keluar', data: cfg.initialData.charts.keluar, backgroundColor: '#0dcaf0' }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    const categoryChart = new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: ['Motor', 'Mobil', 'Kereta Kelinci', 'Mini Bus'],
            datasets: [{
                data: cfg.initialData.charts.kategori,
                backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#dc3545']
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    const revenueChart = new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: cfg.initialData.charts.labels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: cfg.initialData.charts.pendapatan,
                borderColor: '#198754',
                backgroundColor: 'rgba(25, 135, 84, 0.12)',
                fill: true,
                tension: 0.3
            }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });

    // Polling Fetch API setiap 5 detik
    async function refreshDashboard() {
        try {
            const res = await fetch(cfg.apiUrl, { cache: 'no-store' });
            if (!res.ok) return;
            const json = await res.json();
            if (json.status !== 'success') return;

            const d = json.data;
            const s = d.summary;

            document.getElementById('statMasuk').textContent = s.masuk_hari_ini;
            document.getElementById('statKeluar').textContent = s.keluar_hari_ini;
            document.getElementById('statSedangParkir').textContent = s.sedang_parkir;
            document.getElementById('statSisaKapasitas').textContent = s.sisa_kapasitas;
            document.getElementById('statPersentase').textContent = s.persentase;
            document.getElementById('statPendapatan').textContent = formatRupiah(s.pendapatan_hari_ini);
            document.getElementById('lastUpdated').textContent = d.updated_at;

            const bar = document.getElementById('capacityBar');
            bar.style.width = Math.min(100, s.persentase) + '%';
            bar.className = 'progress-bar ' + (s.persentase >= 90 ? 'bg-danger' : 'bg-primary');

            document.getElementById('capacityAlert').classList.toggle('d-none', !s.is_full);

            // Status AI & Kamera
            const aiOnline = d.ai_status === 'online';
            const aiText = document.getElementById('aiStatusText');
            const aiBadge = document.getElementById('aiStatusBadge');
            aiText.textContent = aiOnline ? 'Aktif (Online)' : 'Standby / Offline';
            aiText.className = aiOnline ? 'text-success' : 'text-secondary';
            aiBadge.textContent = d.ai_status.toUpperCase();
            aiBadge.className = 'badge ' + (aiOnline ? 'bg-success' : 'bg-secondary');

            d.cameras.forEach((cam) => {
                const el = document.getElementById('camStatus-' + cam.camera_role);
                if (el) {
                    el.textContent = cam.live_status.toUpperCase();
                    el.className = 'badge ' + (cam.live_status === 'online' ? 'bg-success' : 'bg-danger');
                }
            });

            // Update Chart
            trafficChart.data.labels = d.charts.labels;
            trafficChart.data.datasets[0].data = d.charts.masuk;
            trafficChart.data.datasets[1].data = d.charts.keluar;
            trafficChart.update('none');

            categoryChart.data.datasets[0].data = d.charts.kategori;
            categoryChart.update('none');

            revenueChart.data.labels = d.charts.labels;
            revenueChart.data.datasets[0].data = d.charts.pendapatan;
            revenueChart.update('none');

            // Update Tabel Aktivitas Terbaru
            const tbody = document.getElementById('recentActivitiesBody');
            if (d.recent_activities.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas kendaraan.</td></tr>';
            } else {
                tbody.innerHTML = d.recent_activities.map((row) => {
                    const jam = row.entry_time ? row.entry_time.substring(11, 16) : '-';
                    const stClass = row.status === 'sedang_parkir' ? 'bg-warning text-dark' : (row.status === 'selesai' ? 'bg-success' : 'bg-secondary');
                    const payClass = row.payment_status === 'lunas' ? 'bg-success' : 'bg-danger';
                    return `<tr>
                        <td class="fw-semibold">${escapeHtml(row.transaction_code)}</td>
                        <td>${escapeHtml(formatKategori(row.vehicle_category))}</td>
                        <td>${escapeHtml(jam)}</td>
                        <td><span class="badge ${stClass}">${escapeHtml(row.status.replace('_', ' '))}</span></td>
                        <td><span class="badge ${payClass}">${escapeHtml(row.payment_status.replace('_', ' '))}</span></td>
                    </tr>`;
                }).join('');
            }
        } catch (err) {
            console.error('Gagal memperbarui dashboard:', err);
        }
    }

    setInterval(refreshDashboard, 5000);
});
