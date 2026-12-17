            <footer class="mt-auto py-3 px-4 bg-white border-top text-muted small d-flex justify-content-between">
                <span>&copy; <?= date('Y') ?> Janti Park Vehicle Monitoring System</span>
                <span>Pembaruan otomatis aktif</span>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('show');
        });
        document.getElementById('sidebarClose')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.remove('show');
        });
    </script>
</body>
</html>
