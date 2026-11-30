# SecureBusiness — Backend Laravel

Backend de referencia para SecureBusiness, basado en el análisis entregado: Laravel MVC, PHP, MySQL, API REST, SaaS multiempresa y SecureAI mediante API externa.

> Este paquete contiene el código de aplicación para incorporarlo a un proyecto Laravel limpio. No incluye `vendor/`, el framework ni credenciales. No es un instalador autónomo.

## Requisitos
- PHP 8.2 o superior y Composer.
- MySQL 8+.
- Laravel 11/12.
- Extensiones PHP habituales de Laravel (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`).

## Instalación

```bash
composer create-project laravel/laravel securebusiness
cd securebusiness
php artisan install:api
```

Copia las carpetas `app/`, `database/`, `routes/`, `resources/` y `tests/` de este paquete sobre las del proyecto Laravel. Conserva los archivos base que no estén incluidos aquí.

Instala los paquetes para exportaciones:

```bash
composer require barryvdh/laravel-dompdf maatwebsite/excel
```

Configura `.env` con MySQL, correo y SecureAI. Ejemplo:

```env
APP_NAME=SecureBusiness
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=securebusiness
DB_USERNAME=root
DB_PASSWORD=
FILESYSTEM_DISK=local
SECUREAI_URL=https://api.openai.com/v1/chat/completions
SECUREAI_KEY=
SECUREAI_MODEL=gpt-4o-mini
SECUREAI_TIMEOUT=30
```

Añade a `config/services.php`:

```php
'secureai' => [
    'url' => env('SECUREAI_URL'),
    'key' => env('SECUREAI_KEY'),
    'model' => env('SECUREAI_MODEL', 'gpt-4o-mini'),
    'timeout' => (int) env('SECUREAI_TIMEOUT', 30),
],
```

En Laravel 11/12, registra middleware en `bootstrap/app.php` dentro de `withMiddleware`:

```php
$middleware->alias([
    'organization' => \App\Http\Middleware\SetActiveOrganization::class,
    'permission' => \App\Http\Middleware\CheckPermission::class,
]);
```

Para API con tokens, `php artisan install:api` instala/configura Sanctum. Verifica que `User` use `Laravel\Sanctum\HasApiTokens`.

Ejecuta:

```bash
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

## Primer acceso de demostración
El seeder crea tres organizaciones y un superadministrador global:
- Correo: `admin@securebusiness.test`
- Contraseña: `ChangeMe-2026!`

Cambia esa contraseña inmediatamente en cualquier entorno distinto a pruebas. El seeder también crea usuarios de ejemplo para las tres empresas con contraseña `ChangeMe-2026!`.

## Reglas importantes de arquitectura
1. Toda tabla con datos empresariales lleva `organization_id`, directamente o a través de una relación validada.
2. Las consultas se limitan a la organización activa del usuario. No confíes en `organization_id` enviado por el navegador.
3. Las relaciones entre activos, incidentes, vulnerabilidades, departamentos, evidencias y usuarios se validan dentro de la misma organización.
4. SecureAI solo recibe datos recuperados por Laravel después de validar usuario, permiso y organización. Nunca recibe acceso SQL.
5. Evidencias se guardan en disco privado; no se debe exponer `storage/app` públicamente.
6. Los registros de auditoría no tienen endpoints de edición ni eliminación.
7. Los pagos, suscripciones, escaneo automático, antivirus, firewall e IDS no están implementados porque están fuera del alcance inicial descrito.

## API principal
Todas las rutas API, excepto login/registro/recuperación, requieren `auth:sanctum`. Las rutas empresariales requieren `organization` y permisos. Enviar `X-Organization-ID` con una organización a la que el usuario pertenezca.

- `POST /api/auth/register` (registro de empresa y administrador), `/api/auth/login`, `/api/auth/logout`, `/api/auth/forgot-password`, `/api/auth/reset-password`
- `/api/organizations`, `/api/users`, `/api/departments`
- `/api/assets`, `/api/incidents`, `/api/vulnerabilities`, `/api/risks`
- `/api/alerts`, `/api/audit-logs`, `/api/reports/security`, `/api/reports/security.pdf`, `/api/reports/security.xlsx`
- `POST /api/secure-ai/analyze`, `POST /api/secure-ai/ask`

Respuestas JSON con códigos HTTP convencionales. Validaciones retornan `422`; no autenticado `401`; sin permiso `403`; recurso no encontrado o fuera de la organización `404`.

## Antes de producción
Configura HTTPS, `APP_DEBUG=false`, políticas de contraseñas y correo, rate limits, backups cifrados, retención de evidencias, monitoreo, revisión legal de privacidad y pruebas de penetración. Define el proveedor y contrato de SecureAI. Ajusta la política de unicidad de email si el negocio cambia: este diseño usa email global único para permitir inicio de sesión global.

## Arquitectura modular añadida

La plataforma incorpora módulos funcionales independientes bajo `app/Modules/`. Cada módulo contiene sus controladores, modelos, servicios y archivo de rutas. `routes/api.php` actúa como punto de composición e incluye las rutas de cada módulo; así se pueden ampliar o mantener funciones sin concentrar toda la lógica en un único controlador.

| Módulo | Responsabilidad |
|---|---|
| `Registration` | Alta pública de una empresa y su administrador, aceptación de términos, licencia de prueba y suscripción inicial. |
| `Licensing` | Emisión, consulta, historial, estado, vencimiento, características y límite de usuarios de licencias. |
| `Subscriptions` | Catálogo de planes, suscripción actual e histórica, solicitud de cambio y cancelación. |
| `Legal` | Publicación/versionado de términos y registro auditable de aceptación. |
| `Dashboard` | Indicadores consolidados de seguridad, licencia y suscripción de la organización activa. |

Los módulos existentes de seguridad (activos, incidentes, vulnerabilidades, riesgos, alertas, auditoría y SecureAI) continúan en `app/Models`, `app/Http/Controllers/Api` y `app/Services`, siguiendo el MVC de Laravel. Se pueden migrar gradualmente a módulos dedicados sin romper las rutas actuales.

## Paneles nuevos y sus APIs

Los paneles son pantallas del frontend; este backend proporciona los endpoints y datos para alimentarlos.

### Panel de registro y licencia
- `GET /api/terms/current`: muestra la versión vigente de términos antes de registrarse.
- `POST /api/registration/register` (también `POST /api/auth/register`): registra organización y administrador. Requiere `organization_name`, `organization_email`, `name`, `email`, `password`, `password_confirmation`, `terms_version` y `accept_terms=true`; opcionalmente `legal_name` y `phone`.
- El registro crea una licencia de prueba activa, una suscripción de prueba y una membresía de administrador empresarial. La respuesta muestra la clave completa de licencia una sola vez; en la base de datos solo se conserva su hash.
- `GET /api/licenses/current` y `GET /api/licenses/history`: consulta de licencia de la organización activa.
- Administración global (solo superadministrador): `GET/POST /api/admin/licenses` y `PATCH /api/admin/licenses/{id}/status`.

### Panel de suscripciones
- `GET /api/subscription-plans`: catálogo público de planes activos.
- `GET /api/subscription/current` y `GET /api/subscription/history`: suscripción actual e historial de la organización.
- `POST /api/subscription/select-plan`: registra una solicitud de cambio de plan en estado `pending`.
- `POST /api/subscription/cancel`: programa cancelación al final del período.
- Administración global: `POST/PUT/DELETE /api/admin/subscription-plans` y `PATCH /api/admin/subscriptions/{id}/status`.

**Alcance de pagos:** este módulo administra el catálogo y los estados de suscripción, pero no procesa tarjetas, cobros, facturas ni renovaciones automáticas. No se debe presentar una solicitud pendiente como una suscripción pagada. Los precios Starter, Professional y Enterprise se dejan sin definir en el seeder (`price=null`) para que el propietario establezca los precios reales antes de publicar.

### Panel de términos y condiciones
- `GET /api/terms/current` y `GET /api/terms/history`: versión vigente e historial publicado.
- `GET /api/terms/acceptance-status`: indica si el usuario ya aceptó la versión vigente para la organización activa.
- `POST /api/terms/accept`: registra la aceptación del usuario para la organización activa, con fecha, IP y agente de usuario.
- Administración global: `POST /api/admin/terms/drafts`, `PUT /api/admin/terms/drafts/{id}`, `PATCH /api/admin/terms/drafts/{id}/publish` y `POST /api/admin/terms/publish`.
- El panel de administración puede listar solicitudes con `GET /api/admin/subscriptions?status=pending` y aprobarlas/cambiar su estado con `PATCH /api/admin/subscriptions/{id}/status`.
- Cada nueva versión se conserva; no se sobrescribe la aceptación histórica de versiones anteriores.

El texto `1.0` creado por el seeder es únicamente una **plantilla de demostración**, no asesoría ni un documento legal listo para producción. Debe ser revisado y sustituido por los términos reales de la empresa antes de aceptar usuarios reales.

### Panel principal
- `GET /api/dashboard/summary`: devuelve conteos de activos, incidentes abiertos/críticos, vulnerabilidades abiertas, riesgos, alertas no leídas, estado de licencia y suscripción de la organización activa.

## Configuración del módulo de registro y licencia

Añade al `.env`:

```env
SECUREBUSINESS_TRIAL_DAYS=14
SECUREBUSINESS_SUPERADMIN_EMAIL=admin@securebusiness.test
```

El límite de usuarios se valida al crear nuevas cuentas empresariales comparando los miembros actuales con `licenses.seats_limit`. El registro inicial crea una licencia de prueba para cinco usuarios y una prueba de 14 días (configurable). La pantalla de licencia debe mostrar estado y vencimiento; nunca debe volver a mostrar la clave completa almacenada, porque solo se conserva su hash.

## Actualización e instalación de los nuevos módulos

En una instalación Laravel ya configurada, copia las carpetas actualizadas y ejecuta:

```bash
php artisan migrate
php artisan db:seed
php artisan route:list --path=api
```

`db:seed` agrega el catálogo inicial de planes y una versión demostrativa de términos. Si ya existen datos de prueba, revisa el seeder antes de volver a ejecutarlo en un entorno compartido.

## Importante antes de producción

1. Sustituye el documento demostrativo de términos por uno revisado legalmente.
2. Define precios, impuestos, moneda, política de renovación y cancelación.
3. Integra un proveedor de pagos solo si el alcance comercial lo requiere; no se simula ningún cobro en esta versión.
4. Configura verificación de correo, recuperación de acceso, HTTPS y controles antiabuso para el registro público.
5. Añade procesos programados para marcar licencias y suscripciones vencidas; la validación de licencia también comprueba fechas al consultar y al crear usuarios.
6. Revisa permisos de superadministrador y auditoría en un entorno de pruebas antes de desplegar.
