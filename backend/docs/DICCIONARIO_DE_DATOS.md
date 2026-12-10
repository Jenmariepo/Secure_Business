# Diccionario de datos

Las claves primarias son `id` (BIGINT autoincremental), salvo las tablas pivote que indican una clave compuesta. Los registros de negocio con alcance empresarial tienen `organization_id`; los endpoints deben conservar ese alcance al consultar y modificar.

| Tabla | Campos principales | Relaciones y propósito |
|---|---|---|
| `organizations` | `name`, `legal_name`, `email`, `phone`, `status`, timestamps | Tenant empresarial. Estado: active, suspended, inactive. |
| `users` | `name`, `email` único, `password`, `email_verified_at`, `status`, remember token, timestamps | Identidad global; puede pertenecer a varios tenants. |
| `roles` | `name` único, `description`, `is_system` | Roles disponibles. |
| `permissions` | `name` único, `description` | Acciones autorizables. |
| `organization_user` | `organization_id`, `user_id`, `role_id`, timestamps | Membresía y rol por tenant; pareja organización/usuario única. |
| `permission_role` | `role_id`, `permission_id` | Pivote de permisos por rol. |
| `departments` | `organization_id`, `name`, `description`, timestamps | Un nombre no se repite dentro del tenant. |
| `assets` | `organization_id`, `department_id`, `assigned_to`, `name`, `type`, `serial_number`, `status`, `technical_details` JSON, timestamps | Inventario; número de serie único por tenant cuando existe. |
| `asset_monitorings` | `asset_id` único, `token_hash` único, prefijo, `enabled`, `last_seen`, `last_ip`, `agent_version`, `metrics` JSON, timestamps | Un agente por activo; solo se persiste el hash del token y las últimas métricas. |
| `incidents` | `organization_id`, `reported_by`, `assigned_to`, `title`, `description`, `category`, `severity`, `status`, `occurred_at`, `resolved_at`, timestamps | Incidente y flujo de estados. |
| `incident_asset` | `incident_id`, `asset_id` | Pivote de activos afectados. |
| `evidences` | `incident_id`, `uploaded_by`, `file_name`, `file_path`, `mime_type`, `size`, timestamps | Metadatos de adjunto; el archivo queda en almacenamiento privado. |
| `vulnerabilities` | `organization_id`, `asset_id`, `assigned_to`, `title`, `description`, `severity`, `status`, `solution`, `due_date`, `corrected_at`, timestamps | Hallazgos vinculados a un activo. |
| `risk_assessments` | `organization_id`, `vulnerability_id`, `assessed_by`, `probability`, `impact`, `score`, `preventive_measure`, `corrective_measure`, timestamps | Evaluaciones numéricas de riesgo; rango de probabilidad e impacto: 1–5. |
| `recommendations` | `organization_id`, `vulnerability_id`, `description`, `status`, `source`, timestamps | Recomendaciones manuales o generadas. |
| `alerts` | `organization_id`, `user_id`, `title`, `message`, `type`, `is_read`, `read_at`, timestamps | Avisos visibles dentro de un tenant. |
| `audit_logs` | `organization_id`, `user_id`, `action`, `entity_type`, `entity_id`, `details` JSON, `created_at` | Registro inmutable de actividad de negocio. |
| `incident_histories` | `incident_id`, `user_id`, `previous_status`, `new_status`, `comments`, timestamps | Historial de transiciones de incidentes. |
| `ai_conversations` | `organization_id`, `user_id`, `title`, timestamps | Conversación asociada a usuario y tenant. |
| `ai_messages` | `conversation_id`, `role`, `content`, timestamps | Mensajes user, assistant o system. |
| `licenses` | `organization_id`, hash/prefijo de clave, `type`, `status`, `seats_limit`, `features` JSON, vigencia, emisor, notas, timestamps | La clave en claro se devuelve una sola vez al emitirla. |
| `subscription_plans` | `code`, `name`, descripción, precio/moneda, intervalo, días, plazas, `features`/`limits` JSON, `is_active`, orden, timestamps | Catálogo de planes. |
| `subscriptions` | `organization_id`, `plan_id`, `license_id`, `status`, fechas, cancelación, referencia externa, metadata JSON, timestamps | Estado de suscripción; sin cobro integrado. |
| `terms_documents` | `version`, `title`, `content`, `status`, `effective_at`, `published_by`, timestamps | Versiones de términos publicadas. |
| `terms_acceptances` | `terms_document_id`, `user_id`, `organization_id`, IP, agente, `accepted_at`, timestamps | Aceptación y trazabilidad por usuario/versión/tenant. |
| `personal_access_tokens` | token hash, propietario, capacidades, último uso y expiración | Tokens de API de Laravel Sanctum. |

Laravel también crea `cache`, `cache_locks`, `jobs`, `job_batches` y `failed_jobs` para los drivers de caché y colas configurados. Las tablas internas del framework no son datos de negocio.
