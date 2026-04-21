@echo off
cd /d "%~dp0"
echo Mengaktifkan EcommerceBJL pada port 8000...
start cmd /k "cd EcommerceBJL && php artisan serve --port=8000"

echo Mengaktifkan AdminEcommerce pada port 8001...
start cmd /k "cd AdminEcommerce && php artisan serve --port=8001"

echo Kedua server berhasil dijalankan di masing-masing port!
exit
