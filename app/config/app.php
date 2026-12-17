<?php
// app/config/app.php

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Janti Park Vehicle Monitoring System');
// Sesuaikan BASE_URL dengan folder di Laragon (misal: http://localhost/janti-park/public)
define('BASE_URL', 'http://localhost:8080/janti-park-1/public');


// Konfigurasi Session yang Aman
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}
