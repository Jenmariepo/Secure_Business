# Arquitectura y flujos

## Componentes

```mermaid
flowchart LR
  Browser[Interfaz HTML CSS JavaScript\npublic/securebusiness] -->|Bearer token + X-Organization-ID| API[Laravel REST API\n/api]
  Agent[Agente PowerShell Windows\nseñales cada 30 s] -->|Token exclusivo del activo| API
  API --> Auth[Sanctum y permisos]
  Auth --> Tenant[Middleware de organización activa]
  Tenant --> Domain[Activos · incidentes · vulnerabilidades\nriesgos · alertas · auditoría]
  Tenant --> Modules[Registro · licencias · suscripciones\ntérminos · panel de métricas]
  Domain --> DB[(SQLite o MySQL)]
  Modules --> DB
  Domain --> Files[(Evidencias privadas)]
  API -->|Heartbeat autenticado| Monitor[Estado en línea · umbrales · alertas]
  Monitor --> DB
  Modules --> AI[Proveedor SecureAI opcional]
```

## Aislamiento de organización

```mermaid
sequenceDiagram
  actor U as Usuario
  participant UI as Interfaz
  participant API as Laravel API
  participant T as Middleware organization
  participant DB as Base de datos
  U->>UI: Inicia sesión
  UI->>API: POST /api/auth/login
  API-->>UI: Token y organizaciones permitidas
  UI->>API: GET /api/me + X-Organization-ID
  API->>T: Comprueba membresía y organización activa
  T->>DB: Consulta restringida al tenant
  DB-->>UI: Rol, permisos y datos del tenant
```

## Roles y autorización

```mermaid
flowchart TD
  User[Usuario autenticado] --> Global{¿Superadministrador global?}
  Global -->|Sí| Cross[Administración global de organizaciones]
  Global -->|No| Membership{¿Pertenece al tenant solicitado?}
  Membership -->|No| Deny[403 / acceso denegado]
  Membership -->|Sí| Role[Rol de esa organización]
  Role --> Permission{¿Tiene el permiso requerido?}
  Permission -->|No| Deny
  Permission -->|Sí| Action[Ejecutar acción tenant-scoped]
```

El menú oculta módulos según los permisos devueltos por `GET /api/me`; el backend vuelve a validar cada permiso y el alcance organizacional en cada endpoint protegido. Ocultar un botón en el navegador no es un control de seguridad.

## Modelo de datos

```mermaid
erDiagram
  ORGANIZATIONS ||--o{ ORGANIZATION_USER : memberships
  USERS ||--o{ ORGANIZATION_USER : belongs
  ROLES ||--o{ ORGANIZATION_USER : assigned
  ROLES }o--o{ PERMISSIONS : grants
  ORGANIZATIONS ||--o{ DEPARTMENTS : contains
  ORGANIZATIONS ||--o{ ASSETS : owns
  ASSETS ||--o| ASSET_MONITORINGS : reports
  DEPARTMENTS o|--o{ ASSETS : groups
  USERS o|--o{ ASSETS : assigned
  ORGANIZATIONS ||--o{ INCIDENTS : records
  USERS ||--o{ INCIDENTS : reports
  INCIDENTS ||--o{ EVIDENCES : documents
  INCIDENTS }o--o{ ASSETS : affects
  ORGANIZATIONS ||--o{ VULNERABILITIES : tracks
  ASSETS ||--o{ VULNERABILITIES : exposes
  VULNERABILITIES o|--o{ RISK_ASSESSMENTS : assessed
  ORGANIZATIONS ||--o{ ALERTS : receives
  ORGANIZATIONS ||--o{ AUDIT_LOGS : records
  ORGANIZATIONS ||--o{ LICENSES : licensed
  ORGANIZATIONS ||--o{ SUBSCRIPTIONS : subscribes
```

## Límites funcionales actuales

- Las suscripciones registran solicitudes de plan; no procesan cobros.
- SecureAI llama al proveedor configurado y necesita una clave externa para responder.
- La recuperación de contraseña necesita un transportador SMTP real para enviar enlaces fuera del entorno local.
- No hay escáner automático de vulnerabilidades; se registran hallazgos manuales.
