# plan.md — Plan de ingeniería · Aplicación de seguimiento DUAL

| | |
|---|---|
| **Estado** | Borrador v1.0 |
| **Fecha** | 2026-11-27 |
| **Basado en** | `spec.md` v1.0 (requisitos con ID `RF-`, `RNF-`, `SEC-`, `UX-`, `BR-`, conflictos `C-*`, preguntas `P-*`) e `intent.md` |
| **Supuestos de equipo** | 1 desarrollador full-stack a tiempo completo + apoyo puntual (revisión de seguridad/a11y, DPO, responsable de imagen). Sprints de **2 semanas**. Las estimaciones están en **días-persona (dp)** y son orientativas: hay que recalcularlas después de la Fase 0. |

Este documento dice **cómo y en qué orden** se construye lo que pide `spec.md`. No repite los requisitos: los cita por su ID. Si este plan y el spec no coinciden, manda el spec. Los ajustes que este plan propone al spec están en §3 y hay que pasarlos al spec cuando se aprueben.

---

## Índice

1. Resumen y calendario
2. Decisiones técnicas (ADR)
3. Ajustes al spec detectados al planificar
4. Arquitectura de implementación
5. Orden de migraciones
6. Fase 0 — Preparación
7. Fase 1 — Núcleo (MVP), por épicas
8. Fase 2 — Seguimiento pedagógico
9. Fase 3 — Operación y mejoras
10. Dependencias y camino crítico
11. Estrategia de pruebas
12. CI/CD, entornos y despliegue
13. Gestión de decisiones bloqueantes
14. Riesgos de ingeniería
15. Definición de hecho (DoD)

---

## 1. Resumen y calendario

| Fase | Sprints | Contenido | Esfuerzo | Salida |
|---|---|---|---|---|
| **0 Preparación** | S0 (1–2 sem.) | Repo, CI, spikes (CSP/Alpine, PDF, parsers), tokens, decisiones | 8–10 dp | Proyecto vacío desplegable + spikes resueltos |
| **1 Núcleo (MVP)** | S1–S8 | Auth/roles, catálogo IE, importaciones, expedientes, tutores, invitación, documentos, tareas/avisos, seguimientos, inicios | 70–85 dp | Criterios de aceptación de `spec.md` §12.3 |
| **2 Pedagógico** | S9–S13 | Plan individual + matriz, reflexiones, evaluación + PDF, informe PDF | 40–50 dp | Ficha de evaluación e informe sin recopiar datos (OBJ-3) |
| **3 Operación** | S14–S15 | Purga de retención, resumen semanal, exportaciones masivas, (SSO) | 12–18 dp | Retención activa tras el visto bueno del DPO |

**Hitos**

| Hito | Cuándo | Criterio |
|---|---|---|
| H0 | fin S0 | CI en verde, los 3 parsers leen los *fixtures*, decisión sobre C-16 (CSP) |
| H1 | fin S4 | El admin importa los dos Excel de ejemplo y resuelve los conflictos (criterio 1 de §12.3) |
| H2 | fin S6 | Flujo importar → asignar tutor → ficha completa → enviar acceso → alumno activo |
| **H3 = MVP** | fin S8 | Todos los criterios de §12.3 + piloto con 2–3 tutores reales |
| H4 | fin S13 | Evaluación final y PDF validados por un tutor con un caso real |
| H5 | fin S15 | `dual:purge` activado en producción (solo con C-6, C-7 y P-5 resueltos) |

---

## 2. Decisiones técnicas (ADR)

Se guardan como `docs/adr/NNNN-titulo.md`. Las marcadas ⏳ se cierran en la Fase 0.

| # | Decisión | Elección | Motivo / alternativa descartada |
|---|---|---|---|
| ADR-01 | Framework | Laravel 12, PHP 8.3, MySQL 8 | Lo pide el spec (§6.1) |
| ADR-02 | Autenticación | **Laravel Fortify** (sin interfaz) + vistas Livewire propias | Trae login, recuperación de contraseña, limitación de intentos y TOTP 2FA (SEC-06/07/09). Así no hay que escribir el 2FA a mano |
| ADR-03 | UI | Blade + Livewire 3 + Alpine; **sin Filament** de momento | C-16: Filament solo se valora si el spike de CSP sale bien |
| ⏳ ADR-04 | CSP y Alpine | Usar la build `@alpinejs/csp` si Livewire 3 lo permite; si no, `'unsafe-eval'` solo en `script-src`, con el riesgo aceptado por escrito | Lo decide el spike S0-3 |
| ADR-05 | Organización | Carpetas por dominio `app/Domain/*` con acciones invocables (§6.2 del spec) | Controladores y componentes finos, lógica testeable |
| ADR-06 | Importaciones | Proceso en dos fases: un *job* parsea → guarda en `import_rows` → vista previa en Livewire → un *job* aplica dentro de una transacción | Fichero grande (65 000 filas declaradas), SEC-19, RNF-02 |
| ⏳ ADR-07 | PDF | dompdf + Carlito embebida | Si el spike S0-4 no reproduce la ficha oficial con suficiente fidelidad → Browsershot/Gotenberg en un contenedor aparte |
| ADR-08 | Tutor vigente | Columna desnormalizada `placements.tutor_id` + histórico en `placement_tutors` | `visibleTo()` y las listas filtran por una columna con índice en vez de un *join* con `to_date IS NULL` (RNF-02) |
| ADR-09 | Invitaciones | Tabla `invitations` con el hash del token | El spec pide un token de un solo uso guardado como hash (SEC-08), pero no tiene tabla para él (§3, A-1) |
| ADR-10 | Funcionalidades por fase | `config('dual.features.*')` (`planning`, `reflections`, `evaluation`, `purge`) | La Fase 1 tiene tareas y estados que dependen del plan de la Fase 2 (§3, A-3) |
| ADR-11 | Colas | Driver `database` + `queue:work` bajo Supervisor; Redis solo si hace falta | Escala pequeña (RNF-01) |
| ADR-12 | Cifrado | Cast `encrypted` para DNI y teléfonos; *blind index* HMAC con una clave propia `DNI_HASH_KEY` (no `APP_KEY`) | Rotar `APP_KEY` no debe romper la unicidad del DNI |
| ADR-13 | Front | Vite + Tailwind 4 con los tokens de §11 en `resources/css/tokens.css` | Marca centralizada |
| ADR-14 | Tests E2E/a11y | Playwright + `@axe-core/playwright` | §10.2, §12.2 |

---

## 3. Ajustes al spec detectados al planificar

Son huecos o contradicciones que aparecen al llevar el spec a código. El plan aplica la propuesta. El responsable del spec debe confirmarlas y pasarlas a `spec.md`.

| # | Hueco | Propuesta del plan | Afecta |
|---|---|---|---|
| **A-1** | Hay que guardar el hash del token de invitación y su caducidad, pero el modelo no tiene dónde. | Tabla `invitations(id, user_id, placement_id NULL, email, token_hash, expires_at, used_at NULL, revoked_at NULL, sent_by)`. `placements.invitation_status` pasa a ser un valor calculado (o cacheado). La cuenta del alumno (`users`) se crea **al enviar** la invitación, con `active=false` y sin contraseña. | RF-AUT-02…06, SEC-08 |
| **A-2** | `import_runs.rows` como json no permite filtrar ni paginar una vista previa de miles de filas. | Tabla hija `import_rows(id, import_run_id, row_no, action, status, payload json, errors json, resolution NULL, target_type/target_id NULL)`. | RF-IMP-02/08, UX-05 |
| **A-3** | La Fase 1 incluye seguimientos, la tarea "banakako plana" y el estado `plan_pendiente`, pero el plan llega en la Fase 2. Sin plan, los expedientes se quedarían en `plan_pendiente` y los seguimientos no tendrían IE que valorar. | Con `features.planning=false` (Fase 1): no se genera la tarea del plan, el estado pasa de `pendiente_inicio` a `en_curso`, y el seguimiento no muestra el bloque de IE. Al activar la Fase 2 se ejecuta una migración de datos que crea la tarea del plan en los expedientes en curso. | RF-TAR-02, RF-EXP-03, RF-SEG-02 |
| **A-4** | La tabla de estados (§8.3) no dice qué estado gana si se cumplen varias condiciones (p. ej., sin plan y a 10 días del fin). | Orden de prioridad: `baja` > `cerrado` > `pendiente_inicio` > `evaluacion_pendiente` > `plan_pendiente` > `en_curso`. Una sola función pura `ComputeStatus` con tests de tabla. | RF-EXP-03 |
| **A-5** | Las tareas con responsable admin (fichas sin tutor) no encajan con la regla "las tareas se generan con la ficha completa". | El admin no tiene tareas: tiene **listas** calculadas (fichas incompletas, tareas vencidas > 7 días, incidencias). Las tareas son solo del tutor (y las reflexiones, del alumno). | RF-TAR-08, RF-DSH-03 |
| **A-6** | Al cambiar `starts_on`/`ends_on` (reimportación o edición), no está definido qué pasa con las tareas ya generadas. | Las tareas **pendientes** cuyo plazo sale de reglas relativas se recalculan. Las que el tutor ha movido a mano (`due_on_overridden=true`) y las ya hechas no se tocan. | RF-TAR-01/03 |
| **A-7** | `purge_after` se calcula desde la Fase 1, pero la purga llega en la Fase 3. Además, el log de auditoría debe borrarse junto con su expediente. | El campo se calcula desde la Fase 1. El log se configura con `subject` = expediente o hijos para poder borrarlo por expediente. El comando `dual:purge --dry-run` existe desde la Fase 1 (solo informa). | RF-RET-01/02 |
| **A-8** | §12.2 espera "5 alumnos en el `.xlsm`", pero ese recuento no se ha comprobado contra el fichero. | S0-5 fija los recuentos reales de los tres *fixtures* y los anota en `tests/Fixtures/README.md`. | §12.2 |
| **A-9** | El nombre de empresa del `.xls` puede no coincidir con el `EMPRESA` del `.xlsm`. | En el emparejamiento, la empresa se compara normalizada (sin forma jurídica: `S.L.`, `S.A.`, `S.COOP.`…). Si hay duda, la fila queda pendiente de emparejar. | RF-CAL-02, C-17 |
| **A-10** | `follow_ups.due_on` y la tarea del seguimiento guardan la misma fecha en dos sitios. | La fecha la manda la **tarea**. El `follow_up` se crea al abrir el formulario y apunta a su tarea (`task_id`). | RF-TAR-03, RF-SEG-01 |

---

## 4. Arquitectura de implementación

### 4.1 Estructura

```
app/
  Domain/
    Shared/        Normalizers (Dni, Cif, PersonName, CompanyName, CycleName), Trunc, ValueObjects (Grade en décimas)
    Identity/      Actions: InviteUser, AcceptInvitation, RevokeInvitation; Invitation model
    Catalog/       Cycle, CycleAlias, Module, LearningOutcome; Actions: UpsertOutcomesFromRows, DeactivateMissing
    Imports/       Parsers/{PlacementsXlsmParser, CalendarXlsParser, OutcomesXlsxParser}
                   Preview/{BuildPlacementsPreview, BuildCalendarPreview, BuildOutcomesPreview}
                   Apply/{ApplyPlacementsImport, ApplyCalendarImport, ApplyOutcomesImport}
                   Jobs/{ParseImportJob, ApplyImportJob}; ImportRun, ImportRow
    Placements/    Student, Company, Instructor, Placement, PlacementPeriod, PlacementTutor, PlacementInstructor
                   Actions: CreateManualPlacement, AssignTutor, BulkAssignTutor, ChangeInstructor, ComputeStatus,
                            IsComplete, SyncTutorCycles
    Documents/     Document; Actions: StoreDocument, StreamDocument
    Tasks/         Task, TaskRules (lee config), TaskGenerator, TaskStateResolver (vencida/≤2d/semana/margen/hecha),
                   ReminderDispatcher
    FollowUps/     FollowUp, FollowUpOutcome; Actions: OpenFollowUp, CloseFollowUp, ReopenFollowUp
    Planning/      (F2) IndividualPlan, PlanModule, PlanOutcome, PlanActivity, PlanTemplate, CoverageCalculator, MatrixBuilder
    Reflections/   (F2) StudentReflection
    Evaluation/    (F2) Evaluation, GradeCalculator, EvaluationPdf
    Reports/       (F2) StudentReportPdf, Jobs/GenerateStudentReport
    Retention/     PurgeCandidates, PurgeExpiredData, PseudonymiseCompany
  Http/Controllers/   DocumentDownloadController, InvitationController, ImportUploadController (finos)
  Http/Middleware/    SecurityHeaders, SetLocale
  Livewire/           Admin/*, Tutor/*, Student/*, Shared/* (DataTable, ConfirmDialog, Tabs)
  Policies/           PlacementPolicy, StudentPolicy, DocumentPolicy, LearningOutcomePolicy, ModulePolicy,
                      FollowUpPolicy, ImportRunPolicy, EvaluationPolicy, IndividualPlanPolicy, ReflectionPolicy
  Console/Commands/   dual:task-reminders, dual:refresh-statuses, dual:expire-invitations,
                      dual:reflection-reminders, dual:weekly-digest, dual:purge
config/dual.php
lang/eu/*.php, lang/es/*.php
resources/css/tokens.css
tests/{Unit,Feature,Authorization,Parsers,Browser}/ + tests/Fixtures/
```

### 4.2 Reglas transversales (se comprueban en las revisiones)
- Ninguna consulta de expedientes sin `Placement::visibleTo($user)` (RF-ROL-01). Un test de arquitectura (Pest `arch()`) prohíbe `Placement::query()`/`all()` dentro de `app/Livewire` y `app/Http`.
- `authorize()` en todos los métodos de los componentes Livewire que leen o escriben (RF-ROL-02). Las propiedades públicas con IDs llevan `#[Locked]`.
- `$fillable` explícito. Un test `arch()` prohíbe `$guarded = []` (SEC-11).
- Ningún texto de interfaz escrito en el código: todo pasa por `__()`. CI comprueba que `lang/eu` y `lang/es` tienen las mismas claves (UX-11).
- Las notas se manejan siempre en **décimas como `int`** (`Grade` value object); la conversión a `DECIMAL(3,1)` solo se hace en el cast (§8.4).
- Los *jobs* con datos personales implementan `ShouldBeEncrypted` (SEC-20).

---

## 5. Orden de migraciones

| Lote | Sprint | Tablas |
|---|---|---|
| M1 | S1 | `users` (+ `locale`, `active`, `two_factor_*` de Fortify), spatie `permission_*`, `activity_log`, `sessions`, `jobs`, `failed_jobs`, `invitations` (A-1) |
| M2 | S2 | `academic_years`, `cycles`, `cycle_aliases`, `modules`, `learning_outcomes`, `tutor_cycles`, `import_runs`, `import_rows` (A-2) |
| M3 | S3 | `students` (dni cifrado + `dni_hash` UNIQUE), `companies` (`restrictOnDelete`, `is_natural_person`), `instructors` (teléfono cifrado), `placements` (UNIQUE `student_id, academic_year_id`; `tutor_id` ADR-08; `purge_after`; `raw_import`), `placement_periods`, `placement_tutors`, `placement_instructors` |
| M4 | S7 | `documents`, `tasks` (+ `due_on_overridden`, índice `assignee_id, status, due_on`) |
| M5 | S8 | `follow_ups` (+ `task_id`, A-10), `follow_up_outcomes` (se crea ya, pero se usa en F2) |
| M6 | S9–S10 | `individual_plans`, `plan_modules`, `plan_outcomes`, `plan_activities`, `plan_templates` |
| M7 | S11 | `student_reflections` |
| M8 | S12 | `evaluation_competencies` (+ seeder con los descriptores bilingües), `evaluations`, `evaluation_module_grades`, `evaluation_competency_grades` |

Índices mínimos: `placements(academic_year_id, cycle_id)`, `placements(tutor_id, status)`, `placements(company_id)`, `placement_periods(placement_id, starts_on)`, `tasks(placement_id, type)`, `import_rows(import_run_id, status)`.

---

## 6. Fase 0 — Preparación (S0, 8–10 dp)

| ID | Tarea | Resultado / criterio de hecho | Spec |
|---|---|---|---|
| S0-1 | Repositorio, Laravel 12, Pest, Larastan nivel 6, Pint, Rector (opcional) | `composer test` y `composer lint` en local | §6.1 |
| S0-2 | CI (GitHub Actions o la del centro): Pint, Larastan, Pest con MySQL 8, `composer audit`, `npm audit`, comprobación de claves de idioma | Pipeline en verde en la primera PR | SEC-05 |
| S0-3 | **Spike CSP**: Livewire 3 + Alpine con la CSP de SEC-16 (formulario, modal y datatable de prueba) | ADR-04 cerrado, con el resultado y la configuración final de `SecurityHeaders` | C-16 |
| S0-4 | **Spike PDF**: maquetar la hoja 1 y la hoja 3 de la ficha de evaluación con dompdf + Carlito + logos | ADR-07 cerrado. Se compara con la ficha original impresa | RF-EVA-07, C-4 |
| S0-5 | **Spike parsers**: leer los 3 *fixtures* con PhpSpreadsheet (`.xls` BIFF, `.xlsm` sin macros, `.xlsx`). Medir memoria con 65 000 filas declaradas | Recuentos reales en `tests/Fixtures/README.md` (A-8). Se comprueba que el *read filter* o el corte en `</Fin>` mantiene la memoria por debajo de 128 MB | §7, SEC-19 |
| S0-6 | `config/dual.php` inicial (§6.3 del spec + `features.*`, ADR-10) | Fichero versionado | §6.3 |
| S0-7 | Tokens de marca en `tokens.css` + página de muestra (botones, campos, chips de estado, foco) con axe en verde | Muestra revisada por el responsable de imagen (C-1…C-5) | §11 |
| S0-8 | Entorno de *staging* en la UE (o el servidor del centro) + despliegue automático desde `main` | URL de staging con HTTPS | SEC-02, RNF-05 |
| S0-9 | Reunión con el DPO: base jurídica, C-6…C-9, `uncompromised()` (C-13) | Acta con las decisiones. Lo que falte queda en §13 de este plan | SEC-24 |

---

## 7. Fase 1 — Núcleo (MVP)

Cada épica dice qué entrega, de qué depende, sus tareas y cómo se acepta. "dp" = esfuerzo estimado.

### E1 · Fundación: auth, roles, layout, idiomas, auditoría — S1 (10–12 dp)
**Spec:** RF-AUT-01/08, RF-ROL-01…03, SEC-01…07, SEC-09/10/16, UX-02/09/11/13, §10.2, §11.
- [ ] Fortify: login, logout con invalidación de sesión, recuperación de contraseña, limitación de intentos (5/min login, 3/h recuperación).
- [ ] Política de contraseñas: `Password::min(12)->uncompromised()` (si el DPO lo acepta; si no, `min(12)` solamente).
- [ ] 2FA TOTP con Fortify: **obligatorio para el admin** (middleware `EnsureTwoFactorForAdmins` que redirige a la activación).
- [ ] spatie/permission: roles `admin`, `tutor`, `student`; seeder; un usuario puede tener varios roles.
- [ ] Alta de admin y tutores por el admin, con invitación por email (reutiliza `invitations`, A-1).
- [ ] `SecurityHeaders` (CSP según ADR-04, HSTS, nosniff, DENY, Referrer-Policy, Permissions-Policy; sin `X-XSS-Protection` o con valor `0`).
- [ ] Sesión en BD, `secure`/`http_only`/`same_site=lax`, 120 min; aviso 5 min antes de que caduque, con opción de ampliarla (UX-03).
- [ ] Layout: barra superior blanca con logo y menú según el rol (C-5), menú desplegable en móvil, pie con aviso legal (SEC-27), `aria-live` global para los mensajes (UX-09).
- [ ] i18n: `SetLocale` (usuario → navegador → `eu`), selector persistente, formatos de fecha y decimal por idioma (UX-13).
- [ ] activitylog configurado; canal de log `security` (SEC-21) con un procesador que enmascara DNI y emails.
- [ ] Comprobación al arrancar: `APP_KEY`, `DNI_HASH_KEY` y `APP_DEBUG=false` en producción (SEC-01).
- [ ] Componentes base accesibles: `ConfirmDialog` (retiene el foco, se cierra con `Esc` y devuelve el foco), `DataTable` (`<th scope>`, `aria-sort`, paginación en servidor, ordenación con lista blanca, tarjetas en móvil), `StatusChip` (icono + texto + color).

**Aceptación:** tests de login, limitación de intentos, 2FA obligatorio para el admin, cabeceras presentes, cambio de idioma; axe sin violaciones en login y layout.

### E2 · Catálogo de ciclos, módulos e IE — S2 (7–8 dp)
**Spec:** RF-CAT-01…06, §7.3, RF-TUT-05 (parte de catálogo), C-12.
- [ ] Modelos y migraciones M2. Seeder de `academic_years` y del ciclo `WAG` con sus alias.
- [ ] CRUD de ciclos y alias (admin): código, `name_eu`, nivel; alias `xlsm_es`, `xls_eu`, `ie_file`, normalizados.
- [ ] `OutcomesXlsxParser`: columna A, regex `^MOD\s*(\d+)\s*_\s*(.+)$` / `^IE\s*(\d+)\s*\.\s*(.+)$`, normalización de espacios y números `1.0`.
- [ ] Subida → `ParseImportJob` → vista previa "nuevo / cambiado / desaparecido" → `ApplyOutcomesImport` (desactiva lo que desaparece, nunca borra).
- [ ] Ciclo deducido de `IE_Ziklo_<CÓDIGO>` o elegido a mano.
- [ ] Edición manual de módulos e IE (admin: todos los ciclos; tutor: los suyos). Los cambios del tutor se notifican a los demás tutores del ciclo y al admin (C-12).
- [ ] `LearningOutcomePolicy` / `ModulePolicy` según `tutor_cycles`.
- [ ] Textos de IE marcados con `lang="eu"` (UX-12).

**Aceptación:** el *fixture* WAG da 9 módulos / 63 IE (7,7,9,5,7,7,9,6,6). Reimportar el mismo fichero da 0 cambios. Al quitar un IE del fichero, se desactiva. Un tutor sin el ciclo recibe 403.

### E3 · Importación de expedientes (`.xlsm`) — S3–S4 (12–14 dp)
**Spec:** RF-IMP-01…10, §7.1, SEC-12/19/25, UX-04/05, C-18.
- [ ] Modelos M3. Casts `encrypted` y *blind index* `dni_hash` (ADR-12).
- [ ] Normalizadores con tests: `Dni` (DNI/NIE con letra de control), `Cif` (CIF/NIF/NIE; detecta persona física → `is_natural_person`), `PersonName`, fechas `2026-06-17 00:00:00.0`, `0` = vacío, Sí/No.
- [ ] `PlacementsXlsmParser`: hoja `ALUMNOS`, mapeo por cabecera, corte en `</Fin>` o tras 2 filas vacías, sin macros, máx. 5 MB / 5 000 filas.
- [ ] `BuildPlacementsPreview`: por fila, *crear / actualizar / sin cambios / error / conflicto*, con el motivo. Casos: centro ≠ 013020, DNI inválido, CIF `0`, fechas incoherentes, ciclo sin alias (con botón "crear alias"), otro CIF en el mismo curso (conflicto RF-IMP-05), DNI dado de alta a mano (vincular, RF-IMP-07), baja (RF-IMP-09).
- [ ] Pantalla de vista previa (UX-05): resumen arriba, filtros por estado, resolución por fila (actualizar/descartar/vincular), diff de los campos que cambian.
- [ ] `ApplyPlacementsImport` en transacción: *upsert* por claves naturales; **lista blanca de campos importables** (RF-IMP-06): nunca toca tutor, email, instructor, modalidad ni datos de tutoría. Columnas no explotadas → `raw_import`. Cálculo de `purge_after`.
- [ ] Marcar en el expediente qué campos vienen del Excel (`imported_fields` json o metadato del modelo) para el indicador de RF-EXP-02.
- [ ] Registro `ImportRun` con contadores; descarga CSV de las filas con error (RF-IMP-08).
- [ ] Confirmación antes de aplicar (UX-04).

**Aceptación:** el *fixture* crea N expedientes (N según S0-5). Reimportarlo da todo "sin cambios". Un tutor asignado o un email editado a mano sobreviven a la reimportación. Una fila con otro CIF aparece como conflicto. Con 1 000 filas sintéticas, la aplicación tarda menos de 60 s (RNF-02).

### E4 · Importación de calendario (`.xls`) — S4 (6–7 dp)
**Spec:** RF-CAL-01…05, §7.2, C-17, A-9.
- [ ] `CalendarXlsParser`: máquina de estados (bloque `Espezialitatea` → `Ikasturtea` → cabecera `Ikaslea` → filas que heredan el alumno), bloques vacíos, días `X`, dos tramos, `Txan.`, `OE`, `GO`. `Ordu kop.` se ignora.
- [ ] Emparejamiento: nombre normalizado + empresa normalizada (A-9) + ciclo (alias `xls_eu`). Solo se acepta una pareja única. Lo ambiguo o sin pareja queda *pendiente*, con un selector de expediente en la vista previa.
- [ ] `ApplyCalendarImport`: sustituye los periodos de los expedientes afectados (RF-CAL-04). Las horas totales salen de la suma de `GO`.
- [ ] Aviso en la vista previa recomendando pedir el listado con DNI (C-17).

**Aceptación:** el *fixture* produce los periodos esperados con el alumno heredado correctamente. Un homónimo queda pendiente y no se asigna. Reimportar no duplica periodos.

### E5 · Alta manual, lista y ficha del expediente — S5 (10–12 dp)
**Spec:** RF-ALT-01…04, RF-EXP-01…04, RF-INS-01…04, RF-LST-01…04, UX-03/07/08/10.
- [ ] `CreateManualPlacement` (Orokorra): formulario en secciones con borrador; buscador de empresa por CIF/nombre que rellena sus datos (RF-ALT-04); periodos a mano con horas calculadas (RF-ALT-02).
- [ ] Lista "Mis alumnos": `visibleTo()`, columnas de RF-LST-01 (la "próxima tarea" llega en E8), filtros de RF-LST-02, búsqueda por DNI exacto vía `dni_hash` (admin), eager loading (RNF-06), exportación a Excel (RF-LST-03, DEBERÍA).
- [ ] Ficha con pestañas (RF-EXP-01). En F1 solo se activan: Datos · Seguimientos · Documentos · Historial. El resto se oculta según `features.*`.
- [ ] Edición de alumno y empresa con el indicador "dato importado" (RF-EXP-02).
- [ ] Instructor: alta y edición, cambio con histórico (`ChangeInstructor` cierra `to_date` y abre uno nuevo), aviso RGPD (RF-INS-04).
- [ ] Pestaña Historial con activitylog (sin DNI en claro).
- [ ] Modalidad editable solo por el admin.
- [ ] `ComputeStatus` (A-4) + `dual:refresh-statuses` diario.
- [ ] Admin: ve y edita los datos administrativos, sin pestañas de tutoría (C-10).

**Aceptación:** tests de autorización de la matriz §3 para cada pestaña y acción. Alta manual de un DNI que ya existe → se vincula, sin duplicar. La lista con 1 000 expedientes responde en P95 < 500 ms (*seed* de rendimiento).

### E6 · Asignación de tutores y ciclos del tutor — S6 (5–6 dp)
**Spec:** RF-TUT-01…06.
- [ ] `AssignTutor` / `BulkAssignTutor`: histórico en `placement_tutors` + `placements.tutor_id`; las tareas pendientes pasan al nuevo tutor; se avisa a ambos (RF-TUT-04).
- [ ] Pantalla de asignación en bloque: filtros por curso, ciclo y empresa; selección múltiple; carga de cada tutor (RF-TUT-02); sugerencia de tutor (RF-TUT-03, PUEDE).
- [ ] `SyncTutorCycles`: añade el ciclo con `origin=auto`; el admin gestiona los ciclos `manual`; un ciclo `auto` no se quita mientras el tutor tenga alumnos de ese ciclo.
- [ ] Notificación "tienes N alumnos nuevos", una por lote (RF-TUT-06).
- [ ] Evento `PlacementBecameComplete` (cuando `IsComplete` pasa a verdadero): lo escuchará `TaskGenerator` en E8.

**Aceptación:** al asignar en bloque 20 expedientes se envía 1 email. Al cambiar de tutor, las tareas pendientes cambian de responsable y queda el histórico.

### E7 · Invitación y cuenta del alumno — S6 (5–6 dp)
**Spec:** RF-AUT-02…07, SEC-07/08/27, UX-04, A-1.
- [ ] Botón "Enviar acceso al alumno" con sus estados y motivos ("Falta email", "Falta tutor"). Solo lo tiene el tutor (C-14).
- [ ] `InviteUser`: crea el `User` del alumno sin activar, genera un token aleatorio, guarda su hash y envía una URL `temporarySignedRoute` de 7 días. Reenviar revoca la anterior. Cambiar el email antes de activar revoca la invitación.
- [ ] `AcceptInvitation`: valida firma, hash, que no esté usada ni revocada ni caducada → el alumno define su contraseña (pegar contraseñas permitido, SC 3.3.8) → ve el texto informativo RGPD adaptado a menores (SEC-27, C-9) → cuenta activa.
- [ ] `dual:expire-invitations`; límite de 30 envíos por hora por tutor.
- [ ] Envío masivo con confirmación y número de destinatarios (RF-AUT-07, PUEDE).
- [ ] Confirmación con el email enmascarado (`a•••@ejemplo.com`, UX-04).

**Aceptación:** un enlace reutilizado, caducado, revocado o con la firma manipulada se rechaza. El alumno activo solo ve lo suyo (403 en las demás rutas). Es el criterio 4 de §12.3.

### E8 · Documentos, tareas, avisos — S7 (10–12 dp)
**Spec:** RF-DOC-01…06, RF-TAR-01…08, SEC-17/18/22, UX-06.
- [ ] Documentos: disco privado `documents`, nombre UUID, lista blanca de MIME y extensión, 10 MB, versiones por tipo (PUEDE). Descarga con `DocumentDownloadController` (Policy + `Storage::download`) y registro en el log `security`. Checklist de documentos obligatorios (DEBERÍA).
- [ ] `TaskRules` (lee `config/dual.tasks`) + `TaskGenerator` al recibir `PlacementBecameComplete`. Genera: instructor, documentos, 3 seguimientos repartidos a partes iguales (RF-TAR-03), evaluación, informe y el recordatorio de enviar acceso. Con `features.planning=false` no genera la tarea del plan (A-3).
- [ ] Recalcular las tareas pendientes no movidas a mano cuando cambian las fechas (A-6). El tutor puede mover la fecha de cada seguimiento (`due_on_overridden`).
- [ ] Las tareas se completan solas mediante eventos de dominio (`InstructorAssigned`, `RequiredDocumentsUploaded`, `FollowUpClosed`, …) → `source_type/source_id` (RF-TAR-04).
- [ ] `TaskStateResolver`: *Vencida · ≤ 2 días · Esta semana · Con margen · Hecha* → `StatusChip` (icono + texto + color, C-3).
- [ ] `dual:task-reminders` diario a las 07:00: un solo aviso por tarea (`reminder_sent_at`), con el mínimo de datos (SEC-22), enviado por la cola.
- [ ] Columna "próxima tarea" en la lista (E5).
- [ ] Listas del admin: fichas incompletas y tareas vencidas hace más de 7 días agrupadas por tutor (RF-TAR-08, A-5).

**Aceptación:** con una fecha simulada (`travelTo`), el aviso sale exactamente 2 días antes y una sola vez. Al cerrar un seguimiento, su tarea queda hecha. La descarga de un documento de otro alumno da 403. Subir un `.php` renombrado a `.pdf` se rechaza.

### E9 · Seguimientos (3) — S8 (5–6 dp)
**Spec:** RF-SEG-01…05, RF-INS-03, UX-07.
- [ ] Creación de los 3 `follow_ups` ligados a sus tareas (A-10). Formulario: fecha, tipo, asistentes, observaciones, incidencias, acuerdos, casilla de incidencia. El bloque de IE + grado queda tras `features.planning` (A-3).
- [ ] Guarda el instructor vigente en la fecha del seguimiento (RF-INS-03).
- [ ] Cerrar el seguimiento → completa la tarea. Reabrir: solo su tutor, y queda en el historial (RF-SEG-05).
- [ ] Usable en el móvil a 320 px (UX-07).
- [ ] Contenido detallado de cada uno: **[P-1]**. Se deja preparado un campo json `extra` para no tener que migrar.

**Aceptación:** no se puede crear un 4.º seguimiento (UNIQUE + validación). Un seguimiento cerrado no se edita sin reabrirlo.

### E10 · Inicios por rol y cierre del MVP — S8 (6–8 dp)
**Spec:** RF-DSH-01…03, UX-01/10, §12.3.
- [ ] Inicio del tutor: contadores, checklist, alumnos sin acceso enviado y sin instructor.
- [ ] Inicio del alumno: sus datos, instructor, email del tutor, documentos (reflexión y plan, en F2).
- [ ] Inicio del admin: nº de empresas, nº de alumnos en Orokorra e Intentsiboa, desglose por ciclo y curso, fichas incompletas, vencidas por tutor, incidencias.
- [ ] Estados vacíos útiles (UX-10).
- [ ] **Endurecimiento:** revisión de seguridad con `security-reviewer`/guía `laravel-security`; auditoría axe + NVDA/VoiceOver de todas las pantallas; prueba de restauración de una copia de seguridad.
- [ ] **Piloto** con 2–3 tutores en staging, con datos anonimizados; recoger fallos y crear *issues*.

**Aceptación H3:** los 6 criterios de §12.3 + piloto sin errores bloqueantes.

---

## 8. Fase 2 — Seguimiento pedagógico (S9–S13, 40–50 dp)

Requisitos previos: **P-3** (grado por IE o por actividad) decidido antes de S9; **C-10, C-11** antes de S12.

### E11 · Plan individual — S9–S10 (14–16 dp)
**Spec:** RF-PLA-01…08, RF-CAT-05, §10.2 (sin arrastrar y soltar).
- [ ] Modelos M6 con *snapshots* de módulos e IE.
- [ ] Asistente en 2 pasos (módulos → IE) + actividades con meses previstos; reordenar con botones arriba/abajo.
- [ ] Activar el plan (`status=active`) → completa la tarea y cambia el estado del expediente.
- [ ] Plantillas del tutor y "copiar de otro alumno del mismo ciclo" (DEBERÍA).
- [ ] Activar `features.planning`: migración de datos que crea la tarea del plan en los expedientes en curso (A-3) y muestra el bloque de IE en los seguimientos abiertos (`follow_up_outcomes`, grado 1–5 según P-3).
- [ ] `MatrixBuilder`: filas módulo/IE/actividad × meses de los periodos reales; celda = número + color (UX-06). Tabla accesible con cabeceras de fila y columna.
- [ ] `CoverageCalculator` + aviso antes del Jarraipena 3/3 (DEBERÍA).
- [ ] Vista del alumno en solo lectura; exportación de la matriz a PDF (DEBERÍA).

### E12 · Reflexión mensual — S11 (6–7 dp)
**Spec:** RF-REF-01…04, RF-SEG-03, RF-DSH-02.
- [ ] Un mes natural por expediente; formulario guiado; editable hasta el último día del mes; comentario del tutor.
- [ ] "¿Quieres hablar con tu tutor?" = sí → tarea para el tutor.
- [ ] `dual:reflection-reminders` el día 25; la última reflexión se muestra junto al formulario de seguimiento.
- [ ] Tipo de tarea "reflexión" para el alumno (en su inicio).

### E13 · Evaluación final — S12 (12–14 dp)
**Spec:** RF-EVA-01…08, §8.4, C-11.
- [ ] Seeder de las 5 competencias con descriptores eu/es.
- [ ] `GradeCalculator` en **décimas enteras** (`intdiv`) — se escribe primero, con TDD: el caso de §8.4 (→ 7,8 / 1,9), 0, 10, 6,99 → 6,9, y una tabla de casos con los que pueda dar coma flotante.
- [ ] Formulario: hoja 1 rellenada automáticamente con el instructor vigente; nota por módulo del plan con la escala de ayuda; 5 competencias con descriptores; apreciación global; grados de los seguimientos como referencia.
- [ ] Estados *Borrador → Completada → Cerrada* (cerrar exige el PDF firmado subido como documento); una evaluación cerrada no se edita.
- [ ] PDF bilingüe oficial según ADR-07 (texto seleccionable, título e idioma, §10.2).
- [ ] Visualización del 25 % según la decisión de C-11 (truncado o con 2 decimales): **un solo punto de cambio** en `GradeCalculator`.

### E14 · Informe PDF del alumno — S13 (6–8 dp)
**Spec:** RF-INF-01…03, C-10.
- [ ] `GenerateStudentReport` en la cola (`ShouldBeEncrypted`): portada, matriz, resumen de los 3 seguimientos, evaluación, reflexiones opcionales → se guarda como documento privado → aviso cuando está listo.
- [ ] El admin puede generarlo aunque no vea la tutoría en pantalla (C-10, propuesta del spec); cada generación queda en la auditoría.
- [ ] ZIP por ciclo/curso (PUEDE, se puede pasar a F3).

---

## 9. Fase 3 — Operación y mejoras (S14–S15, 12–18 dp)

### E15 · Retención y purga
**Spec:** RF-RET-01…06, SEC-26/28, C-6, C-7, P-5. **No se activa en producción sin el acta del DPO.**
- [ ] `PurgeCandidates` por `purge_after`; aviso al admin 30 días antes con la lista y la descarga de los informes.
- [ ] `PurgeExpiredData` por expediente en transacción: periodos, plan, seguimientos, reflexiones, evaluación, documentos (también los ficheros del disco), tareas, invitaciones, cuenta del alumno, `import_rows` y registros de auditoría asociados.
- [ ] Instructores sin expedientes vigentes → se borran (según P-5). Empresas persona física → se seudonimiza el identificador (C-7). Empresas → nunca se borran (`restrictOnDelete` + test).
- [ ] Primera ejecución con confirmación explícita (`--confirm-first-run`); log `security`.
- [ ] Exportación de los datos de un alumno en JSON/PDF (SEC-28) — se puede adelantar a F1 si el DPO lo pide.
- [ ] Rotación de copias de seguridad ≤ 35 días comprobada (RF-RET-06).

### E16 · Mejoras
- [ ] `dual:weekly-digest` (RF-TAR-07).
- [ ] Exportaciones masivas (ZIP de informes, Excel).
- [ ] SSO con las cuentas del centro (RF-AUT-09; depende del dominio, C-15).

---

## 10. Dependencias y camino crítico

```
S0 spikes ──┬─► E1 Fundación ─┬─► E2 Catálogo ──────────────────────────────┐
            │                 └─► E3 Import .xlsm ─► E4 Import .xls ─┐      │
            │                                                        ▼      │
            │                          E5 Alta/lista/ficha ─► E6 Tutores ─► E7 Invitación
            │                                                  │
            │                                                  ▼
            │                                        E8 Documentos + Tareas ─► E9 Seguimientos ─► E10 Inicios/MVP
            │                                                                                       │
            └─► (ADR-07 PDF) ─────────────────────────────────────────────┐                         ▼
                                              E2 + E9 ─► E11 Plan ─► E12 Reflexión            (H3 MVP)
                                                              └────► E13 Evaluación ─► E14 Informe ─► E15 Purga
```

**Camino crítico:** S0-5 (parsers) → E3 → E4 → E5 → E6 → E8 → E10. Si E3 se retrasa, se puede adelantar E2 y partes de E5 (alta manual) en paralelo.

**Se puede hacer en paralelo** (con un segundo desarrollador): E2 con E3; E7 con E8; los PDF de E13 con E11.

---

## 11. Estrategia de pruebas

| Nivel | Qué | Herramienta | Cuándo |
|---|---|---|---|
| Unitarias | Normalizadores (DNI/NIE/CIF/NIF, nombres, empresas, alias), `ComputeStatus` (tabla A-4), `TaskRules`/`TaskStateResolver` con fechas simuladas, `GradeCalculator`, `CoverageCalculator` | Pest | Se escriben **antes** del código (TDD) |
| Parsers | Los 3 ficheros anonimizados como *fixtures* + ficheros sintéticos con casos límite (cabeceras en otro orden, `</Fin>` ausente, BIFF con bloques vacíos, `MOD5_` sin espacio) | Pest | E2–E4 |
| Autorización | **Un test por cada celda de la matriz §3**, generado con un `dataset` (rol × acción × propio/ajeno → 200/403) | Pest | Cada épica añade sus filas |
| Arquitectura | Sin `$guarded = []`, sin `{!! !!}` en las vistas, sin `Placement::query()` fuera de `Domain`, sin `env()` fuera de `config/` | Pest `arch()` | Desde S1 |
| Feature | Flujo completo importar → asignar → ficha completa → tareas → invitar → activar; reimportación que no pisa ediciones manuales; recordatorio a los 2 días | Pest + `Mail::fake`/`Queue::fake` + `travelTo` | E3–E10 |
| E2E + a11y | Pantallas principales por rol con axe (ninguna violación *serious/critical*) y recorridos solo con teclado | Playwright + axe-core | En CI desde E1 |
| Rendimiento | *Seed* de 1 000 expedientes / 50 tutores; P95 de lista y ficha; importación de 1 000 filas | Pest + medición en staging | E5, E10 |
| Manual | NVDA (Windows) + VoiceOver (macOS/iOS) antes de cada hito; piloto con tutores | — | H3, H4 |

Cobertura ≥ 80 % en `app/Domain` (CI falla si baja).

---

## 12. CI/CD, entornos y despliegue

- **Ramas:** `main` protegida; una PR por tarea con revisión. Commits convencionales.
- **CI por PR:** Pint → Larastan → Pest (MySQL 8 de servicio) → cobertura → `composer audit` / `npm audit` → paridad de claves `lang/eu`↔`lang/es` → Playwright + axe contra la app con datos de prueba.
- **Entornos:** `local` (Sail o Herd) · `staging` (datos **anonimizados**, nunca reales) · `production`.
- **Despliegue:** sin parada (Deployer o Forge/Envoyer, según el servidor del centro, P-9): `migrate --force`, `config:cache`, `route:cache`, `view:cache`, `queue:restart`.
- **Procesos:** cron `schedule:run` cada minuto; Supervisor con `queue:work --tries=3 --max-time=3600`; alerta si fallan *jobs*.
- **Copias de seguridad:** BD diaria cifrada + disco privado (documentos), rotación ≤ 35 días, restauración probada cada trimestre (RNF-04).
- **Observabilidad:** logs sin datos personales (RNF-07); canal `security` aparte; *health check* `/up`.

---

## 13. Gestión de decisiones bloqueantes

Cada decisión pendiente tiene un sprint límite y un valor por defecto. Si no hay decisión a tiempo, el equipo aplica el valor por defecto y lo deja en un ADR, para no parar el desarrollo.

| Decisión | Quién | Límite | Si no se decide a tiempo |
|---|---|---|---|
| C-16 CSP / Alpine | Ingeniería + seguridad | fin S0 | Excepción mínima `'unsafe-eval'` documentada |
| C-1…C-5 Marca (cian, verde, ámbar, Carlito, barra) | Responsable de imagen | fin S0 | Propuesta del spec §11 (obligación legal de accesibilidad) |
| C-13 `uncompromised()` | DPO | S1 | Solo `min(12)` |
| C-15 Dominio de email | TIC | S6 (antes de enviar invitaciones reales) | Staging con un servicio de pruebas; **sin producción** |
| P-2 Plazos de las tareas | Centro | S7 | Valores de `config/dual.php` §6.3 |
| P-1 Fechas y contenido de los seguimientos | Centro | S8 | Reparto a partes iguales + campos mínimos de RF-SEG-02 |
| C-14 Botón de acceso para el admin | Centro | S6 | Solo el tutor |
| P-3 Grado por IE o por actividad | Centro | **antes de S9** 🔴 | Por IE (lo que dice el spec) |
| C-10 Admin y la tutoría | Centro | antes de S12 | Propuesta del spec (sí genera el PDF, no ve la tutoría) |
| C-11 Truncado del 25 % | Centro | antes de S12 | Truncado a 1 decimal |
| C-12 Edición del catálogo por los tutores | Centro | S2 | Edición libre + aviso a los demás tutores del ciclo |
| P-9 Alojamiento en la UE, DPO | Dirección + TIC | **antes de producción** 🔴 | No se pasa a producción |
| C-6, C-7, C-8, C-9, P-5 Retención | Dirección + DPO | antes de E15 🔴 | `dual:purge` solo en modo `--dry-run` |

---

## 14. Riesgos de ingeniería

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Los ficheros reales del próximo curso cambian de formato (cabeceras, bloques) | Media | Alto | Mapeo por cabecera; errores de parser claros con número de fila; *fixtures* nuevos en cada curso; test de regresión |
| Emparejamiento erróneo del calendario (homónimos) | Media | Alto (datos de una persona en la ficha de otra) | Solo parejas únicas; confirmación manual; pedir un listado con DNI (C-17) |
| La memoria de PhpSpreadsheet se dispara con las 65 000 filas declaradas | Alta | Medio | Corte en `</Fin>`, *read filter* de columnas, `setReadDataOnly(true)`, medido en S0-5 |
| dompdf no reproduce fielmente la ficha bilingüe | Media | Medio | Spike S0-4; plan B Browsershot/Gotenberg (ADR-07) |
| CSP estricta incompatible con Livewire/Alpine | Media | Bajo–medio | Spike S0-3; excepción documentada |
| Coma flotante en las notas | Baja (con la mitigación) | Alto (notas incorrectas) | Décimas enteras + `Grade` value object + test de tabla |
| Fuga de datos entre tutores (fallo de autorización) | Baja | Muy alto | `visibleTo()` único, matriz de tests por celda, tests `arch()`, revisión de seguridad en H3 |
| Retrasos del DPO o el dominio bloquean producción | Alta | Medio | Pedirlo en S0; staging solo con datos anonimizados; producción condicionada (§13) |
| Un solo desarrollador → *bus factor* 1 | Alta | Alto | ADR, README de despliegue, `docs/runbook.md`, tests como documentación |
| Los avisos por email acaban en spam | Media | Medio | SPF/DKIM/DMARC del dominio institucional (C-15) y una prueba con Mail-tester antes de H3 |

---

## 15. Definición de hecho (DoD)

Una tarea está **hecha** cuando:
1. Cumple los requisitos del spec que cita (ID en la PR).
2. Tiene tests (unitarios/feature) y las **filas de autorización** de la matriz §3 que le tocan; CI en verde y cobertura de `app/Domain` ≥ 80 %.
3. Todos los textos están en `lang/eu` y `lang/es`; no hay textos escritos en el código.
4. axe sin violaciones *serious/critical* en las pantallas que toca; se puede usar con teclado; el estado no se comunica solo con color.
5. No escribe datos personales en los logs ni más de lo necesario en los emails; los ficheros se guardan en el disco privado.
6. Las consultas de listas usan eager loading y no hay *lazy loading* en los tests.
7. Revisada y fusionada en `main`, y desplegada en staging.
8. Si cambia una decisión o el modelo de datos: ADR o `spec.md` actualizados.
