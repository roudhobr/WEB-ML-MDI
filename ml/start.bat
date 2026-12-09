@echo off
setlocal
cd /d "%~dp0"

if not exist ".venv\Scripts\python.exe" (
    echo [1/2] Membuat virtual environment dan memasang dependensi...
    python -m venv .venv || goto :error
    ".venv\Scripts\python.exe" -m pip install --upgrade pip
    ".venv\Scripts\python.exe" -m pip install -r requirements.txt || goto :error
)

echo [2/2] Menjalankan layanan inferensi di http://127.0.0.1:8001
".venv\Scripts\python.exe" -m uvicorn server:app --host 127.0.0.1 --port 8001
goto :eof

:error
echo.
echo Gagal menyiapkan environment Python. Pastikan Python 3.11/3.12 sudah ada di PATH.
pause
