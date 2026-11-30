# Mapa de módulos de SecureBusiness

SecureBusiness sigue una arquitectura modular por dominios sobre Laravel MVC. Los módulos nuevos tienen sus propias carpetas `Models`, `Http/Controllers`, `Services` y `routes/api.php`. Las rutas se componen desde `routes/api.php` del proyecto.

| Dominio | Implementación actual | Responsabilidad |
|---|---|---|
| Registro | `Registration/` | Crear tenant, usuario administrador, aceptación legal, prueba y licencia inicial. |
| Licencias | `Licensing/` | Emitir y consultar licencias, vigencia, estado, características y cupo de usuarios. |
| Suscripciones | `Subscriptions/` | Planes, solicitudes de cambio, historial, estado y cancelación programada. |
| Legal | `Legal/` | Versiones de términos y condiciones y evidencia de aceptación. |
| Dashboard | `Dashboard/` | Indicadores agregados del tenant activo. |
| Identidad y acceso | `app/Http/Controllers/Api/AuthController.php`, `UserController.php`, `RoleController.php`, `app/Models/User.php`, `Role.php`, `Permission.php` | Autenticación global, usuarios, roles y permisos por organización. |
| Organizaciones | `OrganizationController.php`, `Organization.php`, `OrganizationUser.php` | Gestión de tenants y membresías. |
| Departamentos | `DepartmentController.php`, `Department.php` | Estructura interna de cada organización. |
| Activos | `AssetController.php`, `Asset.php` | Inventario tecnológico. |
| Incidentes | `IncidentController.php`, `IncidentWorkflowController.php`, `Incident.php`, `IncidentHistory.php`, `Evidence.php` | Registro, flujo de estados, evidencias e historial. |
| Vulnerabilidades | `VulnerabilityController.php`, `Vulnerability.php` | Hallazgos y remediación. |
| Riesgos | `RiskController.php`, `RiskAssessment.php`, `RecommendationController.php`, `Recommendation.php` | Evaluación, puntuación y tratamiento. |
| Alertas | `AlertController.php`, `AlertService.php`, `Alert.php` | Notificaciones por usuario y organización. |
| Auditoría | `AuditLogController.php`, `AuditService.php`, `AuditLog.php` | Registro de operaciones relevantes. |
| Informes | `ReportController.php`, `ReportExportController.php`, `SecurityReportExport.php` | Indicadores y exportaciones. |
| SecureAI | `SecureAIController.php`, `SecureAIService.php`, `AiConversation.php`, `AiMessage.php` | Consultas contextuales y conversaciones aisladas. |

## Reglas de dependencia

1. Los controladores reciben solicitudes y delegan reglas complejas a servicios.
2. Los modelos representan persistencia y relaciones; no deben decidir permisos por sí solos.
3. Todo módulo que opere datos de una empresa usa la organización activa establecida por el middleware `organization`.
4. Un módulo no consulta datos de otro tenant directamente: valida pertenencia mediante `organization_id` y relaciones.
5. Las rutas públicas se limitan a registro, catálogo público y lectura de términos publicados. Operaciones administrativas globales verifican el rol de superadministrador.
6. La comunicación entre módulos se realiza mediante modelos/servicios explícitos; no se debe duplicar lógica de licencias o suscripciones en controladores de otros dominios.

## Evolución recomendada

Los módulos de seguridad existentes permanecen en las ubicaciones convencionales `app/Models`, `app/Http/Controllers/Api` y `app/Services` para conservar compatibilidad con el backend ya desarrollado. Se pueden trasladar gradualmente a `app/Modules/<Dominio>` actualizando namespaces, imports, políticas y pruebas en una migración independiente. No se deben mover masivamente como parte de un cambio de funcionalidades.
