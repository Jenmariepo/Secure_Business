# SecureBusiness

Aplicación web de seguridad empresarial construida con Laravel 12. El repositorio contiene el backend completo y el panel web integrado.

- Aplicación Laravel y frontend integrado: [backend/](backend/)
- Guía de instalación: [backend/SECUREBUSINESS-SETUP.md](backend/SECUREBUSINESS-SETUP.md)
- Monitorización de equipos Windows: [backend/docs/AGENTE_MONITOREO.md](backend/docs/AGENTE_MONITOREO.md)

El frontend experimental independiente no se incluye; el panel conectado a Laravel está en `backend/public/securebusiness/`.

## Inicio rápido

Desde `backend/`, instala dependencias, configura `.env`, ejecuta migraciones y seeders e inicia Laravel:

```text
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --no-reload
```

Abre `http://127.0.0.1:8000/securebusiness/`. Las credenciales de demostración están documentadas en la guía; cámbialas antes de usar datos reales.

No se versionan `.env`, credenciales, la base SQLite local, dependencias `vendor/` ni cachés generadas.