@echo off
echo ========================================================
echo Starting EcommerceBJL and AdminEcommerce Servers
echo ========================================================

echo 1. Starting EcommerceBJL Laravel Server (Port 8000)...
start "EcommerceBJL - Laravel (Port 8000)" cmd /k "cd /d "%~dp0EcommerceBJL" && php artisan serve"

echo 2. Starting EcommerceBJL Vite Server...
start "EcommerceBJL - Vite" cmd /k "cd /d "%~dp0EcommerceBJL" && npm run dev"

echo 3. Starting AdminEcommerce Laravel Server (Port 8001)...
start "AdminEcommerce - Laravel (Port 8001)" cmd /k "cd /d "%~dp0AdminEcommerce" && php artisan serve --port=8001"

echo 4. Starting AdminEcommerce Vite Server...
start "AdminEcommerce - Vite" cmd /k "cd /d "%~dp0AdminEcommerce" && npm run dev"

echo ========================================================
echo All services have been launched in separate windows!
echo ========================================================
