# Configurar SecureBusiness

SecureBusiness es una aplicación Laravel 12 con el panel web integrado en `public/securebusiness/` y una API multiempresa.

## Requisitos

- PHP 8.2 o superior, Composer y extensiones habituales de Laravel.
- SQLite para desarrollo local o MySQL para un servidor compartido.
- .NET 8 Desktop Runtime en cada PC Windows que vaya a usar el agente de monitoreo.

## Primera instalación

Desde esta carpeta, instala dependencias, crea `.env` a partir de `.env.example`, genera la clave y aplica las migraciones:

```text
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --no-reload
```

Abre `http://127.0.0.1:8000/securebusiness/`. El seeder crea cuentas de demostración; cambia sus contraseñas antes de usar datos reales.

## Actualizar una instalación existente

Ejecuta `php artisan migrate` para aplicar migraciones nuevas sin borrar datos. En Windows con Herd, puedes hacer doble clic en `Actualizar-Monitorizacion.bat` para aplicar la migración de monitoreo sin abrir una consola.

## Monitoreo de activos

Registra un activo y, desde el panel **Activos**, prepara el paquete Windows. Extrae el ZIP en el equipo supervisado, abre `SecureBusinessMonitor.exe` y aprueba la instalación. El servidor debe poder recibir la conexión del agente y usar HTTPS para conexiones fuera del mismo equipo. Consulta [docs/AGENTE_MONITOREO.md](docs/AGENTE_MONITOREO.md).

## Datos sensibles

No publiques `.env`, claves de API, credenciales ni `database/database.sqlite`. En despliegues, configura `APP_DEBUG=false`, HTTPS, copias de seguridad y cuentas de administración con contraseñas seguras. Configura `SECUREAI_KEY` localmente para habilitar las funciones de SecureAI.
