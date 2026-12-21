<?php
/**
 * Her sayfanın başında çağrılan başlangıç dosyası:
 * oturum, veritabanı bağlantısı ve yardımcı fonksiyonlar.
 */
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_start();

date_default_timezone_set('Europe/Istanbul');

require_once __DIR__ . '/../config/veritabani.php';
require_once __DIR__ . '/fonksiyonlar.php';
