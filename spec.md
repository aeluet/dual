# spec.md — Aplicación de seguimiento DUAL (Miguel Altuna LHII)

| | |
|---|---|
| **Estado** | Borrador v1.0 para el equipo de ingeniería |
| **Fecha** | 2026-11-27 |
| **Fuente** | `intent.md` (lluvia de ideas + decisiones del centro), `Prompt-a Aplikazioa.md` (propuesta original), Excel de ejemplo anonimizados (`datosAlumnos-motza.xlsm`, `listado_informePracticasEspecSinObs-Motza.xls`, `IE_Ziklo_WAG.xlsx`) |
| **Pautas aplicadas** | Marca Miguel Altuna (paleta, tipografía y logos de las plantillas oficiales del centro) · Seguridad Laravel (guía `laravel-security`) · Accesibilidad WCAG 2.2 AA (guía `accessibility`) · RGPD/LOPDGDD |
| **Áreas de preocupación** | §13 — **leer antes de empezar**: hay conflictos entre pautas que este documento no puede resolver por sí solo |

**Convenciones.** Los requisitos llevan ID (`RF-` funcional, `RNF-` no funcional, `SEC-` seguridad, `UX-` experiencia/accesibilidad, `BR-` marca). **DEBE** = obligatorio para aceptar la entrega; **DEBERÍA** = recomendado, se puede posponer con justificación; **PUEDE** = opcional. Lo marcado **[Pendiente]** depende de una pregunta abierta (§14).

---

## Índice

1. Contexto, objetivos y alcance
2. Glosario
3. Roles y matriz de permisos
4. Requisitos funcionales
5. Modelo de datos
6. Arquitectura y diseño técnico
7. Importaciones: especificación de parsers
8. Reglas de negocio y cálculos
9. Seguridad y protección de datos
10. UX, accesibilidad e idiomas
11. Marca (design tokens)
12. Requisitos no funcionales, pruebas y criterios de aceptación
13. **Áreas de preocupación y conflictos entre pautas**
14. Preguntas abiertas
15. Plan de entregas

---

## 1. Contexto, objetivos y alcance

### 1.1 Problema
El seguimiento del alumnado en DUAL (Orokorra e Intentsiboa) se lleva hoy en Excel y documentos sueltos. Los tutores no tienen una vista única de lo que tienen pendiente, la ficha de evaluación se rellena copiando datos a mano y la administración no tiene una visión global.

### 1.2 Objetivos (medibles)
| ID | Objetivo | Medida de éxito |
|---|---|---|
| OBJ-1 | El tutor sabe al entrar qué tiene pendiente y con quién | Inicio del tutor con checklist de tareas con fechas y estados |
| OBJ-2 | No se olvida ningún plan, seguimiento o evaluación | 100 % de tareas con aviso automático 2 días antes del vencimiento |
| OBJ-3 | Cero recopiado de datos | Ficha de evaluación e informe PDF generados con los datos del expediente |
| OBJ-4 | Los datos de Intentsiboa se cargan una vez | Importación de los Excel oficiales sin teclear nada |

### 1.3 Alcance (incluido)
- Gestión de expedientes DUAL Intentsiboa (importados) y Orokorra (alta manual).
- Catálogo de módulos e IE por ciclo (importado desde Excel).
- Asignación de tutores, datos del instructor, documentos.
- Tareas con avisos, 3 seguimientos, plan individual (banakako plana), reflexión mensual del alumno.
- Evaluación final con cálculo de nota, informe PDF.
- Conservación y borrado de datos a los 2 años.

### 1.4 Fuera de alcance
- Acceso del instructor de empresa a la app.
- Rol de coordinador.
- Importación de alumnos de Orokorra (solo alta manual).
- Competencias del título de cada ciclo (columnas B–L del Excel de IE).
- Traducción al castellano de los IE.
- Nóminas/pagos de becas, control horario diario, integración con plataformas del Departamento de Educación.
- Inserción laboral (`LANEKI_*`, `MISMA_EMPRESA_*`…): se importan como datos en bruto pero no se explotan (fase futura).

---

## 2. Glosario

| Término | Significado |
|---|---|
| **DUAL Intentsiboa / Orokorra** | Modalidades de FP dual. Intentsiboa llega en los Excel oficiales; Orokorra se da de alta a mano. |
| **Expediente (Placement)** | Un alumno en un curso académico con una empresa. Unidad central de la app. |
| **Beca / Kontratua** | Tipo de vinculación (`MODALIDAD` del Excel). **No** es la modalidad DUAL. |
| **Periodo** | Tramo de fechas con horario propio dentro de un expediente (fila del `.xls` de calendario). |
| **IE (Ikaskuntza Emaitza)** | Resultado de aprendizaje de un módulo. |
| **Banakako plana** | Plan individual: módulos e IE que se trabajan en la empresa + actividades. |
| **Jarraipena** | Seguimiento (3 por expediente). |
| **Ebaluazioa** | Evaluación final (ficha de evaluación). |
| **Competencias personales y sociales** | Las 5 de la ficha de evaluación (Iniciativa, Método/organización/orden, Adaptación al cambio, Implicación y responsabilidad, Trabajo en equipo). |
| **Ficha completa** | Expediente con los datos de carga automática + tutor asignado. |

---

## 3. Roles y matriz de permisos

Tres roles: **admin**, **tutor**, **alumno**. Un usuario PUEDE tener varios roles (p. ej. admin + tutor). El instructor de empresa **no** es usuario.

| Acción | Admin | Tutor (solo sus alumnos/ciclos) | Alumno (solo lo suyo) |
|---|:-:|:-:|:-:|
| Importar Excel de expedientes y calendario | ✅ | — | — |
| Importar/editar catálogo de IE | ✅ todos los ciclos | ✅ solo sus ciclos | — |
| Alta manual de alumno (Orokorra) | ✅ | — | — |
| Decidir modalidad (Orokorra/Intentsiboa) | ✅ | — | — |
| Asignar/cambiar tutor | ✅ | — | — |
| Asignar ciclos a un tutor (manual) | ✅ | — | — |
| Ver lista de alumnos | ✅ todos | ✅ los suyos | — |
| Ver/editar datos del alumno y empresa | ✅ | ✅ | ver (sus datos) |
| Editar datos del instructor | ✅ | ✅ | ver |
| Editar email del alumno | ✅ | ✅ | — |
| Enviar enlace de acceso al alumno | — **[ver §13 C-14]** | ✅ | — |
| Plan individual | — **[§13 C-10]** | ✅ crear/editar | ver (solo lectura) |
| Seguimientos | — **[§13 C-10]** | ✅ | — |
| Evaluación final | — **[§13 C-10]** | ✅ | — |
| Reflexión mensual | — | ver + comentar | ✅ escribir |
| Documentos: ver | ✅ | ✅ | ✅ (los suyos) |
| Documentos: subir/borrar | ✅ | ✅ | — |
| Informe PDF del alumno | ✅ **[§13 C-10]** | ✅ | — |
| Resumen global (dashboard admin) | ✅ | — | — |

**RF-ROL-01 (DEBE)** La autorización se implementa con *Policies* de Laravel por modelo (`PlacementPolicy`, `DocumentPolicy`, `LearningOutcomePolicy`, `EvaluationPolicy`…) y un único *query scope* `visibleTo(User)` que aplica: admin → todo; tutor → expedientes cuyo tutor vigente es él; alumno → su expediente.
**RF-ROL-02 (DEBE)** Cada controlador y componente Livewire llama a `authorize()` antes de leer o escribir. Prohibido filtrar solo en la vista.
**RF-ROL-03 (DEBE)** Roles y permisos con `spatie/laravel-permission`; el rol **nunca** es asignable masivamente (`$fillable`).

---

## 4. Requisitos funcionales

### 4.1 Autenticación y acceso

| ID | Requisito | Prioridad |
|---|---|---|
| RF-AUT-01 | Login con email + contraseña. Admin y tutores se crean por el admin y reciben enlace de activación. | DEBE |
| RF-AUT-02 | El alumno solo obtiene cuenta cuando el **tutor** pulsa **"Enviar acceso al alumno"** en su ficha. Nunca se envía de forma automática. | DEBE |
| RF-AUT-03 | El botón solo está activo si la ficha está completa (§8.1) **y** tiene email; si no, muestra el motivo ("Falta email", "Falta tutor"). | DEBE |
| RF-AUT-04 | El enlace es una URL firmada (`URL::temporarySignedRoute`), de **un solo uso**, que caduca a los **7 días**. Al usarse, el alumno define su contraseña. | DEBE |
| RF-AUT-05 | Estados visibles del acceso: *Sin enviar · Enviado (fecha) · Caducado · Cuenta activa*. El tutor puede **reenviar** (invalida el anterior). | DEBE |
| RF-AUT-06 | Si el email cambia antes de activar, el enlace anterior queda invalidado. | DEBE |
| RF-AUT-07 | Envío masivo: "Enviar acceso a todos mis alumnos con ficha completa y sin cuenta". Requiere confirmación con el número de destinatarios. | PUEDE |
| RF-AUT-08 | Recuperación de contraseña estándar de Laravel con limitación de intentos. | DEBE |
| RF-AUT-09 | SSO con cuentas del centro. | Fase futura |

### 4.2 Importación de expedientes (Intentsiboa)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-IMP-01 | El admin sube `datosAlumnos-*.xlsm` (o `.xlsx`). Parser según §7.1. | DEBE |
| RF-IMP-02 | **Vista previa** antes de aplicar: por fila, *crear / actualizar / sin cambios / error / conflicto*, con el motivo. Nada se escribe hasta confirmar. | DEBE |
| RF-IMP-03 | Todo expediente importado entra como **Intentsiboa**, `source = import`. | DEBE |
| RF-IMP-04 | *Upsert* por claves naturales: alumno = DNI/NIE; empresa = CIF; expediente = alumno + curso académico. | DEBE |
| RF-IMP-05 | **Un alumno, una empresa**: si el alumno ya tiene expediente en ese curso con **otro CIF**, la fila es *conflicto* y el admin elige *actualizar* o *descartar*. | DEBE |
| RF-IMP-06 | La reimportación solo actualiza los campos que vienen del Excel. Nunca sobrescribe: tutor, email, instructor, modalidad, documentos ni nada de tutoría. | DEBE |
| RF-IMP-07 | Si el DNI coincide con un alumno dado de alta a mano, se avisa y se propone vincular, nunca duplicar. | DEBE |
| RF-IMP-08 | Registro de importación (`ImportRun`): usuario, fecha, fichero, contadores y detalle por fila; descarga de filas con error en CSV. | DEBE |
| RF-IMP-09 | Las columnas de estado (`ANULADA`, `RENUNCIA`, `BAJA` = "Sí") ponen el expediente en estado *Baja* con `F_BAJA` y `RAZON_BAJA`. | DEBE |
| RF-IMP-10 | Ciclos: el nombre en castellano (`ESPECIALIDAD`) se resuelve contra `cycle_aliases`. Si no hay equivalencia, la fila queda en *error* con opción de crear el alias desde la vista previa. | DEBE |

### 4.3 Importación de calendario (periodos)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-CAL-01 | El admin sube `listado_informePracticasEspecSinObs-*.xls`. Parser según §7.2. | DEBE |
| RF-CAL-02 | Cada fila de periodo se empareja con un expediente existente por **nombre normalizado + empresa + ciclo** (el fichero no trae DNI). | DEBE |
| RF-CAL-03 | Las filas sin pareja o con varias parejas posibles quedan como *pendientes de emparejar*, y el admin elige el expediente a mano en la vista previa. | DEBE |
| RF-CAL-04 | Reimportar sustituye los periodos de los expedientes afectados (los periodos no se editan a mano en Intentsiboa). | DEBE |
| RF-CAL-05 | `Ordu kop.` de la cabecera de especialidad se **ignora**. | DEBE |

### 4.4 Alta manual (Orokorra)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-ALT-01 | Formulario del admin con los mismos campos que el Excel: DNI/NIE, nombre, apellido 1, apellido 2, sexo, nivel, ciclo, curso académico, empresa (buscador por CIF/nombre o alta nueva), fechas, tipo de vinculación (opcional), modalidad, tutor, email. | DEBE |
| RF-ALT-02 | Periodos introducidos a mano con el mismo formato que el `.xls` (inicio, fin, días de la semana, 1–2 tramos horarios, turnos rotativos, horas/día). Horas totales calculadas. | DEBE |
| RF-ALT-03 | Validación de DNI/NIE (letra de control) y CIF/NIF. | DEBE |
| RF-ALT-04 | No se pide dos veces un dato ya conocido (WCAG 3.3.7): al elegir una empresa existente se rellenan sus datos. | DEBE |

### 4.5 Asignación de tutores y ciclos

| ID | Requisito | Prioridad |
|---|---|---|
| RF-TUT-01 | El admin asigna el tutor a mano: individualmente (ficha) o en bloque (lista filtrable por curso, ciclo y empresa + selección múltiple). | DEBE |
| RF-TUT-02 | Al asignar, se muestra la carga de cada tutor (nº de expedientes vigentes). | DEBERÍA |
| RF-TUT-03 | Sugerencia de tutor: el que ya lleva alumnos del mismo ciclo o empresa. Solo sugiere, nunca asigna. | PUEDE |
| RF-TUT-04 | Cambio de tutor: se cierra el anterior (`to_date`), se abre el nuevo; las tareas pendientes pasan al nuevo tutor; se notifica a ambos. | DEBE |
| RF-TUT-05 | Un tutor puede tener **varios ciclos**. Al asignarle un alumno, el ciclo del alumno se añade a sus ciclos (`origin = auto`). El admin puede añadir/quitar ciclos a mano (`origin = manual`). Un ciclo `auto` no se quita mientras el tutor tenga alumnos de ese ciclo. | DEBE |
| RF-TUT-06 | Notificación al tutor al recibir alumnos nuevos (una por lote, no una por alumno). | DEBERÍA |

### 4.6 Ficha del alumno / expediente

| ID | Requisito | Prioridad |
|---|---|---|
| RF-EXP-01 | Pestañas: **Datos · Plan · Seguimientos · Reflexiones · Evaluación · Documentos · Historial**. Visibilidad según §3. | DEBE |
| RF-EXP-02 | Datos de alumno y empresa editables por tutor y admin; los campos que vienen del Excel muestran un indicador "dato importado" y avisan de que una reimportación puede sobrescribirlos. | DEBE |
| RF-EXP-03 | Estados: `pendiente_inicio → plan_pendiente → en_curso → evaluacion_pendiente → cerrado`, más `baja`. Las transiciones son automáticas según fechas y acciones (§8.3). | DEBE |
| RF-EXP-04 | Historial de cambios (quién, cuándo, qué campo, valor anterior y nuevo) con `spatie/laravel-activitylog`. | DEBE |

### 4.7 Instructor

| ID | Requisito | Prioridad |
|---|---|---|
| RF-INS-01 | Tutor y admin introducen y editan los datos del instructor: nombre, apellidos, teléfono, email y cargo (opcional). | DEBE |
| RF-INS-02 | El instructor puede cambiar: se guarda un histórico (`placement_instructors` con desde/hasta). | DEBE |
| RF-INS-03 | Seguimientos y evaluación guardan el instructor vigente en su fecha. | DEBE |
| RF-INS-04 | Al introducir el instructor se muestra un aviso de información RGPD (el instructor no usa la app, pero sus datos se tratan; §13 C-8). | DEBE |

### 4.8 Documentos

| ID | Requisito | Prioridad |
|---|---|---|
| RF-DOC-01 | Tipos: contrato/beca, compromiso del alumno, calendario, protocolo de inscripción, plan firmado, evaluación firmada, otros. | DEBE |
| RF-DOC-02 | Solo tutor/admin suben y borran; los tres roles pueden ver/descargar según §3. | DEBE |
| RF-DOC-03 | Formatos permitidos: PDF, DOCX, XLSX, JPG, PNG; máx. 10 MB; validación de MIME y extensión. | DEBE |
| RF-DOC-04 | Almacenamiento en disco **privado**; descarga solo a través de un controlador que autoriza con la *Policy* y hace *stream* del fichero. Nunca en `public/`. | DEBE |
| RF-DOC-05 | Checklist de documentos obligatorios por expediente ("Falta: compromiso firmado"). | DEBERÍA |
| RF-DOC-06 | Subir un documento del mismo tipo crea una nueva versión y conserva la anterior. | PUEDE |

### 4.9 Tareas, checklist y avisos

| ID | Requisito | Prioridad |
|---|---|---|
| RF-TAR-01 | Las tareas se generan automáticamente al completarse la ficha (§8.1), a partir de reglas de `config/dual.php`. | DEBE |
| RF-TAR-02 | Tareas iniciales (plazos por defecto **[Pendiente]**, configurables): completar instructor, subir documentos, banakako plana, **Jarraipena 1/3, 2/3, 3/3**, evaluación final, informe PDF. Recordatorio no bloqueante: "Enviar acceso al alumno". | DEBE |
| RF-TAR-03 | Las fechas de los 3 seguimientos **se concretarán más adelante**. Mientras tanto, por defecto se reparten a partes iguales entre inicio y fin del expediente, y el tutor puede mover cada fecha. | DEBE |
| RF-TAR-04 | Una tarea se marca *hecha* automáticamente al completar la acción asociada (guardar plan, cerrar seguimiento…), no a mano. | DEBE |
| RF-TAR-05 | Estado por fecha: *Vencida · Vence en ≤ 2 días · Esta semana · Con margen · Hecha*. Se muestra con **texto + icono + color** (UX-06). | DEBE |
| RF-TAR-06 | Email al responsable **2 días antes** del vencimiento si sigue pendiente (comando diario del Scheduler). Una sola vez por tarea. | DEBE |
| RF-TAR-07 | Resumen semanal por email (lunes) con las tareas de la semana. | PUEDE |
| RF-TAR-08 | Al admin: lista de fichas incompletas (sin tutor) y de tareas vencidas hace más de 7 días, agrupadas por tutor. | DEBERÍA |

### 4.10 Seguimientos (jarraipena)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-SEG-01 | Exactamente **3 seguimientos** por expediente (1/3, 2/3, 3/3). El contenido detallado de cada uno **[Pendiente]**. | DEBE |
| RF-SEG-02 | Campos mínimos: fecha, tipo (presencial / videollamada / teléfono / email), asistentes (alumno, instructor), IE trabajados del plan + grado de cumplimiento 1–5, observaciones, incidencias, acuerdos. | DEBE |
| RF-SEG-03 | Junto al formulario se muestra la última reflexión mensual del alumno. | DEBERÍA |
| RF-SEG-04 | Casilla "Incidencia" que la hace visible al admin en su inicio. | DEBERÍA |
| RF-SEG-05 | Un seguimiento cerrado solo se reabre por su tutor y queda registrado en el historial. | DEBE |

### 4.11 Catálogo de IE

| ID | Requisito | Prioridad |
|---|---|---|
| RF-CAT-01 | Importación del Excel de IE por ciclo (§7.3), con el mismo formato para todos los ciclos. Ciclo elegido al subir o deducido del nombre `IE_Ziklo_<CÓDIGO>.xlsx`. | DEBE |
| RF-CAT-02 | Vista previa: módulos e IE nuevos, cambiados y desaparecidos. Los desaparecidos se **desactivan**, nunca se borran. | DEBE |
| RF-CAT-03 | El catálogo **persiste entre cursos**. Solo cambia por decisión del admin (cualquier ciclo) o del tutor (sus ciclos). | DEBE |
| RF-CAT-04 | El tutor **solo ve** los IE de sus ciclos. | DEBE |
| RF-CAT-05 | Los IE usados en planes o evaluaciones guardan una copia (*snapshot*) de su texto en el momento de usarse; editar el catálogo no cambia lo ya hecho. | DEBE |
| RF-CAT-06 | IE solo en euskera; las columnas B–L se ignoran. | DEBE |

### 4.12 Plan individual (banakako plana)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-PLA-01 | Paso 1: el tutor marca qué **módulos** del ciclo entran en el DUAL. Paso 2: dentro de cada uno, marca qué **IE**. | DEBE |
| RF-PLA-02 | Por cada IE seleccionado: una o varias actividades (eginkizuna, texto) y meses previstos (rango) opcionales. | DEBE |
| RF-PLA-03 | Solo los módulos/IE seleccionados aparecen en seguimientos, matriz y evaluación. | DEBE |
| RF-PLA-04 | **Matriz automática** (sustituye la tabla Excel "JARDUEREN PLANGINTZA"): filas = módulo/IE/actividad, columnas = meses del periodo real del alumno; cada celda con el grado 1–5 registrado en los seguimientos. El grado se muestra como **número + color** (no solo color). | DEBE |
| RF-PLA-05 | Cobertura: % de IE del plan trabajados al menos una vez; aviso si quedan IE sin trabajar antes del Jarraipena 3/3. | DEBERÍA |
| RF-PLA-06 | Plantillas del tutor: guardar una selección (módulos + IE + actividades) y aplicarla a otro alumno del mismo ciclo. | DEBERÍA |
| RF-PLA-07 | El alumno ve el plan en solo lectura. | DEBE |
| RF-PLA-08 | Exportación de la matriz a PDF. | DEBERÍA |

### 4.13 Reflexión mensual del alumno

| ID | Requisito | Prioridad |
|---|---|---|
| RF-REF-01 | Una reflexión por mes natural entre el inicio y el fin del expediente. | DEBE |
| RF-REF-02 | Formulario guiado: qué has hecho, qué has aprendido, dificultades, valoración 1–5, "¿quieres hablar con tu tutor?" (sí → tarea para el tutor). | DEBE |
| RF-REF-03 | Editable hasta el último día del mes; después, solo lectura. El tutor puede añadir un comentario. | DEBE |
| RF-REF-04 | Recordatorio al alumno el día 25 si la reflexión del mes no está enviada. | DEBERÍA |

### 4.14 Evaluación final (ebaluazioa)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-EVA-01 | Formulario que reproduce la ficha oficial de 3 hojas, con la hoja 1 (datos del alumno, empresa, instructor vigente, tutor, centro) **rellenada desde el expediente**. | DEBE |
| RF-EVA-02 | Nota 0–10 (un decimal) por cada **módulo del plan**, con la escala orientativa (0 · 3 · 5 · 8 · 10) mostrada como ayuda. | DEBE |
| RF-EVA-03 | Nota 0–10 de las **5 competencias personales y sociales**, con sus descriptores bilingües de la ficha. | DEBE |
| RF-EVA-04 | Cálculo automático según §8.4 (70/30, 25 %, media de 5, **un decimal truncado**). | DEBE |
| RF-EVA-05 | Apreciación global (texto) y fecha. | DEBE |
| RF-EVA-06 | Estados: *Borrador → Completada → Cerrada* (con el PDF firmado subido). Una evaluación cerrada no se edita. | DEBE |
| RF-EVA-07 | PDF con el formato bilingüe oficial y logos, para imprimir y firmar (instructor + tutor). | DEBE |
| RF-EVA-08 | Como referencia, se muestran los grados de cumplimiento registrados en los seguimientos. | DEBERÍA |

### 4.15 Informe PDF del alumno

| ID | Requisito | Prioridad |
|---|---|---|
| RF-INF-01 | Generado por tutor o admin: datos del expediente, plan (matriz), resumen de los 3 seguimientos, evaluación. Las reflexiones son opcionales (casilla). | DEBE |
| RF-INF-02 | Generación en cola (*job*); se notifica cuando está listo; el fichero se guarda como documento privado. | DEBERÍA |
| RF-INF-03 | ZIP con todos los informes de un ciclo/curso (admin). | PUEDE |

### 4.16 Inicio por rol (dashboards)

| ID | Requisito | Prioridad |
|---|---|---|
| RF-DSH-01 | **Tutor:** contadores (vencidas / esta semana), checklist de tareas, lista de sus alumnos con la próxima tarea, alumnos sin acceso enviado y sin instructor. | DEBE |
| RF-DSH-02 | **Alumno:** sus datos, instructor, email del tutor, estado de la reflexión del mes, plan (lectura), documentos. | DEBE |
| RF-DSH-03 | **Admin:** nº de empresas, nº de alumnos en Orokorra y en Intentsiboa, desglose por ciclo y curso, fichas incompletas, tareas vencidas por tutor, incidencias. | DEBE |

### 4.17 Lista "Mis alumnos"

| ID | Requisito | Prioridad |
|---|---|---|
| RF-LST-01 | Tabla con nombre, ciclo, empresa, modalidad, estado y próxima tarea. Paginación en servidor. | DEBE |
| RF-LST-02 | Filtros: curso, ciclo, modalidad, empresa, tutor (admin), estado, beca/contrato; búsqueda por nombre/DNI (admin). | DEBE |
| RF-LST-03 | Exportación a Excel de la vista filtrada (admin). | DEBERÍA |
| RF-LST-04 | El alumno no tiene esta pantalla (no aparece en su menú y la ruta devuelve 403). | DEBE |

### 4.18 Conservación y borrado

| ID | Requisito | Prioridad |
|---|---|---|
| RF-RET-01 | Los datos de alumnos y expedientes se conservan **2 años** desde el fin del curso académico **[Pendiente: confirmar el punto de inicio del plazo]**. | DEBE |
| RF-RET-02 | Comando programado (`dual:purge`) que, cumplido el plazo, borra de forma física: expediente, periodos, plan, seguimientos, reflexiones, evaluación, documentos (también los ficheros), cuenta del alumno, registros de importación y entradas de auditoría asociadas. | DEBE |
| RF-RET-03 | 30 días antes, el admin recibe la lista de lo que se va a borrar; puede descargar los informes PDF para archivarlos fuera de la app. | DEBE |
| RF-RET-04 | **Las empresas no se borran nunca**: la app no ofrece borrar y la BD lo impide (`restrictOnDelete`). Ver §13 C-7. | DEBE |
| RF-RET-05 | Instructores: se borran con el último expediente que los referencia **[Pendiente]**. | DEBE |
| RF-RET-06 | Las copias de seguridad tienen una rotación ≤ 35 días para que el borrado sea efectivo también en ellas. | DEBE |

---

## 5. Modelo de datos

MySQL 8, `utf8mb4_unicode_ci`. Todas las tablas con `id` BIGINT, `created_at`, `updated_at`. Claves foráneas con integridad referencial.

### 5.1 Tablas

```
academic_years      id, code ('2026-27'), start_year (2026), starts_on, ends_on, closed_at
cycles              id, code ('WAG'), name_eu, level (CFGM|CFGS), active
cycle_aliases       id, cycle_id→cycles, alias (texto normalizado), source (xlsm_es|xls_eu|ie_file)   UNIQUE(alias)
modules             id, cycle_id→cycles, number, name, active                                       UNIQUE(cycle_id, number)
learning_outcomes   id, module_id→modules, number, text_eu, active                                  UNIQUE(module_id, number)
evaluation_competencies  id, position (1–5), name_eu, name_es, descriptors (json: tramo→texto eu/es)

users               id, name, email (UNIQUE), password, active, last_login_at
  (+ tablas de spatie/laravel-permission)
tutor_cycles        id, user_id→users, cycle_id→cycles, origin (auto|manual)                         UNIQUE(user_id, cycle_id)

students            id, user_id→users NULL, dni (encrypted), dni_hash (UNIQUE, blind index), first_name,
                    last_name_1, last_name_2, sex, email NULL
companies           id, cif (UNIQUE), name, territory, is_natural_person (bool)        ← restrictOnDelete
instructors         id, company_id→companies, first_name, last_names, phone, email, position NULL

placements          id, student_id→students, academic_year_id→academic_years, cycle_id→cycles,
                    company_id→companies, modality (orokorra|intentsiboa), contract_type (beka|kontratua) NULL,
                    source (import|manual), starts_on, ends_on, status, withdrawn_on NULL, withdrawal_reason NULL,
                    prior_company_cif NULL, prior_company_name NULL, prior_starts_on NULL, prior_ends_on NULL, prior_hours NULL,
                    raw_import (json, columnas no explotadas: inserción laboral…),
                    invitation_status (none|sent|expired|active), invitation_sent_at NULL, invitation_sent_by→users NULL,
                    purge_after (date)
                    UNIQUE(student_id, academic_year_id)          ← "un alumno, una empresa"
placement_periods   id, placement_id→placements, call_no, starts_on, ends_on, days, weekdays (set L–D),
                    slot1_start, slot1_end, slot2_start NULL, slot2_end NULL, rotating_shifts (bool),
                    hours_per_day (decimal 4,2), total_hours (int)
placement_tutors    id, placement_id, user_id, from_date, to_date NULL, assigned_by
placement_instructors id, placement_id, instructor_id, from_date, to_date NULL, changed_by

individual_plans    id, placement_id (UNIQUE), status (draft|active), created_by
plan_modules        id, plan_id, module_id, module_name_snapshot
plan_outcomes       id, plan_module_id, learning_outcome_id, number_snapshot, text_snapshot
plan_activities     id, plan_outcome_id, description, planned_from NULL, planned_to NULL
plan_templates      id, owner_id→users, cycle_id, name, payload (json)

follow_ups          id, placement_id, sequence (1|2|3), due_on, held_on NULL, type, attendees (json),
                    observations, incidents, agreements, has_incident (bool), instructor_id NULL, status (open|closed)
                    UNIQUE(placement_id, sequence)
follow_up_outcomes  id, follow_up_id, plan_outcome_id, degree (1–5), comment NULL

student_reflections id, placement_id, month (YYYY-MM), answers (json), rating (1–5), wants_meeting (bool),
                    submitted_at NULL, tutor_comment NULL                                           UNIQUE(placement_id, month)

evaluations         id, placement_id (UNIQUE), status (draft|completed|closed), instructor_id, global_comment,
                    evaluated_on, competency_avg (decimal 3,1)
evaluation_module_grades     id, evaluation_id, plan_module_id, outcome_grade (decimal 3,1),
                             company_grade (decimal 3,1), module_contribution (decimal 3,1)
evaluation_competency_grades id, evaluation_id, evaluation_competency_id, grade (decimal 3,1)

documents           id, placement_id, type, disk, path, original_name, mime, size, version, uploaded_by
tasks               id, placement_id, type, due_on, assignee_id→users, status (pending|done|cancelled),
                    done_at NULL, reminder_sent_at NULL, source_type/source_id (morph, acción que la completa)
import_runs         id, kind (placements|calendar|outcomes), user_id, original_name, stored_path, status,
                    summary (json), rows (json o tabla hija import_rows), applied_at NULL
activity_log        (spatie/laravel-activitylog)
```

### 5.2 Notas de diseño
- **Blind index del DNI:** `dni` se guarda cifrado (`encrypted` cast) y `dni_hash = HMAC-SHA256(normalizar(dni), clave dedicada)` para búsquedas y unicidad (SEC-12).
- **Snapshots:** `plan_*` y `evaluation_*` guardan el texto de módulos e IE para que no cambien al editar el catálogo (RF-CAT-05).
- **`purge_after`** se calcula al crear/actualizar el expediente (`ends_on` del curso + 2 años) y lo usa `dual:purge`.
- **Decimales:** las notas se guardan como `DECIMAL(3,1)`; los cálculos se hacen en enteros (§8.4).

---

## 6. Arquitectura y diseño técnico

### 6.1 Stack
| Capa | Elección | Motivo |
|---|---|---|
| Framework | **Laravel 12**, PHP 8.3+ | Propuesta del centro |
| BD | **MySQL 8** | Propuesta del centro |
| UI | Blade + **Livewire 3** (+ Alpine). Para el panel admin se PUEDE usar Filament; ver §13 C-16 (CSP) antes de decidir | Datatables, filtros y formularios sin SPA |
| CSS | Tailwind CSS con los tokens de §11 | Marca centralizada |
| Excel | `maatwebsite/excel` (PhpSpreadsheet): lee `.xls` BIFF y `.xlsx/.xlsm` | Un solo lector |
| PDF | `barryvdh/laravel-dompdf` con fuente embebida (Carlito, §11) | Sin dependencias de Chromium en el servidor |
| Roles | `spatie/laravel-permission` | |
| Auditoría | `spatie/laravel-activitylog` | |
| Colas | Driver `database` (o Redis si hay) + `queue:work` supervisado | Importaciones, PDFs, emails |
| Scheduler | `schedule:run` cada minuto (cron) | Avisos, purga, estados |
| Tests | **Pest** | |

### 6.2 Organización del código (por dominio)
```
app/
  Domain/
    Placements/   (modelos, acciones: AssignTutor, ChangeInstructor, SendStudentInvitation, ComputeStatus)
    Imports/      (PlacementsXlsmParser, CalendarXlsParser, OutcomesXlsxParser, ImportPreview, ApplyImport)
    Catalog/      (Cycle, Module, LearningOutcome, ImportOutcomes)
    Planning/     (IndividualPlan, PlanTemplate, CoverageCalculator)
    FollowUps/
    Evaluation/   (GradeCalculator, EvaluationPdf)
    Tasks/        (TaskGenerator, TaskRules, ReminderDispatcher)
    Retention/    (PurgeExpiredData)
  Http/ (controladores finos, FormRequests)
  Livewire/ (pantallas)
  Policies/
config/dual.php   (pesos, plazos de tareas, caducidad del enlace, retención)
```
Las acciones de dominio son clases invocables y testeables; los controladores y componentes Livewire solo validan, autorizan y delegan.

### 6.3 `config/dual.php` (valores iniciales)
```php
return [
    'grading' => [
        'outcomes_weight'     => 70,   // % nota IE del módulo
        'competencies_weight' => 30,   // % media de competencias
        'module_weight'       => 25,   // % de la nota de empresa en la nota final del módulo
        'decimals'            => 1,    // truncado, sin redondeo
    ],
    'invitation_ttl_days' => 7,
    'reminder_days_before' => 2,
    'retention_years' => 2,
    'tasks' => [ /* plazos por defecto — [Pendiente] */
        'instructor'  => ['from' => 'start', 'days' => 7],
        'documents'   => ['from' => 'start', 'days' => -7],
        'plan'        => ['from' => 'start', 'days' => 15],
        'follow_ups'  => ['strategy' => 'evenly_spaced', 'count' => 3],
        'evaluation'  => ['from' => 'end',   'days' => -15],
    ],
];
```
Los pesos son **fijos para todos los ciclos** y no se editan desde la app.

### 6.4 Trabajos programados
| Comando | Frecuencia | Qué hace |
|---|---|---|
| `dual:task-reminders` | diario 07:00 | Email de las tareas que vencen en 2 días y siguen pendientes (RF-TAR-06) |
| `dual:refresh-statuses` | diario 06:00 | Recalcula los estados de los expedientes por fecha (RF-EXP-03) |
| `dual:expire-invitations` | diario | Marca como caducados los enlaces de más de 7 días |
| `dual:reflection-reminders` | día 25 | RF-REF-04 |
| `dual:weekly-digest` | lunes 07:00 | RF-TAR-07 (opcional) |
| `dual:purge --dry-run` / `dual:purge` | mensual / diario | RF-RET-02/03 |

---

## 7. Importaciones: especificación de parsers

Principio común: **parsear → validar → vista previa → aplicar en transacción**. El parser nunca escribe en la BD. Los ficheros subidos van al disco privado `imports/` y se borran con la retención (RF-RET-02). Los ficheros de ejemplo anonimizados se usan como *fixtures* de los tests.

### 7.1 `datosAlumnos-*.xlsm` (expedientes)
- Hoja `ALUMNOS`, cabecera en la fila 1, **mapeo por nombre de cabecera** (no por posición).
- Leer hasta la fila cuyo primer valor sea `</Fin>` o hasta 2 filas vacías seguidas (la hoja declara unas 65 000 filas).
- El fichero es `.xlsm` pero **no tiene macros**: abrir siempre en modo solo datos y no ejecutar ni conservar VBA.

| Columna | Destino | Transformación |
|---|---|---|
| `COD_CENTRO` | validación | DEBE ser `013020`; si no, error de fila |
| `MODALIDAD` | `placements.contract_type` | `Beca`→`beka`, `Contrato`→`kontratua` |
| `CURSO_ACADEMICO` | `academic_year` | `2026` → `2026-27` |
| `FECHA_INICIO`, `FECHA_FIN` | `starts_on`, `ends_on` | texto `2026-06-17 00:00:00.0` → fecha |
| `DNI` | `students.dni` | normalizar (mayúsculas, sin espacios/guiones), validar letra de control |
| `NOMBRE`, `APELLIDO_1`, `APELLIDO_2`, `SEXO` | `students.*` | `APELLIDO_2` puede venir vacío |
| `NIVEL`, `ESPECIALIDAD` | `cycle_id` | vía `cycle_aliases` |
| `CIF`, `EMPRESA`, `TERRITORIO2` | `companies` | upsert por CIF |
| `ANULADA`, `RENUNCIA`, `BAJA`, `F_BAJA`, `RAZON_BAJA` | estado | RF-IMP-09; `0` = vacío |
| `*_FORMEMPRESA` | `prior_*` | `0` = sin prácticas previas |
| resto (`LANEKI_*`, `MISMA_EMPRESA*`…, `TRABAJADOR_EMPRESA`) | `raw_import` (json) | sin explotar |

### 7.2 `listado_informePracticasEspecSinObs-*.xls` (calendario)
Es un informe, no una tabla. Máquina de estados por filas:
1. `^Espezialitatea:\s*(.+?)\s*-\s*Loe` → ciclo actual (nombre en euskera → `cycle_aliases`).
2. `^Ikasturtea:\s*(\S+)` → nivel/curso (`2.GLH`/`2.ELH`); `Ordu kop.` se ignora.
3. La fila que empieza por `Ikaslea` es la cabecera; mapear columnas por su texto (`Dei.`, `Hasiera`, `Amaiera`, `Egunen kop.`, `Al`…`Ig`, `Hasi. ordua`, `Buk. ordua` ×2, `Txan.`, `OE`, `GO`, `Enpresa`).
4. Filas de datos: si `Ikaslea` está vacío, **heredar** el alumno de la fila anterior del mismo bloque.
5. Fechas `2026/09/01`; días de la semana = columnas con `X`; `Txan. = X` → `rotating_shifts = true`.
6. Emparejamiento: `normalizar("Apellido1 Apellido2, Nombre")` (minúsculas, sin tildes, espacios colapsados) + `normalizar(empresa)` + ciclo. Solo se acepta una pareja única; si no, queda *pendiente de emparejar* (RF-CAL-03).

### 7.3 `IE_Ziklo_<CÓDIGO>.xlsx` (catálogo)
- Primera hoja; solo se lee la **columna A**.
- `^MOD\s*(\d+)\s*_\s*(.+)$` → módulo (número, nombre).
- `^IE\s*(\d+)\s*\.\s*(.+)$` → IE del módulo actual.
- Normalizar espacios (colapsar dobles y recortar). Se ignoran la fila 1 y las columnas B–L.
- Clave: ciclo + nº de módulo + nº de IE. Se informa de lo nuevo, lo cambiado y lo desaparecido (que se desactiva).
- Ejemplo WAG esperado en los tests: **9 módulos, 63 IE** (7, 7, 9, 5, 7, 7, 9, 6, 6).

---

## 8. Reglas de negocio y cálculos

### 8.1 Ficha completa
`completa = tiene los datos obligatorios de carga (DNI, nombre, apellido 1, ciclo, curso, empresa, fechas) ∧ tiene tutor vigente`.
Al pasar a completa se generan las tareas (RF-TAR-01). El email **no** forma parte de "completa", pero hace falta para enviar el acceso (RF-AUT-03).

### 8.2 Un alumno, una empresa
Restricción `UNIQUE(student_id, academic_year_id)` en `placements`. Cambiar de empresa = editar el expediente (lo registra el historial), nunca crear otro.

### 8.3 Estados del expediente
| Estado | Condición |
|---|---|
| `pendiente_inicio` | hoy < `starts_on` |
| `plan_pendiente` | ha empezado y el plan no está activo |
| `en_curso` | plan activo y la evaluación no está completada |
| `evaluacion_pendiente` | faltan ≤ 15 días para `ends_on` o ya pasó, y no hay evaluación completada |
| `cerrado` | evaluación cerrada |
| `baja` | baja/renuncia/anulación (importada o manual); manda sobre todos los demás |

### 8.4 Cálculo de notas (fijo para todos los ciclos)
Notas de entrada: `IE_m` (0–10, un decimal) por módulo del plan; `C1…C5` (0–10, un decimal).
```
mediaComp      = trunc1( (C1+C2+C3+C4+C5) / 5 )
notaEmpresa_m  = trunc1( 0,70 · IE_m + 0,30 · mediaComp )
aportación_m   = trunc1( 0,25 · notaEmpresa_m )      ← [Pendiente: confirmar, §13 C-11]
trunc1(x)      = ⌊x · 10⌋ / 10     (trunca, NO redondea)
```
**Implementación obligatoria en aritmética entera** (décimas y centésimas) para evitar errores de coma flotante (p. ej. `floor(0.7*8*10)` puede dar 55,99…):
```php
// todas las notas en décimas (int): 7,8 → 78
$avgTenths      = intdiv($c1 + $c2 + $c3 + $c4 + $c5, 5);                // trunc1 de la media
$companyTenths  = intdiv(70 * $ieTenths + 30 * $avgTenths, 100);         // trunc1
$contribTenths  = intdiv(25 * $companyTenths, 100);                      // trunc1
```
Ejemplo de test: IE = 8,0; competencias 7, 8, 6, 9, 7 → media 7,4 → nota de empresa 7,82 → **7,8** → aportación 1,95 → **1,9**.

---

## 9. Seguridad y protección de datos

Basado en la guía de seguridad Laravel; las desviaciones se justifican y se recogen en §13.

### 9.1 Configuración y despliegue
| ID | Requisito |
|---|---|
| SEC-01 | `APP_DEBUG=false` y `APP_ENV=production` en producción; comprobación al arrancar de que `APP_KEY` y las claves obligatorias existen. |
| SEC-02 | HTTPS obligatorio (`URL::forceScheme('https')`, HSTS). `trusted_proxies` con IPs concretas, nunca `*`. |
| SEC-03 | Sesión en BD; `secure`, `http_only`, `same_site=lax`; duración 120 min de inactividad; `session()->regenerate()` al hacer login; invalidar sesión y token al salir. |
| SEC-04 | `.env` fuera del control de versiones; `.env.example` sin secretos. |
| SEC-05 | `composer audit` y `npm audit` en CI; `composer.lock` versionado. |

### 9.2 Autenticación
| ID | Requisito |
|---|---|
| SEC-06 | Contraseñas con `hashed` cast (bcrypt 12 o Argon2id). Política: **mínimo 12 caracteres + `uncompromised()`**, sin reglas de composición obligatorias (desviación justificada en §13 C-13). |
| SEC-07 | Limitación de intentos: login 5/min por IP+email; recuperación de contraseña 3/h; envío de invitaciones 30/h por tutor. |
| SEC-08 | Enlaces de invitación: ruta firmada temporal, *token* de un solo uso guardado como hash, invalidado al usarse, al reenviarse o al cambiar el email. |
| SEC-09 | 2FA (TOTP) **obligatorio para admin**, opcional para tutores. |

### 9.3 Autorización y datos
| ID | Requisito |
|---|---|
| SEC-10 | Policies en todos los modelos con datos personales; tests de autorización por rol para cada ruta (matriz de §3). Ninguna ruta sin middleware `auth` salvo login, recuperación e invitación. |
| SEC-11 | `$fillable` explícito en todos los modelos; prohibido `$guarded = []`; creación con `$request->validated()`/`safe()->only()`. |
| SEC-12 | **Cifrado en reposo** de DNI y teléfonos (`encrypted` cast) + *blind index* HMAC para buscar el DNI. Emails de alumno sin cifrar (hacen falta para el login). |
| SEC-13 | Consultas parametrizadas; prohibido interpolar entrada en `whereRaw`/`orderByRaw`; ordenación de tablas con lista blanca de columnas. |
| SEC-14 | XSS: Blade `{{ }}`; prohibido `{!! !!}` con texto de usuario (reflexiones, observaciones y textos de IE incluidos). `@js`/`@json` para pasar datos a JS. |
| SEC-15 | CSRF en todos los formularios (por defecto en Livewire). |
| SEC-16 | Cabeceras: `Content-Security-Policy` (`default-src 'self'; frame-ancestors 'none'; font-src 'self'; img-src 'self' data:`), `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` mínima. `X-XSS-Protection` **no** se envía, o se envía con `0` (desviación de la guía, §13 C-13). |

### 9.4 Ficheros
| ID | Requisito |
|---|---|
| SEC-17 | Validación de subida: lista blanca de MIME + extensión, tamaño máximo, nombre de fichero regenerado (UUID); se guarda el nombre original solo para mostrarlo. |
| SEC-18 | Disco privado; descarga mediante controlador que autoriza y hace `Storage::download()`; nunca URLs públicas ni rutas tomadas de la petición. |
| SEC-19 | Excel importados: tamaño máximo de 5 MB, procesado en cola, sin evaluar fórmulas externas ni macros; límite de filas (p. ej. 5 000) para evitar agotar la memoria. |

### 9.5 Colas, logs y emails
| ID | Requisito |
|---|---|
| SEC-20 | Los *jobs* que llevan datos personales implementan `ShouldBeEncrypted`. |
| SEC-21 | Canal de log `security`: logins fallidos, cambios de rol, asignaciones de tutor, envíos de invitación, importaciones, descargas de documentos y ejecuciones de la purga. **Sin DNI ni contenido de reflexiones** en los logs. |
| SEC-22 | Los emails de aviso llevan el **mínimo** de datos personales: nombre del alumno y tipo de tarea, con enlace a la app. Nunca DNI, notas ni texto de reflexiones. |
| SEC-23 | Envío desde el dominio institucional con SPF/DKIM/DMARC configurados **[Pendiente: dominio, §13 C-15]**. |

### 9.6 RGPD / LOPDGDD
| ID | Requisito |
|---|---|
| SEC-24 | Registro de actividades de tratamiento y base jurídica validados por el **Delegado de Protección de Datos** antes de producción (alumnos, instructores, tutores). |
| SEC-25 | Minimización: solo se importan y explotan las columnas que necesita la app; el resto va a `raw_import` y se borra con la retención. |
| SEC-26 | Retención de 2 años con borrado físico (RF-RET-*) y copias de seguridad con rotación ≤ 35 días. |
| SEC-27 | Texto informativo en la activación de la cuenta del alumno y aviso legal accesible desde el pie de página. |
| SEC-28 | Ejercicio de derechos (acceso, rectificación): el admin puede exportar todos los datos de un alumno en JSON/PDF. |
| SEC-29 | Puede haber **alumnos menores de edad** (CFGM): no se piden más datos que los del Excel oficial; ver §13 C-9. |

---

## 10. UX, accesibilidad e idiomas

Objetivo: **WCAG 2.2 nivel AA** en todas las pantallas (obligatorio además para administraciones públicas, RD 1112/2018).

### 10.1 Principios de experiencia
| ID | Requisito |
|---|---|
| UX-01 | **Tarea primero:** cada inicio responde "¿qué tengo que hacer ahora?". Acciones principales visibles sin hacer scroll en 1366×768. |
| UX-02 | Navegación coherente en todas las pantallas (mismo menú y mismo orden) — SC 3.2.3. Menú según el rol (el alumno no ve "Mis alumnos"). |
| UX-03 | Formularios largos (alta manual, evaluación) en secciones con guardado de borrador; el usuario nunca pierde lo escrito por caducidad de la sesión (aviso 5 min antes, SC 2.2.1). |
| UX-04 | Confirmación explícita para acciones con efecto externo o irreversible: enviar el acceso, envío masivo, aplicar una importación, cerrar una evaluación, cambiar de tutor. El diálogo dice **qué** pasará y a **quién** ("Se enviará un enlace a a•••@ejemplo.com"). |
| UX-05 | Vista previa de importación con resumen arriba (crear X · actualizar Y · errores Z) y filtros por tipo de fila; los errores con texto que explica cómo corregirlos (SC 3.3.3). |
| UX-06 | **El estado nunca se comunica solo con color** (SC 1.4.1): tareas = icono + texto + color; grado 1–5 = número + color; estados del expediente = etiqueta con texto. |
| UX-07 | Responsive hasta 320 px de ancho sin scroll horizontal (SC 1.4.10); el formulario de seguimiento es usable en el móvil en la empresa. |
| UX-08 | Tablas de datos con `<table>` semántica, `<th scope>`, ordenación anunciada (`aria-sort`) y paginación por teclado; en móvil se convierten en tarjetas. |
| UX-09 | Mensajes de estado (guardado, importación terminada, error) en región `aria-live="polite"` (SC 4.1.3). |
| UX-10 | Estados vacíos útiles: "Aún no hay alumnos asignados. El administrador asigna tutores en *Asignación*". |

### 10.2 Accesibilidad técnica (checklist DEBE)
- Contraste de texto ≥ **4,5:1** (≥ 3:1 para texto grande y componentes de UI) — ver tokens accesibles en §11 y el conflicto §13 C-1.
- Foco visible en todos los controles (anillo de 2 px, contraste ≥ 3:1) y no tapado por elementos fijos (SC 2.4.11).
- Zonas pulsables ≥ **24×24 px** (SC 2.5.8); en móvil, objetivo de 44×44 px.
- Todo operable con teclado; los modales retienen el foco, se cierran con `Esc` y lo devuelven al botón que los abrió.
- Botones con solo icono con `aria-label`; iconos decorativos con `aria-hidden="true"`.
- Etiquetas `<label>` visibles en todos los campos; errores asociados con `aria-describedby` y resumen de errores al principio del formulario.
- Sin arrastrar y soltar como única forma de hacer nada (SC 2.5.7): reordenar actividades del plan con botones arriba/abajo.
- No repetir datos ya introducidos (SC 3.3.7, RF-ALT-04).
- Autenticación sin pruebas cognitivas (SC 3.3.8): permitir pegar la contraseña y usar gestores de contraseñas; sin CAPTCHA de imagen.
- Zoom al 200 % sin pérdida de contenido; `lang="eu"`/`lang="es"` en `<html>` y en fragmentos de otro idioma (SC 3.1.2).
- PDFs generados: título, idioma y orden de lectura; los PDFs oficiales para imprimir quedan exentos de PDF/UA, pero DEBEN tener texto seleccionable (no imágenes).
- Auditoría con axe-core en CI + revisión manual con NVDA/VoiceOver antes de cada entrega.

### 10.3 Idiomas
| ID | Requisito |
|---|---|
| UX-11 | Interfaz en **euskera (por defecto)** y **castellano**, con selector persistente por usuario. Todos los textos en ficheros de idioma de Laravel (`lang/eu`, `lang/es`); ningún texto fijo en el código. |
| UX-12 | Los contenidos de catálogo (módulos, IE) están **solo en euskera** y se muestran en euskera en ambas interfaces, marcados con `lang="eu"`. |
| UX-13 | Formatos según el idioma: fecha `2026/11/27` (eu) / `27/11/2026` (es); decimales con coma. |

---

## 11. Marca (design tokens)

Fuente: plantillas oficiales del centro (aurkezpen eta ariketa-dokumentuak Miguel Altuna LH). Los tokens marcados ⚠️ son **ajustes de accesibilidad** que la marca original no incluye y que requieren la aprobación del responsable de imagen (§13 C-1, C-2, C-3).

### 11.1 Color
| Token | Valor | Uso | Contraste sobre blanco |
|---|---|---|---|
| `brand-navy` | `#193C6A` | Color principal: cabecera, botones primarios, títulos | 11,08 ✅ |
| `brand-cyan` | `#3DB3E5` | Acento **solo decorativo** sobre blanco, o texto **sobre navy** (4,63 ✅) | 2,39 ❌ como texto |
| ⚠️ `brand-cyan-text` | `#1A75A0` | Variante accesible del cian para texto y enlaces sobre blanco | 5,13 ✅ |
| `ink` | `#1B2A3D` | Texto principal | 14,53 ✅ |
| `muted` | `#5B6B80` | Texto secundario (sobre blanco; sobre `light` 4,98) | 5,44 ✅ |
| `light` | `#EEF6FB` | Paneles y fondos de tarjeta | — |
| `line` | `#D3E2EE` | Bordes **decorativos** (no para delimitar campos de formulario: 1,32) | — |
| ⚠️ `bad` | `#B03A36` | Error / vencido (fondo `#FBECEB`: 5,22 ✅). La marca usaba `#C94A46`, que sobre ese fondo da 4,02 ❌ (detectado por axe, ADR-0014) | ≥ 5,2 ✅ |
| `good` | `#2E9E6B` | Correcto / hecho: solo iconos y fondos (`#E8F5EF`) | 3,38 ⚠️ solo UI/texto grande |
| ⚠️ `good-text` | `#237A52` | Texto de "correcto/hecho" | 5,28 ✅ |
| ⚠️ `warn` | `#965700` | "Vence en ≤ 2 días" (no existe en la marca; `#A35F00` daba 4,47 sobre su fondo, ADR-0014) | ≥ 5,2 ✅ |
| `field-border` | `#5B6B80` (= `muted`) | Borde de los campos de formulario (≥ 3:1) | 5,44 ✅ |

Regla de marca que se mantiene: **rojo y verde solo para mal/bien** (error/vencido, hecho/correcto). El resto de estados se distinguen con navy/muted + icono + texto.

### 11.2 Tipografía
- Marca: **Calibri** (texto) y **Consolas** (monoespaciada). Calibri no se puede servir como *webfont* sin licencia (§13 C-4). Pila web propuesta: `font-family: Calibri, Carlito, "Segoe UI", Arial, sans-serif;` con **Carlito** (métricamente compatible, licencia OFL) alojada en el propio servidor (`font-src 'self'`) y embebida en los PDF.
- Escala: 14 px mínimo para texto de interfaz, 16 px para cuerpo; títulos en negrita, alineados a la izquierda, en `brand-navy`.
- "Eyebrow" (antetítulo en mayúsculas de la marca): `brand-cyan-text` sobre blanco o `brand-cyan` sobre navy.

### 11.3 Logos y elementos
- Logo de color (`logo-color.png`) en la cabecera sobre blanco; logo blanco (`logo-white.png`) sobre navy (pantalla de login).
- Pie institucional: Eusko Jaurlaritza + FP Euskadi. La licencia CC BY-NC-SA de las presentaciones **no** se aplica a la app (es software de gestión con datos personales).
- PDFs (evaluación, informe): reproducen la cabecera de la ficha oficial con los logos de la plantilla de evaluación (mismas imágenes que el documento actual) y la dirección del centro (Agirrebide 2, 20570 Bergara).
- Estilo: fondo blanco, mucho espacio en blanco, tarjetas `light`; sin bandas de color decorativas ni subrayados bajo los títulos (regla de la marca). La navegación de la app sí necesita una barra; ver §13 C-5.

---

## 12. Requisitos no funcionales, pruebas y criterios de aceptación

### 12.1 No funcionales
| ID | Requisito |
|---|---|
| RNF-01 | Escala de diseño: 1 centro, ≤ 50 tutores, ≤ 1 000 expedientes/curso, 3 cursos en línea como máximo (2 años de retención + el curso actual). |
| RNF-02 | P95 < 500 ms en listas y fichas con 1 000 expedientes; importación de 1 000 filas < 60 s en cola. |
| RNF-03 | Navegadores: últimas 2 versiones de Chrome, Firefox, Edge y Safari; Safari iOS / Chrome Android. |
| RNF-04 | Copias de seguridad diarias cifradas, rotación ≤ 35 días, restauración probada cada trimestre. |
| RNF-05 | Alojamiento en la UE **[Pendiente: infraestructura]**. |
| RNF-06 | Eager loading en listas; `Model::preventLazyLoading()` fuera de producción. |
| RNF-07 | Registro de errores sin datos personales (o con datos enmascarados). |

### 12.2 Estrategia de pruebas (Pest)
- **Unitarias:** `GradeCalculator` (tabla de casos incluyendo el ejemplo de §8.4, extremos 0/10 y truncados como 6,99 → 6,9), normalizadores (DNI, nombres, alias de ciclo), generador de tareas.
- **Parsers** con los 3 ficheros de ejemplo como *fixtures*: contadores esperados (5 alumnos en el `.xlsm`; periodos heredados en el `.xls`; WAG = 9 módulos / 63 IE).
- **Autorización:** test por cada celda de la matriz de §3 (permitido/403).
- **Feature:** flujo completo importar → asignar tutor → ficha completa → tareas → enviar acceso → activar cuenta.
- **Retención:** `dual:purge` borra todo lo que debe y **no** borra empresas.
- **Accesibilidad:** axe-core (Playwright) en las pantallas principales; ninguna violación *serious/critical*.
- Cobertura ≥ 80 % en `app/Domain`.

### 12.3 Criterios de aceptación de la fase 1 (resumen)
1. El admin importa los dos Excel de ejemplo: la vista previa muestra los 5 alumnos y empareja los periodos; las filas con conflicto se pueden resolver a mano.
2. El admin asigna tutores en bloque; el tutor ve solo sus alumnos y los IE de sus ciclos.
3. Al asignar el tutor se generan las tareas con sus estados (texto + icono + color) y el aviso de los 2 días llega por email.
4. El tutor introduce el email y envía el acceso; el alumno lo activa y ve solo lo suyo; un enlace reutilizado o caducado se rechaza.
5. Todas las pantallas pasan axe-core sin violaciones graves y se pueden usar solo con teclado.
6. Los tests de §12.2 están en verde en CI.

---

## 13. Áreas de preocupación y conflictos entre pautas

Esta sección recoge los puntos en los que **las pautas (marca, seguridad, accesibilidad, protección de datos) o las decisiones del centro se contradicen** y no se pueden cumplir todas a la vez. Para cada una se indica qué no se puede cumplir, qué propone esta especificación y **quién tiene que decidir**. Los puntos marcados 🔴 bloquean el inicio de la parte afectada.

### Conflictos entre pautas

**C-1 🔴 Cian de la marca vs. contraste WCAG.**
- **Conflicto:** la marca usa el cian `#3DB3E5` para texto (antetítulos) y como color de enlace. Sobre blanco su contraste es **2,39:1**: no llega ni al 4,5:1 del texto ni al 3:1 de los componentes de UI. No se pueden cumplir la marca y WCAG 2.2 AA a la vez.
- **Propuesta:** el cian original solo como elemento decorativo o como texto sobre navy (4,63:1). Para texto y enlaces sobre blanco se usa la variante `#1A75A0` (5,13:1).
- **Decide:** responsable de imagen del centro. Sin decisión, el equipo usa la propuesta, porque la accesibilidad es obligación legal para un centro público.

**C-2 Verde de la marca vs. contraste.**
- **Conflicto:** `#2E9E6B` da 3,38:1 sobre blanco, así que no vale como texto normal.
- **Propuesta:** el verde original para iconos y fondos; `#237A52` (5,28:1) para texto.
- **Decide:** responsable de imagen.

**C-3 🔴 Semáforo de prioridades vs. regla de color de la marca vs. WCAG 1.4.1.**
- **Conflicto:** la propuesta original pide una checklist "con colores distintos según prioridad" (rojo/naranja/amarillo/verde). Esto choca con dos pautas:
  - La marca reserva el rojo y el verde para mal/bien y no tiene naranja ni amarillo.
  - WCAG prohíbe comunicar información solo con el color. Además, ningún amarillo legible como texto alcanza 4,5:1 sobre blanco.
- **Propuesta:**
  - Estados con **icono + texto + color**: rojo para *Vencida* (encaja con "mal"), verde para *Hecha* (encaja con "bien").
  - Un ámbar nuevo `#965700` para *Vence en ≤ 2 días*.
  - Navy y gris para *Esta semana* y *Con margen*.
  - Sin amarillo.
- **Decide:** responsable de imagen (ampliar la paleta con el ámbar) y el centro (aceptar que no habrá amarillo).

**C-4 Tipografía Calibri vs. licencia y CSP.**
- **Conflicto:** Calibri es una fuente propietaria de Microsoft. Servirla como *webfont* o embeberla en PDFs generados en el servidor requiere licencia, y cargarla desde un servicio externo rompería la CSP `font-src 'self'`.
- **Propuesta:** la pila `Calibri, Carlito, …`. Quien tenga Calibri instalada la ve; el resto ve Carlito, que es métricamente idéntica y libre (OFL). Carlito va alojada en el propio servidor y embebida en los PDF.
- **Decide:** responsable de imagen, o comprar la licencia web de Calibri.

**C-5 Regla de marca "sin barras ni menús laterales" vs. navegación de la app.**
- **Conflicto:** la guía de marca prohíbe barras de cabecera, listas laterales y líneas bajo los títulos. Esa regla viene de las **presentaciones**, pero una aplicación necesita una navegación fija y coherente (WCAG 3.2.3) y una cabecera con el logo.
- **Propuesta:** aplicarla solo a los elementos decorativos. La app tiene una barra superior blanca con el logo y el menú, sin bandas de color, y en móvil un menú desplegable. No hay menú lateral.
- **Decide:** responsable de imagen (confirmar la interpretación).

### Conflictos entre decisiones del centro y la protección de datos

**C-6 🔴 Conservar 2 años vs. obligación de conservar los documentos de evaluación.**
- **Conflicto:** el centro ha decidido borrar todo a los 2 años. Sin embargo, la ficha de evaluación firmada forma parte de la documentación de evaluación, que la normativa educativa puede obligar a conservar más tiempo.
- **Propuesta:**
  - La app **no** es el archivo oficial. Antes de cada purga, el admin recibe la lista y descarga los PDF firmados para archivarlos en el sistema oficial del centro (RF-RET-03).
  - La purga no se ejecuta sin una confirmación explícita la primera vez.
- **Decide:** dirección del centro + Delegado de Protección de Datos. **No es una opinión jurídica**: hay que confirmarlo antes de activar `dual:purge` en producción.

**C-7 🔴 "Las empresas no se borran nunca" vs. limitación del plazo de conservación (RGPD art. 5.1.e).**
- **Conflicto:** las empresas son personas jurídicas y conservarlas no plantea problema. Pero si la empresa es una **persona física** (autónomo, con NIF en lugar de CIF), su registro contiene datos personales que no se pueden conservar indefinidamente sin justificación. Además, los instructores y sus teléfonos y emails sí son datos personales.
- **Propuesta:**
  - Las empresas se conservan siempre (decisión del centro).
  - Se marcan con `is_natural_person` cuando el identificador es un NIF/NIE (empieza por un dígito o por X, Y, Z, K, L, M).
  - Para esas empresas, al purgarse su último expediente se conserva solo la razón social y se seudonimiza el identificador.
  - Los instructores se borran con su último expediente (RF-RET-05).
- **Decide:** DPO.

**C-8 El instructor no tiene acceso, pero se tratan sus datos.**
- **Conflicto:** guardamos el nombre, teléfono y email del instructor sin que esa persona use la app ni reciba la información del RGPD por la app.
- **Propuesta:** la información se da al instructor por la vía del convenio o contrato con la empresa, y se muestra un aviso al tutor al introducir los datos (RF-INS-04).
- **Decide:** DPO (base jurídica y texto informativo).

**C-9 Alumnos menores de edad.**
- **Conflicto:** en los ciclos de grado medio puede haber alumnos de 16–17 años. La app crea cuentas a menores y envía emails a direcciones que podrían no ser suyas, mientras que la minimización exige no pedir más datos.
- **Propuesta:** no se piden datos de los tutores legales. El email lo introduce el tutor (preferiblemente el institucional del alumno). El texto informativo se adapta a menores.
- **Decide:** DPO.

### Contradicciones internas de los requisitos

**C-10 🔴 Lo que puede ver el admin: propuesta original vs. decisiones posteriores.**
- **Conflicto:** la propuesta dice a la vez dos cosas incompatibles:
  1. "El admin **no** debe ver la página de datos de cada alumno" ni las acciones de tutoría.
  2. "Tutor/admin pueden generar el **informe PDF** con evaluación, seguimientos y datos".

  Además, las decisiones posteriores hacen que el admin edite datos del alumno, el instructor y la modalidad. Hoy el admin no puede generar un informe con información que no tiene permiso para ver.
- **Propuesta (la que implementa esta especificación):**
  - El admin **ve y edita los datos administrativos** (alumno, empresa, instructor, tutor, modalidad, documentos).
  - **No ve** el plan, los seguimientos, las reflexiones ni la evaluación en pantalla.
  - **Sí puede generar el informe PDF**, que se registra en la auditoría.
- **Decide:** el centro. Las alternativas son dos:
  - (a) dar al admin acceso de lectura a la tutoría;
  - (b) quitar al admin la generación del informe.

**C-11 El 25 % de la nota de empresa en el módulo.**
- **Conflicto:** la ficha dice que la nota de empresa pesa un 25 % en la nota final del módulo, pero el 75 % restante (la nota del centro) **no está en la app**. La app no puede calcular la nota final del módulo, solo la "aportación". Si la aportación se trunca a un decimal (1,95 → 1,9), el alumno pierde hasta 0,09 puntos frente al cálculo con decimales.
- **Propuesta:** la app muestra la nota de empresa (truncada) y su aportación al módulo, y no calcula la nota final del módulo.
- **Decide:** el centro. Hay que confirmar que la aportación también se trunca o si se muestra con dos decimales.

**C-12 Tutores que comparten un ciclo y editan el catálogo.**
- **Conflicto:** el tutor puede cambiar los IE de su ciclo. Si un ciclo tiene varios tutores, el cambio de uno afecta a todos los demás y a los cursos siguientes. Esto choca con la decisión de que el catálogo "no cambie de un curso a otro salvo decisión".
- **Propuesta:**
  - Los cambios se registran en la auditoría y se notifican a los demás tutores del ciclo y al admin.
  - Los planes ya hechos no se ven afectados (snapshots, RF-CAT-05).
  - Se PUEDE añadir más adelante un flujo de "propuesta de cambio" que apruebe el admin.
- **Decide:** el centro.

### Desviaciones justificadas de la guía de seguridad

**C-13 La guía de seguridad Laravel frente a las prácticas actuales y la UX.**
- **Composición de contraseña:** la guía exige mayúsculas, minúsculas, números y símbolos. Esta especificación aplica **mínimo 12 + `uncompromised()`, sin reglas de composición**, como recomienda NIST SP 800-63B: la composición obligatoria empeora la usabilidad (y WCAG 3.3.8) sin mejorar la seguridad.
- **`uncompromised()`:** envía a un servicio externo (Have I Been Pwned) un prefijo de 5 caracteres del hash SHA-1 de la contraseña (k-anonimato). Ni la contraseña ni ningún dato del alumno salen del servidor, pero es una conexión externa que el DPO debe conocer. Si no se acepta, se quita esa regla.
- **`X-XSS-Protection: 1; mode=block`:** la guía lo recomienda, pero está obsoleta y en algunos navegadores ha introducido vulnerabilidades. No se envía, o se envía con `0`, y la protección recae en la CSP.
- **URLs firmadas de S3:** la guía usa enlaces temporales de S3. Aquí el disco es local o privado y la descarga pasa por un controlador que autoriza (SEC-18), que da el mismo resultado sin depender de S3.

**C-14 ¿Quién envía el acceso?**
- **Conflicto:** el centro ha decidido que solo el tutor envía el enlace. Si un tutor está de baja, ningún alumno suyo puede recibir el acceso.
- **Propuesta:** el admin no tiene el botón; la solución es reasignar el tutor (RF-TUT-04).
- **Decide:** el centro, si quiere dar también el botón al admin.

**C-15 Dominio de email institucional sin confirmar.**
- **Conflicto:** en los documentos aparecen dos dominios distintos: `@imaltuna.com` (ficha de evaluación) y `@maltuna.eus` (plantillas de presentación). Hace falta saber desde qué dominio se envían los emails (SPF/DKIM/DMARC) y cuál se usará para un futuro SSO.
- **Decide:** responsable TIC del centro.

**C-16 CSP estricta vs. Livewire/Alpine/Filament.**
- **Conflicto:** la CSP de SEC-16 no permite `unsafe-eval`. La versión estándar de Alpine (incluida en Livewire) evalúa expresiones y puede necesitarlo, y Filament se apoya en Alpine.
- **Propuesta:** comprobarlo en la primera iteración (*spike*). Si no se puede usar la versión de Alpine compatible con CSP, se documenta la excepción mínima (`'unsafe-eval'` solo en `script-src`) y se acepta el riesgo de forma explícita. Hasta comprobarlo, **no** se elige Filament.
- **Decide:** equipo de ingeniería + responsable de seguridad.

### Riesgos de datos

**C-17 Emparejamiento del calendario sin DNI.**
- **Riesgo:** el `.xls` no trae DNI. Emparejar por nombre puede asignar los periodos y horarios de una persona a otra (homónimos, nombres abreviados, como en los ficheros anonimizados: "Du Ma, Air").
- **Mitigación:** solo se acepta una pareja única exacta; todo lo demás se confirma a mano (RF-CAL-03). Se recomienda pedir a la fuente un listado con DNI.

**C-18 Reimportación vs. ediciones manuales.**
- **Riesgo:** si el admin corrige a mano un dato que viene del Excel (p. ej. el nombre de la empresa), la siguiente importación lo sobrescribe.
- **Mitigación:** el indicador "dato importado" (RF-EXP-02) y el detalle de los cambios en la vista previa. Si no basta, PUEDE añadirse "bloquear este campo frente a importaciones".

---

## 14. Preguntas abiertas

| # | Pregunta | Afecta a | Bloquea |
|---|---|---|---|
| P-1 | Fechas y contenido de cada uno de los 3 seguimientos | RF-SEG-01, RF-TAR-03 | Fase 1 (contenido); se arranca con el reparto a partes iguales |
| P-2 | Plazos por defecto de las demás tareas (plan, documentos, evaluación) | RF-TAR-02 | No (configurables) |
| P-3 | ¿El grado 1–5 es por IE o por actividad? | RF-SEG-02, RF-PLA-04 | Fase 2 |
| P-4 | ¿Cada cuánto se descargan y reimportan los ficheros? | RF-IMP-06, C-18 | No |
| P-5 | ¿Desde cuándo cuentan los 2 años? ¿Se borran los instructores? | RF-RET-01/05, C-6, C-7 | Activar la purga |
| P-6 | Significado de `LANEKI_BAINO_LEHEN` / `LANEKI_ONDOREN` | §7.1 | No |
| P-7 | Admin y la tutoría (C-10), truncado del 25 % (C-11), acceso por el admin (C-14) | §3, §8.4 | Fase 2 |
| P-8 | Paleta ampliada y tipografía (C-1 a C-5) | §11 | Diseño de la UI |
| P-9 | Dominio de email, alojamiento (UE) y DPO (C-6 a C-9, C-15) | §9, RNF-05 | Producción |

---

## 15. Plan de entregas

**Fase 0 — Preparación (1–2 semanas)**
- Repositorio, CI (Pest, `composer audit`, axe-core), entornos, `config/dual.php`.
- Prueba técnica (*spike*) de CSP con Livewire/Alpine (C-16).
- Tokens de marca en Tailwind (con las decisiones de C-1 a C-5).
- Validación de la base jurídica con el DPO.

**Fase 1 — Núcleo (MVP)**
1. Autenticación, roles, policies y 2FA del admin.
2. Catálogo: importación del Excel de IE con vista previa.
3. Importación de expedientes y calendario con vista previa, conflictos y emparejamiento manual.
4. Alta manual (Orokorra), lista de alumnos, ficha (datos, instructor con histórico, historial de cambios).
5. Asignación de tutores (individual y en bloque) y ciclos de tutor (automáticos y manuales).
6. Botón "Enviar acceso al alumno" y activación de la cuenta.
7. Documentos privados.
8. Tareas, checklist, avisos de 2 días y estados del expediente.
9. Seguimientos (3), con su contenido básico.
10. Inicios por rol.

**Fase 2 — Seguimiento pedagógico**
- Plan individual con selección de módulos/IE, plantillas y matriz automática.
- Reflexión mensual del alumno con recordatorios.
- Evaluación final con cálculo y PDF oficial.
- Informe PDF del alumno.

**Fase 3 — Operación y mejoras**
- Purga de retención (tras resolver C-6, C-7 y P-5).
- Resumen semanal, exportaciones masivas, SSO.
