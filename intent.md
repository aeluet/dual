# intent.md — Aplicación de seguimiento DUAL

> Resultado de la lluvia de ideas sobre la propuesta `Prompt-a Aplikazioa.md`.
> Marcado: **[Propuesta]** = lo que ya pedía el documento · **[Idea]** = aportación de la lluvia de ideas · **[Pregunta]** = decisión pendiente.

---

## 1. Intención

Crear una aplicación web para el centro que centralice el seguimiento del alumnado en **DUAL Orokorra** y **DUAL Intentsiboa**, sustituyendo los Excel y documentos sueltos actuales, para que **administración y tutores** trabajen menos y no se les pase ningún plazo.

**El éxito se mide así:**
- Un tutor sabe, al abrir la app, qué tiene pendiente esta semana y con qué alumno.
- Ningún plan individual, seguimiento o evaluación se queda sin hacer por olvido (avisos automáticos).
- La ficha de evaluación final y el informe PDF se generan desde la app, sin copiar datos a mano.
- Los datos de beca/contrato se cargan una vez desde Excel y no se vuelven a teclear.

**Stack:** Laravel + MySQL **[Propuesta]**.

---

## 2. Usuarios y permisos

| Rol | Qué puede hacer |
|---|---|
| **Administrador** | Importar Excel (Intentsiboa), **dar de alta a mano** alumnos (Orokorra), **decidir la modalidad** (Orokorra/Intentsiboa) de cada alumno, **asignar el tutor**, **editar los datos del instructor**, gestionar el **catálogo de IE** de todos los ciclos, ver todas las fichas y documentos, subir documentos, generar informes, ver el resumen global. **No** hace las acciones de tutoría (plan, seguimiento, evaluación) **[Propuesta + Decisión]**. |
| **Tutor** | Ver solo **sus** alumnos. Editar datos de alumno/instructor/empresa, **enviar el enlace de acceso** al alumno, hacer el plan individual, los seguimientos y la evaluación, subir documentos, generar el informe PDF. Ve y puede ajustar **solo los IE de su ciclo** **[Decisión]**. |
| **Alumno** | Ver sus datos, los de su instructor y el correo de su tutor; ver (solo lectura) su plan individual y sus documentos; escribir la reflexión mensual. |
| ~~Instructor de empresa~~ | **No tiene acceso a la app [Decisión].** Es un dato del expediente (lo mantienen tutor o admin). |

**[Idea]**
- Implementar con **Policies** de Laravel (`StudentPolicy`: `view`, `update`, `evaluate`…) y un único scope "mis alumnos" para no repetir el filtrado.
- Un alumno puede cambiar de tutor durante el curso → guardar la relación tutor–alumno **por curso académico** (y conservar el histórico).
- Un usuario puede ser a la vez tutor y administrador → roles múltiples (p. ej. `spatie/laravel-permission`).
- **No hay rol de coordinador [Decisión]:** solo admin, tutor y alumno.
- **Un tutor puede llevar más de un ciclo [Decisión].** La asociación tutor ↔ ciclo se hace de dos formas:
  - **automática:** al asignarle un alumno, el ciclo de ese alumno se añade a sus ciclos;
  - **manual:** el admin añade o quita ciclos a un tutor (p. ej. para que prepare plantillas antes de tener alumnos).
  - El tutor ve y ajusta los IE de **todos sus ciclos**, y nada más.

**Ficha completa [Decisión]:** una ficha está completa cuando tiene **los datos que se cargan automáticamente** (los del Excel en Intentsiboa; los mismos campos, introducidos a mano, en Orokorra) **y el tutor asignado**. El instructor y el resto se pueden completar después.

**Acceso por invitación [Decisión]:** el enlace **no se envía automáticamente**. Con la ficha completa, el **tutor** ve en la ficha del alumno el botón **"Enviar acceso al alumno"** y decide cuándo pulsarlo. La app envía un **enlace al email** del alumno para activar su cuenta y poner contraseña.
- **[Idea]** El botón solo está activo si el alumno tiene email (el Excel no lo trae: el tutor o el admin lo meten antes); si falta, el botón indica "falta email".
- **[Idea]** El enlace es firmado, de un solo uso y caduca (p. ej. 7 días); el tutor puede **reenviarlo** y ve el estado ("sin enviar / enviado / caducado / cuenta activa").
- **[Idea]** Si se cambia el email antes de activar, se invalida el enlace anterior y el tutor puede reenviarlo.
- **[Idea]** Envío masivo opcional: "enviar acceso a todos mis alumnos con ficha completa".
- **[Idea]** El mismo mecanismo sirve para los tutores (el admin los crea y reciben su enlace).
- **[Idea, más adelante]** Inicio de sesión con la cuenta Google/Microsoft del centro (SSO) como alternativa.

---

## 3. Carga de datos (Excel)

**[Propuesta]** La app lee los Excel de beca/contrato y extrae: datos del alumno, de la empresa, calendario laboral, número de horas, datos del instructor y del tutor.

### 3.1 Ficheros de origen analizados

Hay **dos ficheros globales** (todos los alumnos del centro en cada uno), no uno por alumno.

**A) `datosAlumnos-*.xlsm` — expedientes (1 fila = 1 alumno/beca-contrato)**
- Una sola hoja `ALUMNOS` (tabla de Excel, sin macros pese a la extensión `.xlsm`). Cabecera en la fila 1; los datos terminan en una fila marcadora **`</Fin>`** (el rango declarado llega a ~65.000 filas vacías → leer hasta `</Fin>`).
- 53 columnas en castellano y mayúsculas. Las útiles:

| Grupo | Columnas | Uso en la app |
|---|---|---|
| Centro | `COD_CENTRO`, `CENTRO`, `TITULARIDAD_CENTRO`, `TERRITORIO` | Validar que es nuestro centro (013020) |
| Expediente | `MODALIDAD` (**Beca / Contrato**), `CURSO_ACADEMICO` (año de inicio: `2026` → 2026-27), `FECHA_INICIO`, `FECHA_FIN` | Placement |
| Alumno | `DNI`, `NOMBRE`, `APELLIDO_1`, `APELLIDO_2`, `SEXO` | Student (clave: DNI) |
| Estudios | `NIVEL` (CFGM/CFGS), `FAMILIA`, `ESPECIALIDAD`, `ESPECIALIZACION` | Cycle (nombres en castellano) |
| Empresa | `CIF`, `EMPRESA`, `TERRITORIO2` | Company (clave: CIF) |
| Estado | `FINALIZADO`, `APTO`, `CONTRATO`, `ANULADA`, `RENUNCIA`, `BAJA`, `BAJA_COVID`, `F_BAJA`, `RAZON_BAJA` | Estado del expediente |
| Prácticas previas | `F_INI_PRAC_FORMEMPRESA`, `F_FIN_PRAC_FORMEMPRESA`, `CIF_FORMEMPRESA`, `DENOMINACION_FORMEMPRESA`, `HORASTOTALES_FORMEMPRESA` | Historial (puede ser **otra empresa**; `0` = sin prácticas) |
| Inserción laboral | `LANEKI_BAINO_LEHEN`, `LANEKI_ONDOREN`, `MISMA_EMPRESA[_1/_2]`, `OTRA_EMPRESA…`, `TRABAJO_RELA_ESTUDIOS…`, `CONT_ESTUDIANDO…`, `BUSCA_TRABAJO…`, `TRABAJADOR_EMPRESA` | Fase 3 (encuestas de inserción) |

- Formatos: fechas como texto `2026-06-17 00:00:00.0`; `0` se usa como "vacío" en fechas y CIF; Sí/No en castellano; `TRABAJADOR_EMPRESA` = `N`/`S`.

**B) `listado_informePracticasEspecSinObs-*.xls` — calendario y horario (formato informe, `.xls` antiguo)**
- No es una tabla plana: es un **informe agrupado por especialidad**. Cada bloque tiene:
  - `Espezialitatea: <ciclo en euskera> - Loe (Epealdi arrunta)`, `Txanda: Goizez`, `Ikasturtea: 2.GLH | 2.ELH`, `Ordu kop.: N`
  - cabecera de columnas + una fila por **periodo** del alumno; el nombre solo aparece en la primera fila y las siguientes lo heredan. Hay bloques vacíos (especialidades sin alumnos).
- Columnas por periodo: `Ikaslea` ("Apellido1 Apellido2, Nombre"), `Dei.` (convocatoria), `Hasiera`/`Amaiera` (`2026/09/01`), `Egunen kop.` (días), `Al…Ig` (días de la semana con `X`), `Hasi./Buk. ordua` ×2 (dos tramos horarios), `Txan.` (`X` = turnos rotativos: los dos tramos son turnos alternos 06–14 / 14–22, no jornada partida), `OE` (horas/día), `GO` (horas totales del periodo), `Enpresa`.
- Patrón típico: periodo de verano (jornada completa) → **sep–feb a tiempo parcial (3 h/día, alternancia con el centro)** → **feb–jun jornada completa**.

### 3.2 Consecuencias para el diseño

- **Los Excel solo contienen alumnos de DUAL Intentsiboa [Decisión].** Todo lo importado entra como Intentsiboa; `MODALIDAD` (Beca/Contrato) es solo el **tipo de vinculación**. El admin puede corregir la modalidad si hiciera falta (la decide siempre el admin).
- **Los alumnos de DUAL Orokorra no se importan [Decisión]:** solo se gestionan dándolos de alta **a mano** en la web (ver §3.4).
- ⚠️ **Ningún fichero trae tutor, instructor, emails ni teléfonos.** Por tanto:
  - El **admin asigna el tutor a mano** en la app a cada expediente, tanto importado como de alta manual **[Decisión]**, sin fichero de origen en principio.
  - Los **datos del instructor** los introducen el **tutor o el admin** **[Decisión]**, y pueden cambiar durante el curso (ver §4).
  - El **email del alumno** lo meten el tutor o el admin; el enlace de acceso lo envía el tutor con un botón (§2).
- **Unir los dos ficheros:** el listado no tiene DNI. Emparejar por *nombre normalizado ("Apellido1 Apellido2, Nombre") + empresa + ciclo*, y que la vista previa muestre los casos sin emparejar o ambiguos para resolverlos a mano. Antes, importar siempre el `.xlsm` (crea los expedientes) y después el `.xls` (añade periodos).
- **Tabla de equivalencias de ciclos**: castellano (`.xlsm`: "Mecatrónica Industrial") ↔ euskera (`.xls`: "Mekatronika Industriala") ↔ catálogo interno.
- **Empresa por CIF, no por nombre**: un mismo nombre aparece con CIF distinto (p. ej. la empresa de las prácticas previas y la de la beca).
- **Un expediente tiene N periodos** (`PlacementPeriod`) con su horario; las horas totales = suma de `GO`. Esto alimenta el calendario y las fechas de las tareas (p. ej. seguimiento al inicio de cada periodo).
- Lectura de `.xls` (BIFF antiguo) y `.xlsx/.xlsm`: `maatwebsite/excel` (PhpSpreadsheet) admite ambos.
- Columnas de estado → estado inicial del expediente (`ANULADA`/`RENUNCIA`/`BAJA` = Sí → `Baja/Rescindido`, con `F_BAJA` y `RAZON_BAJA`).

### 3.3 Flujo de importación [Idea]
1. El admin sube el `.xlsm` de expedientes; el curso académico se toma de `CURSO_ACADEMICO`.
2. **Vista previa** con validación fila a fila: errores (DNI/NIE inválido, CIF vacío o `0`, fechas incoherentes, centro distinto) y avisos (empresa nueva, ciclo sin equivalencia, alumno dado de baja). Si un alumno ya tiene expediente y el Excel trae **otra empresa**, se marca como conflicto y el admin decide (actualizar o descartar), porque un alumno solo puede estar en una empresa.
3. Confirmar → **upsert** (si el alumno/empresa ya existe, se actualiza; no se duplica). Clave natural: DNI del alumno, CIF de la empresa, DNI + curso + CIF para el expediente.
4. El admin sube el `.xls` de calendario → emparejado con los expedientes (ver §3.2) → se crean/actualizan los periodos.
5. Pantalla de **asignación de tutores** (la hace el admin a mano **[Decisión]**) para los expedientes sin tutor:
   - **[Idea]** Lista filtrable (curso, ciclo, empresa) con selección múltiple → "asignar a tutor X" de una vez, además de la asignación individual desde la ficha.
   - **[Idea]** Sugerencia: proponer el tutor que ya lleva otros alumnos del mismo ciclo o de la misma empresa (el admin confirma).
   - **[Idea]** Ver la carga de cada tutor (nº de alumnos) al asignar.
   - **[Idea]** Cambio de tutor a mitad de curso: se guarda el histórico (desde/hasta) y el nuevo tutor hereda las tareas pendientes; se avisa por email a ambos.
   - **[Idea]** Al asignar el tutor se le notifica ("tienes N alumnos nuevos").
6. Registro de importación (quién, cuándo, cuántas filas creadas/actualizadas/con error) y posibilidad de descargar las filas erróneas.
7. Con los datos importados + tutor asignado, la **ficha queda completa**: se generan las **tareas** del expediente (ver §5) y el tutor puede enviar el **enlace de acceso** cuando quiera (§2).
   - **[Idea]** Lista "Fichas incompletas" (sin tutor) en el inicio del admin; y en el del tutor, "alumnos sin acceso enviado" y "sin datos de instructor".

- La importación se puede **repetir** durante el curso (los ficheros se descargan de nuevo con altas, bajas y cambios): solo se actualizan los campos que vienen del Excel, sin pisar lo que se haya editado a mano (instructor, tutor, documentos…).
- **Mapeo por nombre de cabecera**, no por posición de columna, por si el orden cambia de un año a otro.
- Los datos importados se pueden **editar a mano** después (lo pide el documento para instructor/empresa).
- Guardar los ficheros de ejemplo anonimizados como *fixtures* para los tests del import.

---

### 3.4 Alta manual (DUAL Orokorra) [Decisión]

- Formulario del admin con los **mismos campos** que trae el Excel (alumno, ciclo, empresa, fechas, beca/contrato si aplica) + email, tutor, modalidad.
- **[Idea]** Buscador de empresa por CIF/nombre para reutilizar las ya existentes (o crear una nueva).
- **[Idea]** Periodos y horario introducidos a mano con el mismo formato que el `.xls` (inicio, fin, días de la semana, tramos horarios, horas/día) → así tareas y calendario funcionan igual en las dos modalidades.
- **[Idea]** Si un alumno dado de alta a mano aparece después en un Excel (mismo DNI), la importación lo detecta y avisa en lugar de duplicarlo.
- A partir del alta, el flujo es el mismo: datos + tutor = ficha completa → tareas → el tutor envía el enlace de acceso cuando decida.

## 4. Modelo de datos (borrador)

```
AcademicYear (ikasturtea: 2026-27)
Cycle (zikloa: código "WAG", nombre eu/es)
 └─ Module (modulua: nº, nombre; código oficial/horas/curso opcionales)
     └─ LearningOutcome (IE: nº, texto eu, activo/inactivo; castellano no por ahora)
EvaluationCompetency (las 5 competencias personales y sociales de la ficha de evaluación,
   comunes a todos los ciclos: nombre eu/es + descriptores por tramo de nota)
   (las competencias del título por ciclo —columnas B–L del Excel de IE— se ignoran por ahora)
TutorCycle  ← ciclo(s) de cada tutor (varios); origin: auto | manual (limita los IE que ve)
Company (enpresa, clave CIF; nunca se borra) ── Instructor (instruktorea)
User (admin | tutor | student)
Student (DNI, nombre, apellido_1, apellido_2, sexo)
Placement / Agreement  ← el "expediente DUAL" de un alumno en un curso
   - student, tutor, company, instructor, cycle, academic_year, level (CFGM/CFGS)
   - modality: orokorra | intentsiboa      ← la decide el admin (importado = intentsiboa)
   - contract_type: beka | kontratua       ← MODALIDAD del .xlsm
   - source: import | manual
   - invitation_sent_at, invitation_sent_by (tutor), account_activated_at
   - start_date, end_date, status (+ fecha y motivo de baja)
   - prácticas previas (empresa, fechas, horas)
 └─ PlacementPeriod  ← cada fila del .xls
     - start_date, end_date, days, weekdays, hours_per_day, total_hours
     - schedule_1 (inicio–fin), schedule_2 (inicio–fin), rotating_shifts
PlacementInstructor  ← histórico: el instructor puede cambiar
     - instructor, from_date, to_date (null = actual), changed_by
ImportRun (fichero, tipo, usuario, fecha, resultado por fila)
CycleAlias (nombre castellano / euskera → Cycle)
IndividualPlan (banakako plana) ── PlanActivity (eginkizuna × IE × meses)
FollowUp (jarraipena) ── FollowUpOutcome (IE trabajado + grado 1–5)
StudentReflection (mensual, del alumno)
Evaluation (ebaluazioa) ── EvaluationModuleGrade, EvaluationCompetencyGrade
Document (contrato/beca, compromiso, calendario, protocolo…)
Task (ataza generada: tipo, fecha límite, estado, responsable)
```

**[Idea]** Al cambiar de instructor se cierra el anterior con fecha y se abre el nuevo; los seguimientos y la evaluación guardan **qué instructor** había en ese momento (la ficha de evaluación debe salir con el instructor vigente al evaluar).

**[Idea]** Centrar todo en **Placement** (alumno + curso + empresa), no en el alumno: un mismo alumno puede tener DUAL en dos cursos distintos.

**Un alumno solo puede estar en una empresa [Decisión]:** como máximo **un expediente por alumno y curso**, con una sola empresa (restricción única en BD: alumno + curso). Las prácticas previas que trae el Excel (`*_FORMEMPRESA`) son solo historial, no otro expediente.

**Estados del expediente [Idea]** (columna "egoera" de la lista): `Pendiente de inicio` → `Plan pendiente` → `En curso` → `Evaluación pendiente` → `Evaluado/Cerrado` (+ `Baja/Rescindido`).

---

## 5. Tareas, checklist y avisos

**[Propuesta]** En el inicio del tutor, una tarjeta tipo checklist con las tareas, su fecha límite y un color según prioridad. Email al tutor **2 días antes** si la tarea sigue pendiente.

**[Idea] Cómo se generan las tareas:** a partir de fechas del expediente, con reglas configurables por modalidad:

| Tarea | Cuándo (ejemplo, a confirmar) |
|---|---|
| Asignar tutor (admin) | al importar, si no tiene |
| Enviar acceso al alumno (tutor) | al quedar la ficha completa (recordatorio, no obligatorio) |
| Completar datos del instructor | inicio + 7 días |
| Subir documentos (contrato/beca, compromiso, calendario) | inicio − 7 días |
| Banakako plana | inicio + 15 días |
| **Jarraipena 1, 2 y 3** | **3 seguimientos en todo el DUAL [Decisión]**; fechas a definir (ver abajo) |
| Revisar reflexión mensual del alumno | tras su entrega |
| Ebaluazioa final | fin − 15 días |
| Informe PDF | tras la evaluación |

**Colores [Idea]:** 🔴 vencida · 🟠 vence en ≤ 2 días · 🟡 esta semana · 🟢 con margen · ✔️ hecha (gris).

- La tarea se marca hecha **automáticamente** al completar la acción (guardar plan, cerrar seguimiento…), no a mano → la checklist siempre refleja la realidad.
- Avisos con el **Scheduler** de Laravel (comando diario) + notificaciones en cola (`Mail`).
- **[Idea]** Un **resumen semanal** por email (lunes) además del aviso de "2 días antes", para no saturar con correos sueltos.
- **[Idea]** Avisar también al **alumno** cuando le toca la reflexión mensual (y recordatorio si no la ha hecho).
- **[Idea]** Avisar al admin de expedientes con tareas vencidas hace más de X días.
- **Seguimientos [Decisión]:** son **3 en total** durante todo el DUAL. Se crean como 3 tareas fijas al quedar la ficha completa. Las fechas se concretarán más adelante.
  - **[Idea]** Repartir por defecto entre la fecha de inicio y la de fin (al inicio, a mitad y antes de la evaluación), o ligarlas a los periodos (p. ej. al empezar sep–feb, al empezar feb–jun y al final). El tutor puede mover la fecha de cada uno.

---

## 6. Pantallas

### 6.1 Inicio (según rol)
- **Tutor:** lista de sus alumnos + checklist de tareas con colores **[Propuesta]**. **[Idea]** Contadores arriba: "3 vencidas · 5 esta semana"; acceso directo a "nueva jarraipena".
- **Alumno:** sus datos, datos del instructor, email del tutor, y la reflexión/checklist mensual **[Propuesta]**. **[Idea]** Indicador "Reflexión de noviembre: pendiente" y su historial.
- **Admin:** resumen: empresas, nº alumnos en Orokorra, nº en Intentsiboa **[Propuesta]**. **[Idea]** Desglose por ciclo y curso, alumnos sin tutor asignado, tareas vencidas por tutor, empresas con más alumnos, altas por mes.

### 6.2 Mis alumnos
- **Admin:** todos los alumnos, filtros por ciclo **[Propuesta]**. **[Idea]** Filtros: curso académico, ciclo, modalidad, empresa, tutor, estado, beca/contrato; búsqueda libre; exportar a Excel.
- **Tutor:** datatable con nombre, empresa, modalidad, estado + acceso al detalle **[Propuesta]**. **[Idea]** Columna "próxima tarea" con su color.
- **Alumno:** no ve nada **[Propuesta]** (ocultar del menú).

### 6.3 Ficha del alumno (solo tutor)
- Datos del alumno e instructor/empresa, **editables** **[Propuesta]**.
- Accesos a: Banakako plana · Jarraipena · Ebaluazioa **[Propuesta]**.
- **[Idea]** Pestañas: Datos · Plan · Seguimientos · Reflexiones · Evaluación · Documentos · Historial de cambios.

### 6.4 Documentos
- Ven todos (tutor/admin/alumno): contrato/beca, compromiso del alumno, calendario, protocolo de inscripción **[Propuesta]**.
- Solo tutor/admin suben **[Propuesta]**.
- Informe PDF con datos + seguimientos + evaluación **[Propuesta]**.
- **[Idea]** Tipos de documento obligatorios con checklist ("falta el compromiso firmado"); almacenamiento **privado** (no en `public/`), descarga a través de controlador con permiso; versiones si se sube de nuevo.
- **[Idea]** Generar automáticamente el **documento de compromiso** con los datos ya cargados, para imprimir y firmar.

---

## 7. Banakako plana (plan individual) — propuesta

**Situación actual:** una tabla Excel "LH DUAL (JARDUEREN PLANGINTZA)" con filas = eginkizuna (actividad) + nº de IE, agrupadas por módulo, y columnas = meses de junio a junio (4 subcolumnas/semanas por mes), más una leyenda de **grado de cumplimiento 1–5** (1 no se cumple · 2 insuficiente · 3 suficiente · 4 muy satisfactorio · 5 sobresaliente).

**Propuesta del documento:** en cada jarraipena se pregunta al tutor qué IE/RA se han trabajado, y la tabla se va rellenando sola.

**Catálogo de IE [Decisión]:**
- Los IE de cada ciclo **se cargan automáticamente** (módulos → IE con número y texto) y **se mantienen de un curso a otro**: no hay que volver a cargarlos cada año.
- Solo cambian si lo deciden el **tutor** (en su ciclo) o el **admin** (en cualquiera).
- El **tutor solo ve los IE de su ciclo**.
- **Carga inicial: importando un Excel por ciclo [Decisión]**. Hay un fichero con el mismo formato para **cada ciclo** (ejemplo analizado abajo: `IE_Ziklo_WAG.xlsx`). El import es el mismo para todos; el ciclo se elige al subir el fichero (o se deduce del nombre `IE_Ziklo_<CÓDIGO>`).
- **Idioma [Decisión]:** los IE están **solo en euskera** por ahora. El modelo deja hueco para una traducción futura, pero no se pide.
- **En el DUAL solo entran algunos módulos y algunos IE, y los elige el tutor [Decisión].** El catálogo contiene todo el ciclo; la selección se hace en el plan individual (ver punto 2 más abajo).

**Fichero de IE analizado (`IE_Ziklo_<CICLO>.xlsx`)**
- Una hoja (`Hoja 1`), solo en **euskera**. El ciclo no viene dentro del fichero, solo en el nombre (`WAG` = Web Aplikazioen Garapena).
- Columna A = módulos e IE. Las columnas **B–L (competencias del título 1–11, con `X`) se ignoran por ahora [Decisión]**: el import solo lee la columna A.
- Estructura por bloques, uno por módulo:
  - **Fila de módulo:** `MOD 1_MARKATZEKO LENGOAIAK ETA INFORMAZIOA KUDEATZEKO SISTEMAK`.
  - **Filas de IE:** `IE1. <texto>`.
- Contenido WAG: **9 módulos, 63 IE**:

| Módulo | IE |
|---|---|
| MOD1 Markatzeko lengoaiak eta informazioa kudeatzeko sistemak | 7 |
| MOD2 Datu baseak | 7 |
| MOD3 Programazioa | 9 |
| MOD4 Garapen inguruneak | 5 |
| MOD5 Informatika sistemak | 7 |
| MOD6 Bezero-inguruneko web-garapena | 7 |
| MOD7 Zerbitzari-inguruneko web-garapena | 9 |
| MOD8 Web-aplikazioen hedapena | 6 |
| MOD9 Web interfazeen diseinua | 6 |

- **Formato poco uniforme → el import tiene que normalizar:**
  - `MOD 1_` y `MOD5_` (con y sin espacio).
  - `IE1. texto` e `IE5.XML…` (con y sin espacio tras el punto).
  - Dobles espacios dentro del texto y números como `1.0`.
  - Identificar los bloques con expresiones regulares: `^MOD\s*(\d+)_(.+)$` y `^IE\s*(\d+)\.\s*(.+)$`.
- **No trae:** el código oficial ni las horas de los módulos, el curso (1.º/2.º) de cada módulo ni la traducción al castellano (no hace falta por ahora). Tampoco qué módulos entran en el DUAL: eso lo decide el tutor.
- **Reimportar sin perder nada:** la clave de un IE es ciclo + nº de módulo + nº de IE. Si se vuelve a importar, se actualizan los textos sin romper los planes ni las evaluaciones que ya usan esos IE. Antes de aplicar, una vista previa muestra lo nuevo, lo cambiado y lo que ha desaparecido; lo que desaparece se desactiva, no se borra.

**Competencias [Decisión]:** por ahora **solo se usan las 5 competencias personales y sociales de la ficha de evaluación** (Iniciativa, Método/organización, Adaptación al cambio, Implicación y responsabilidad, Trabajo en equipo; ver §10). Las competencias del título de cada ciclo no entran en el diseño. Si más adelante se quieren, el Excel ya trae la relación IE ↔ competencia.
- **[Idea]** Cambiar un IE no debe alterar planes ni evaluaciones ya hechos: los IE usados en un plan cerrado quedan "congelados" (o, en vez de borrarlos, se desactivan para que no aparezcan en planes nuevos). Registrar quién cambió qué.
- Los ciclos de un tutor se asignan automáticamente (por sus alumnos) o a mano por el admin; puede tener varios (§2).

**[Idea] Propuesta concreta:**
1. **Catálogo** por ciclo (ver arriba), reutilizado para todos los alumnos del ciclo.
2. **Crear el plan [Decisión]** = el tutor elige **qué módulos** entran en el DUAL y, dentro de cada uno, **qué IE** se trabajarán en la empresa. Solo esos aparecen después en los seguimientos, la matriz y la evaluación. Para cada IE escribe la(s) actividad(es) (eginkizuna). Opcional: indicar los meses previstos (rango de fechas), en lugar de marcar casillas semana a semana.
   - **[Idea]** Pantalla en dos pasos: 1) casillas de módulos del ciclo → 2) se despliegan sus IE para marcar.
   - **[Idea]** Guardar la selección como **plantilla del tutor** (p. ej. "WAG – empresa de desarrollo web") y aplicarla a otros alumnos, ajustando lo que haga falta.
   - **[Idea]** La evaluación final solo pide nota para los **módulos seleccionados** en el plan (en la ficha actual: "Modulua XX" = los desarrollados en la empresa).
   - Plantillas: "copiar plan de otro alumno de la misma empresa/ciclo" para no empezar de cero.
3. **En cada jarraipena**, la app muestra los IE del plan y el tutor marca los trabajados en ese periodo + grado de cumplimiento (1–5) + comentario breve.
4. **Vista matriz automática** (la tabla actual, pero generada): filas = módulo/IE/actividad, columnas = meses del periodo real del alumno; cada celda se colorea con el grado registrado. De un vistazo se ve qué IE aún no se han trabajado.
5. **Cobertura**: % de IE del plan trabajados; aviso si se acerca el final y hay IE sin trabajar.
6. Exportar la matriz a PDF/Excel con el formato oficial si hace falta entregarlo.

- El alumno lo ve en **solo lectura** **[Propuesta]**.
- El instructor no entra en la app: si el plan necesita su conformidad, se hace en papel o PDF firmado y se sube como documento.
- **[Pregunta]** ¿El grado 1–5 es por IE o por actividad?

---

## 8. Jarraipena (seguimiento)

- Histórico de seguimientos + botón "nuevo seguimiento" **[Propuesta]**.
- **3 seguimientos en todo el DUAL [Decisión]** (Jarraipena 1/3, 2/3, 3/3); se irá definiendo en pasos posteriores qué contiene cada uno y cuándo se hace.
- **[Idea]** Campos: fecha, tipo (presencial en empresa / videollamada / teléfono / email), asistentes (alumno, instructor), IE trabajados + grado (alimenta el plan, §7), observaciones, incidencias, acuerdos/próximos pasos, próxima fecha → crea la siguiente tarea.
- **[Idea]** Mostrar al lado la última **reflexión mensual del alumno** para preparar la reunión.
- **[Idea]** Marcar "incidencia" para que el admin la vea (conflicto, baja…).
- **Fechas de los 3 seguimientos:** se concretarán más adelante.

## 9. Reflexión mensual del alumno

- Una vez al mes el alumno escribe sobre su experiencia; lo ve el tutor **[Propuesta]**.
- **[Idea]** Formulario guiado en vez de texto libre: ¿qué has hecho este mes?, ¿qué has aprendido?, dificultades, valoración 1–5 del mes, ¿necesitas hablar con tu tutor? (si marca "sí" → alerta/tarea para el tutor).
- **[Idea]** Una vez enviada no se edita (o solo hasta fin de mes); el tutor puede dejar un comentario de respuesta.

---

## 10. Ebaluazioa (evaluación final)

**Situación actual:** ficha Excel bilingüe de 3 hojas, para imprimir o rellenar:
1. Datos del alumno, empresa, instructor y tutor/centro.
2. **Evaluación de IE de los módulos** (70 %): nota 0–10 por módulo desarrollado en la empresa, con la escala orientativa 0 (nada) · 3 (apoyo continuo) · 5 (apoyo puntual) · 8 (autónomo) · 10 (capaz de formar a otros).
3. **Competencias personales y sociales** (30 %, misma nota para todos los módulos): Iniciativa · Método/organización/orden · Adaptación al cambio · Implicación y responsabilidad · Trabajo en equipo, cada una 0–10 con descriptores.
4. **Notas finales** por módulo = 70 % IE + 30 % competencias; la nota de empresa pesa un **25 %** en la nota final del módulo. Apreciación global, nombres, firmas y fecha.

**[Idea] En la app:**
- Formulario web con los datos de la hoja 1 **ya rellenados** desde el expediente.
- Módulos sacados del plan del alumno (§7). Las **5 competencias personales y sociales** son una lista fija común a todos los ciclos, con sus descriptores bilingües de la ficha, que se muestran como ayuda al elegir la nota.
- **[Idea]** La lista de las 5 competencias y sus descriptores se guarda en la base de datos (seeder), no en el código, por si cambia la plantilla.
- **Cálculo automático** de la nota final por módulo (y de la aportación del 25 %).
  - **Nota de competencias = media de las 5 competencias [Decisión].**
  - **Un decimal, sin redondear [Decisión]:** se trunca (7,86 → 7,8; 6,99 → 6,9). Aplicado a la media de competencias y a las notas calculadas.
  - **[Idea]** Calcular con decimales internamente y truncar solo al final de cada nota mostrada, para no arrastrar errores (en PHP: `floor($nota * 10) / 10`; guardar en BD como `DECIMAL(4,1)`).
  - **Pesos fijos para todos los ciclos [Decisión]:** nota de empresa por módulo = **70 %** nota de IE del módulo + **30 %** nota de competencias personales y sociales; esa nota pesa un **25 %** en la nota final del módulo.
  - **[Idea]** Guardarlos como constantes de configuración (`config/dual.php`), no repartidos por el código: un solo sitio si algún día cambia la normativa. No se editan desde la app.
  - Tests (Pest) del cálculo con casos de ejemplo.
- Mostrar como referencia los grados de cumplimiento registrados en los seguimientos.
- Estados: borrador → completada → firmada/cerrada (bloqueada para edición).
- **Exportar PDF** con el mismo formato bilingüe (euskera/castellano) y logos, para imprimir y firmar. El instructor **no** accede a la app: firma en papel y el tutor sube la ficha firmada como documento.
- **[Pregunta]** Confirmar que las competencias se evalúan una vez por alumno y se aplican a todos los módulos.
- **Detalle a corregir en la plantilla actual:** el campo "Abizenak / Apellidos" recibe el nombre completo; en la app separar nombre y apellidos.

---

## 11. Informe PDF del alumno

- Generado por tutor/admin con datos, seguimientos y evaluación **[Propuesta]**.
- **[Idea]** Contenido: portada con datos, plan individual (matriz), resumen de seguimientos, reflexiones (opcional), evaluación final. Librería: `barryvdh/laravel-dompdf` (simple) o Browsershot (más fiel al diseño).
- **[Idea]** Exportación masiva para el admin: ZIP con los informes de un ciclo/curso.

---

## 12. Transversal

- **Idiomas [Idea]:** interfaz en **euskera** (principal) y castellano; los documentos oficiales ya son bilingües.
- **Protección de datos [Idea]:** se manejan DNI, teléfonos y datos de contrato → acceso mínimo por rol, ficheros privados, registro de auditoría (quién vio/modificó qué), HTTPS, copias de seguridad. Revisar con el delegado de protección de datos del centro.
- **Conservación de datos [Decisión]:** los datos de alumnos y expedientes se conservan **2 años** (a contar desde el fin del curso académico).
  - **[Idea]** Comando programado (Scheduler) que, pasado ese plazo, borra expedientes, documentos subidos, seguimientos, reflexiones, evaluaciones y cuentas de alumno. Antes avisa al admin con la lista ("se borrarán N expedientes del curso 2026-27 el día X").
  - **Las empresas no se borran nunca [Decisión]:** se mantienen con su CIF aunque no tengan alumnos (borrado bloqueado en la app y `restrictOnDelete` en BD). **[Pregunta]** ¿Y los instructores? Son datos personales; propuesta: se borran con los expedientes a los 2 años si no están en ningún expediente vigente.
  - Las importaciones (`ImportRun`) y los ficheros Excel subidos también se borran a los 2 años.
- **Cursos académicos [Idea]:** todo filtrado por curso; "cerrar curso" archiva los expedientes y deja el histórico consultable hasta que se cumplen los 2 años.
- **Auditoría [Idea]:** historial de cambios en datos editados a mano (p. ej. `spatie/laravel-activitylog`).
- **UI [Idea]:** Blade + Livewire (o Filament para el panel admin) para tener datatables, filtros y formularios rápido; responsive para que el tutor pueda registrar un seguimiento desde el móvil en la empresa.
- **Calidad [Idea]:** tests (Pest) de permisos por rol, del import Excel y del cálculo de notas.

---

## 13. Fases propuestas

**MVP (fase 1)**
1. Auth + roles + policies.
2. Catálogo ciclos/módulos/IE: importación del Excel de IE por ciclo con vista previa; persistente entre cursos; editable por admin y por tutor en su ciclo.
3. Importación de los dos Excel (expedientes `.xlsm` + calendario `.xls`) con vista previa, emparejado y asignación de tutores.
4. Alta manual de alumnos (Orokorra), expedientes, "Mis alumnos", ficha del alumno editable, instructor editable por tutor/admin con histórico.
5. Botón del tutor "Enviar acceso al alumno" (enlace por email).
6. Documentos (subida/descarga con permisos).
7. Jarraipena (3 por DUAL) con histórico.
8. Tareas + checklist con colores + email 2 días antes.
9. Inicio por rol (incl. resumen admin).

**Fase 2**
- Banakako plana con matriz automática alimentada por los seguimientos.
- Reflexión mensual del alumno + recordatorios.
- Evaluación final con cálculo y PDF.
- Informe PDF del alumno.

**Fase 3 (ideas)**
- Firma digital, resumen semanal, exportaciones masivas, estadísticas avanzadas, SSO.

---

## 14. Fuera de alcance (por ahora)

- Acceso del instructor de empresa a la app **[Decisión]**.
- Gestión de nóminas/pagos de becas.
- Control horario diario del alumno.
- Integración automática con plataformas del Departamento de Educación.

## 15. Preguntas abiertas (resumen)

**Resueltas:**
- ~~Excel de origen y formato del calendario~~ → ficheros de ejemplo (§3.1).
- ~~Orokorra o Intentsiboa~~ → el Excel solo trae Intentsiboa; Orokorra se da de alta a mano; la modalidad la decide el admin (§3.2, §3.4).
- ~~Emails y acceso~~ → el enlace lo envía el **tutor** con un botón, cuando decida (§2).
- ~~Datos del instructor~~ → los meten tutor o admin, con histórico porque pueden cambiar (§4).
- ~~`Ordu kop.`~~ → se ignora por ahora.
- ~~Asignación de tutor~~ → la hace el admin a mano en la app, en principio sin fichero (§3.3).
- ~~Acceso del instructor~~ → no tendrá acceso a la app.
- ~~Ficha completa~~ → datos cargados automáticamente + tutor asignado (§2).
- ~~Frecuencia de seguimientos~~ → 3 en todo el DUAL; detalle a definir más adelante (§5, §8).
- ~~Catálogo de IE~~ → carga automática, se mantiene entre cursos salvo que tutor/admin lo cambien; el tutor solo ve los de su ciclo (§7).
- ~~Origen de los IE~~ → un Excel por ciclo, mismo formato para todos, con módulos e IE (§7, ejemplo WAG).
- ~~Competencias~~ → solo las 5 personales y sociales de la ficha de evaluación; las del título por ciclo se ignoran por ahora.
- ~~Pesos de la evaluación~~ → 70/30 y 25 % fijos para todos los ciclos (§10).
- ~~Idioma de los IE~~ → solo euskera por ahora.
- ~~Módulos e IE del DUAL~~ → solo entran algunos; los elige el tutor (§7).
- ~~Ciclos del tutor~~ → puede tener varios; se asocian automáticamente (por sus alumnos) o a mano por el admin (§2).
- ~~Rol de coordinador~~ → no hace falta.
- ~~Alumno en varias empresas~~ → no: un alumno, una empresa (§4).
- ~~Cálculo de la nota~~ → competencias = media de las 5; un decimal, truncado, sin redondear (§10).
- ~~Excel para Orokorra~~ → no: los alumnos de Orokorra solo se gestionan dándolos de alta a mano (§3.4).
- ~~Conservación~~ → 2 años; las empresas no se borran nunca (§12).

**Pendientes:**
1. Fechas y contenido de cada uno de los 3 seguimientos → **se concretarán posteriormente**.
2. ¿Qué significan los códigos de **`LANEKI_BAINO_LEHEN` / `LANEKI_ONDOREN`** (1, 2, 4)? ¿Nos interesa la inserción laboral?
3. ¿Con qué frecuencia se descargan los ficheros y se reimportan (una vez al inicio o varias veces al año)?
4. Grado 1–5: ¿por IE o por actividad?
5. ¿Los 2 años cuentan desde el fin del curso o desde el fin del DUAL del alumno? ¿Los instructores se borran con los expedientes?
