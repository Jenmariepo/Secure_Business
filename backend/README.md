# SecureBusiness

Plataforma de seguridad empresarial ejecutada con Laravel 12. Incluye el panel web integrado, API REST multiempresa, gestión de activos e incidentes, análisis de vulnerabilidades y riesgos, auditoría, informes y SecureAI.

## Documentación

- [Instalación y operación](docs/INSTALACION_Y_OPERACION.md)
- [Arquitectura y flujos](docs/ARQUITECTURA_Y_FLUJOS.md)
- [Diccionario de datos](docs/DICCIONARIO_DE_DATOS.md)
- [Monitorización e instalador de Windows](docs/AGENTE_MONITOREO.md)

## Inicio local

```text
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Abre `http://127.0.0.1:8000/securebusiness/`. Para habilitar SecureAI, configura `SECUREAI_KEY` en el archivo `.env`. No subas `.env`, credenciales ni la base de datos local al repositorio.
