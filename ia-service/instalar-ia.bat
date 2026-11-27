@echo off
setlocal
cd /d "%~dp0"

python --version >nul 2>&1
if errorlevel 1 (
  echo No se encontro Python. Instala Python 3.10, 3.11 o 3.12 y activa "Add Python to PATH".
  pause
  exit /b 1
)

if not exist ".venv\Scripts\python.exe" python -m venv .venv
if errorlevel 1 goto error

".venv\Scripts\python.exe" -m pip install --upgrade pip
if errorlevel 1 goto error
".venv\Scripts\python.exe" -m pip install -r requirements.txt
if errorlevel 1 goto error

echo.
echo IA instalada. Ejecuta iniciar-ia.bat para iniciar el servicio.
pause
exit /b 0

:error
echo No se pudo instalar la IA. Revisa Python, la conexion a internet y vuelve a intentarlo.
pause
exit /b 1
