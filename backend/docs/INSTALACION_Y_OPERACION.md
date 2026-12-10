# Instalación y operación local

## Requisitos

- PHP 8.2 o posterior, con PDO para el motor elegido, OpenSSL, Mbstring, Tokenizer, XML, Ctype, Fileinfo y cURL.
- Composer 2.
- MySQL 8+ (opcional; SQLite es suficiente para desarrollo y pruebas).
- Laravel Herd o un servidor PHP compatible.

## Primer inicio con la base local

Desde PowerShell, en la raíz `SecureBusiness-Laravel`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database/database.sqlite
php artisan migrate --seed
php artisan serve --no-reload
```

Abre `http://127.0.0.1:8000/securebusiness`. La cuenta de demostración creada por los seeders es `admin@securebusiness.test` / `ChangeMe-2026!`; cámbiala antes de compartir el entorno. La base de pruebas PHPUnit es SQLite en memoria y no debe borrar los datos de demostración.

Para ejecutar la suite existente y el contexto de organización añadido: `php artisan test`.

## Usar MySQL

1. Crea una base de datos y un usuario MySQL con permisos sobre esa base.
2. Copia `.env.mysql.example` a `.env` o sustituye únicamente las variables `DB_*` de tu `.env` existente. No reemplaces el `.env` activo sin guardar una copia.
3. Completa host, base, usuario y contraseña reales; configura también `APP_KEY` con `php artisan key:generate` si aún está vacío.
4. Ejecuta `php artisan config:clear`, luego `php artisan migrate --seed`.
5. Inicia el servidor con `php artisan serve --no-reload`.

No ejecutes `migrate:fresh` en una base con información que quieras conservar: ese comando elimina todas las tablas.

## Correo y recuperación de contraseña

El `.env.example` usa `MAIL_MAILER=log`, que escribe los mensajes de recuperación en `storage/logs/laravel.log` y no los envía por correo. Para envío real, configura `MAIL_MAILER=smtp`, host, puerto, usuario, clave, cifrado y remitente. Después ejecuta `php artisan config:clear`.

## SecureAI

SecureAI es opcional. Para habilitarlo, define `SECUREAI_KEY`, `SECUREAI_URL`, `SECUREAI_MODEL` y `SECUREAI_TIMEOUT` en `.env`, y ejecuta `php artisan config:clear`. No guardes la clave en el JavaScript ni la publiques en el repositorio. Sin clave, el panel y la API funcionan, pero las consultas externas devolverán un error de configuración.

## Archivos y mantenimiento

Las evidencias se guardan en el disco privado de Laravel y se descargan mediante la API autenticada. Haz copias de seguridad de la base y de `storage/app/private`. En producción, desactiva `APP_DEBUG`, sirve la aplicación por HTTPS, ejecuta `php artisan optimize`, configura un worker de cola y restringe el acceso al archivo `.env`.
