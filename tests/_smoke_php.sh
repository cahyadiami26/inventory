#!/usr/bin/env bash
# Deskripsi singkat skrip smoke-test (lihat docs/progress.md bagian Pengujian).
# Skrip ini membutuhkan PHP CLI + MySQL. Jalankan dari root proyek:
#   DB_NAME=stokflow_test bash tests/_smoke_php.sh
set -euo pipefail
PHP_BIN="${PHP_BIN:-php}"
echo "1) Lint syntax PHP..."
find app config database public index.php router.php -name '*.php' -print0 | xargs -0 -n1 "$PHP_BIN" -l >/dev/null
echo "   OK"
echo "2) Instalasi database uji..."
"$PHP_BIN" database/install.php --cli
echo "3) Verifikasi halaman login..."
"$PHP_BIN" -r '
$_SERVER["REQUEST_METHOD"]="GET"; $_GET=["r"=>"login"]; $_SERVER["SCRIPT_NAME"]="/index.php";
ob_start(); require "index.php"; $out=ob_get_clean();
if (!str_contains($out, "Masuk ke Sistem")) { fwrite(STDERR, "Login page tidak sesuai\n"); exit(1); }
echo "   Login page OK\n";
'
echo "Smoke test selesai."
