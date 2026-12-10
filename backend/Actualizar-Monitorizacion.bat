@echo off
setlocal
cd /d "%~dp0"

set "PHP_EXE=%USERPROFILE%\.config\herd\bin\php85\php.exe"
if not exist "%PHP_EXE%" set "PHP_EXE=php"

echo Aplicando migraciones de SecureBusiness...
"%PHP_EXE%" artisan migrate
set "RESULT=%ERRORLEVEL%"

if not "%RESULT%"=="0" (
    echo.
    echo La migracion fallo. Revisa el mensaje anterior y verifica que PHP y la base de datos esten disponibles.
) else (
    echo.
    echo Migraciones aplicadas correctamente.
)

pause
exit /b %RESULT%
