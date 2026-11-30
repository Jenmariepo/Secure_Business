# SecureBusiness

Plataforma empresarial de gestión de ciberseguridad. Este repositorio reúne el prototipo de interfaz web y el backend Laravel.

## Componentes

- **Frontend:** prototipo responsive hecho con HTML, CSS y JavaScript nativo. Abre `index.html` en un navegador moderno. La interfaz utiliza datos de demostración.
- **Backend:** código Laravel ubicado en [backend/](backend/), con API REST, gestión multiempresa, activos, incidentes, vulnerabilidades, riesgos, auditoría, informes, SecureAI y módulos de registro, licencias, suscripciones y términos.

## Configurar el backend

El directorio `backend/` contiene código de aplicación, no un proyecto Laravel completo. Para ejecutarlo:

1. Crea una instalación Laravel 11 o 12 y habilita la API con `php artisan install:api`.
2. Copia las carpetas `app/`, `config/`, `database/`, `resources/`, `routes/` y `tests/` de `backend/` al proyecto Laravel, conservando los archivos base que no estén incluidos aquí.
3. Instala las dependencias de exportación:

   ```bash
   composer require barryvdh/laravel-dompdf maatwebsite/excel
   ```

4. Configura MySQL y SecureAI en `.env`; consulta [backend/README.md](backend/README.md) para los valores requeridos y los alias de middleware.
5. Ejecuta las migraciones y los seeders:

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

## Alcance

El frontend es un prototipo y todavía no está conectado al backend. El backend no procesa pagos ni incluye `vendor/`, credenciales o el framework Laravel. Revisa la guía de [backend/README.md](backend/README.md) antes de configurar un entorno.

