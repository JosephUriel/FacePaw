@echo off
setlocal
cd /d "%~dp0"
if not exist ".venv\Scripts\python.exe" (
  echo Primero ejecuta instalar-ia.bat para instalar el servicio Python y el modelo.
  pause
  exit /b 1
)

set MASCOTAS_AI_KEY=
set HF_HUB_DISABLE_XET=1
".venv\Scripts\python.exe" -m uvicorn main:app --host 127.0.0.1 --port 8000
