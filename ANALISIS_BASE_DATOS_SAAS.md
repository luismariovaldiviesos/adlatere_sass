# Análisis de la base de datos — Adlatere SaaS

**Fecha de actualización:** 15 de diciembre de 2026  
**Proyecto analizado:** `C:\laragon\www\adlatere_saas`  
**Cambios replicados también en:** `C:\laragon\www\adlatere`  
**Fuentes:** migraciones de `database/migrations` y `database/tenant`, modelos Eloquent, seeders, servicios y componentes Livewire.  
**Alcance:** análisis del esquema local/tenant implementado. No reemplaza la ejecución de migraciones ni una auditoría de datos reales de producción.

---

## 1. Resumen ejecutivo

Adlatere mantiene una arquitectura **multi-tenant con base central y una base independiente por tenant**.

En esta actualización se implementó el modelo de **causa matriz + instancias**, junto con el flujo penal de **Fiscalía → sede judicial**:

- `juicios` sigue siendo la **causa matriz**: conserva asunto, clientes, abogados, finanzas, facturación y documentos generales.
- `juicio_instancias` conserva el historial de grados y recursos: Fiscalía, primera instancia, apelación, casación, revisión, ejecución y acción extraordinaria.
- `juicios` conserva `cod_satje` (número de proceso judicial/SATJE) y agrega `numero_expediente_fiscal` (NDD/expediente fiscal). `cod_satje` ahora es nullable porque en acción penal pública la causa nace en Fiscalía sin número SATJE.
- `unidads` se transformó en `dependencias`, con tipos: `FISCALIA`, `UNIDAD_JUDICIAL`, `TRIBUNAL_DISTRITAL`, `SALA_PROVINCIAL`, `SALA_NACIONAL`, `CORTE_CONSTITUCIONAL`.
- Se agregaron los catálogos `tipos_accion`, `tipos_instancia` y `tipos_recurso`.
- `procedimientos` incorpora `tipo_accion_id` y `fase` incorpora `tipo_accion_id`, `tipo_instancia_id`, `orden` e `institucion_activa`.
- Actividades, audiencias, documentos, tareas, historial, abogados del juicio y pagos pueden referenciar su `juicio_instancia_id`.
- La jerarquía penal queda:

```
Materia Penal → Tipo de Acción → Procedimiento → Asunto → Juicio (Causa matriz)
Fiscalía / Juzgado / Sala → Instancia → Estado procesal
```

La jerarquía no penal conserva la navegación existente:

```
Materia → Procedimiento → Asunto → Juicio
```

---

## 2. Cambios implementados en esta versión

| Ámbito | Cambio |
|---|---|
| Dependencias | `unidads` renombrada a `dependencias`; nuevas columnas `tipo`, `nivel`, `activo` |
| Tipos de acción | Nueva tabla `tipos_accion` con `materia_id`, `codigo`, `nombre`, `requiere_fiscalia`, `orden`, `activo` |
| Instancias | Nuevas tablas `tipos_instancia`, `tipos_recurso`, `juicio_instancias` y `juicio_instancia_funcionario` |
| Procedimientos | Nueva FK nullable `procedimientos.tipo_accion_id` |
| Fases | `tipo_accion_id`, `tipo_instancia_id`, `orden`, `institucion_activa`; unicidad por materia/nombre |
| Juicios | `numero_expediente_fiscal` nullable/unique; `cod_satje` nullable; `unidad_id` y `estado_procesal_id` se mantienen como caché de la instancia activa |
| Operación | `juicio_instancia_id` nullable en `actividades`, `audiencias`, `documentos`, `tareas`, `juicio_historial_estados`, `juicio_user` y `pagos_juicios` |
| Backend | Nuevos servicios `CatalogoPenalService` y `JuicioInstanciaService` |
| Automatización | Los modelos de actuaciones asignan automáticamente la instancia activa si no se indica una; los históricos también |
| Catálogos UI | Pantalla `Tipos de Acción`; pantalla `Dependencias` (antes Unidades); formularios de Procedimientos y Fases ampliados |
| Causa UI | Formulario de carátula con tipo de acción, NDD, Fiscalía/Unidad según acción; pestaña **Instancias** para abrir recursos y conservar historial |
| Funcionarios | Asignación a la instancia actual (`juicio_instancia_funcionario`), con rol y marca de ponente |
| Migración | Archivo `database/tenant/2026_12_15_000000_create_dependencias_and_juicio_instancias.php`; en local también en `database/migrations` |

### 2.1 Flujo penal público

1. Se crea la causa matriz (`juicios`):
   - `tipo_accion` = `PUBLICA`.
   - `fiscalia` seleccionada en `dependencias` con `tipo = FISCALIA`.
   - `numero_expediente_fiscal` obligatorio.
   - `cod_satje` nullable.
   - `estado_procesal` en fase de `Investigación Previa`.
   - Se crea automáticamente la instancia `PREPROCESAL_FISCAL`.
2. Al formularse cargos:
   - La instancia de Fiscalía pasa a `es_actual = false` y conserva su fecha de resolución.
   - Se crea una nueva instancia `PRIMERA_INSTANCIA` en una `UNIDAD_JUDICIAL`.
   - Se registra el número SATJE si aún no existía.
   - Se actualiza la caché de la causa (`juicios.unidad_id`, `juicios.estado_procesal_id`).
3. En apelación, casación o revisión se repite el mismo patrón, creando una instancia nueva y conservando las anteriores.

### 2.2 Flujo penal privado y contravenciones

- El `tipo_accion` correspondiente tiene `requiere_fiscalia = false`.
- La causa nace directamente en sede judicial con `UNIDAD_JUDICIAL`.
- No se exige número de expediente fiscal.
- El estado inicial debe pertenecer a la fase judicial correspondiente; la acción privada no pasa por `Investigación Previa` ni por `Instrucción Fiscal` como fases obligatorias.

### 2.3 Materias no penales

- No requieren `tipo_accion_id`; los procedimientos existentes siguen funcionando aunque `tipo_accion_id` sea `null`.
- La instancia inicial es `PRIMERA_INSTANCIA`.
- Apelación/casación/revisión/ejecución usan el mismo historial de `juicio_instancias` mediante los catálogos de instancia.

---

## 3. Arquitectura multi-tenant

### 3.1 Base central

Se mantiene sin cambios estructurales:

| Tabla | Propósito |
|---|---|
| `tenants` | Registro del tenant; `id` UUID, `name`, `suscription_type`, `amount`, `status`, etc. |
| `domains` | Dominios asociados al tenant |
| `plans` | Planes; se sigue resolviendo por nombre contra `tenants.suscription_type` |
| `payment_histories` | Historial de pagos de suscripción; `payment_data` JSON |
| `users` | Superadministrador central |
| `jobs`, `failed_jobs` | Colas centrales |

### 3.2 Base del tenant

Los datos operativos siguen en `tenant{id}`. El esquema nuevo se explica en las secciones siguientes. La provisión y baja continúan usando `TenantProvisioner` y `TenantOffboardingService`.

### 3.3 Archivos

- En SaaS: storage por tenant y por juicio (`storage/tenant{id}/app/public/juicios/{juicio_id}/...`).
- En local (`adlatere`): se conservó su almacenamiento específico (`actividades_juicios`, `documentos_juicios`, disco `actividades/firmados`), sin aplicar el storage por juicio del SaaS.
- `juicio_instancia_id` es solo metadato relacional; no mueve ni duplica archivos.

---

## 4. Dependencias y catálogos procesales

### 4.1 `dependencias` (antes `unidads`)

La tabla física `dependencias` conserva los IDs existentes de las antiguas unidades judiciales.

| Campo | Tipo/uso |
|---|---|
| `id` | PK |
| `nombre` | Nombre de la Fiscalía, Unidad Judicial, Sala o Tribunal |
| `tipo` | `FISCALIA`, `UNIDAD_JUDICIAL`, `TRIBUNAL_DISTRITAL`, `SALA_PROVINCIAL`, `SALA_NACIONAL`, `CORTE_CONSTITUCIONAL` |
| `nivel` | `FISCALIA`, `PRIMERA`, `SEGUNDA`, `CASACION`, `EXTRAORDINARIA` según tipo |
| `canton_id` | Cantón de la sede física |
| `activo` | Booleano |

`materia_unidad` y `funcionario_unidad` conservan sus nombres de tabla y su columna `unidad_id`, pero apuntan a `dependencias.id`.

### 4.2 `tipos_accion`

| Campo | Uso |
|---|---|
| `id` | PK |
| `materia_id` | Materia a la que pertenece (normalmente Penal) |
| `codigo` | `PUBLICA`, `PRIVADA`, `CONTRAVENCION` |
| `nombre` | Nombre visible |
| `requiere_fiscalia` | `true` para acción penal pública; `false` para privada/contravenciones |
| `orden`, `activo` | Presentación y vigencia |

`CatalogoPenalService::asegurarParaMateria()` crea estos valores junto con las fases/estados base cuando se registra o actualiza una materia cuya denominación contiene “penal”. La migración también intenta crearlos si ya existe una materia Penal.

### 4.3 `tipos_instancia` y `tipos_recurso`

Valores base de `tipos_instancia`:

- `PREPROCESAL_FISCAL`
- `PRIMERA_INSTANCIA`
- `SEGUNDA_INSTANCIA`
- `CASACION`
- `REVISION`
- `EJECUCION`
- `ACCION_EXTRAORDINARIA_CC`

Valores base de `tipos_recurso`:

- `APELACION`
- `CASACION`
- `HECHO`
- `REVISION`
- `CONSULTA`

Cada `TipoInstancia` define, mediante `tiposDependenciaPermitidos()`, qué tipo de dependencia corresponde a cada grado:

| Tipo de instancia | Dependencias permitidas |
|---|---|
| `PREPROCESAL_FISCAL` | `FISCALIA` |
| `PRIMERA_INSTANCIA`, `EJECUCION` | `UNIDAD_JUDICIAL`, `TRIBUNAL_DISTRITAL` |
| `SEGUNDA_INSTANCIA` | `SALA_PROVINCIAL` |
| `CASACION`, `REVISION` | `SALA_NACIONAL` |
| `ACCION_EXTRAORDINARIA_CC` | `CORTE_CONSTITUCIONAL` |

---

## 5. Jerarquía procesal

### 5.1 Diagrama

```mermaid
erDiagram
    PROVINCIA ||--o{ CANTON : contiene
    CANTON ||--o{ DEPENDENCIA : sede

    MATERIA ||--o{ TIPO_ACCION : clasifica
    MATERIA ||--o{ PROCEDIMIENTO : contiene
    TIPO_ACCION ||--o{ PROCEDIMIENTO : agrupa
    PROCEDIMIENTO ||--o{ ASUNTO : clasifica
    ASUNTO ||--o{ JUICIO : origina

    MATERIA ||--o{ FASE : agrupa
    TIPO_ACCION ||--o{ FASE : acota
    TIPO_INSTANCIA ||--o{ FASE : acota
    FASE ||--o{ ESTADO_PROCESAL : contiene
    ESTADO_PROCESAL ||--o{ JUICIO : estado_actual_cache

    MATERIA }o--o{ DEPENDENCIA : materia_unidad

    JUICIO ||--o{ JUICIO_INSTANCIA : historial
    JUICIO_INSTANCIA ||--o{ JUICIO_INSTANCIA_FUNCIONARIO : funcionarios

    DEPENDENCIA ||--o{ JUICIO_INSTANCIA : sede
    TIPO_INSTANCIA ||--o{ JUICIO_INSTANCIA : nivel
    TIPO_RECURSO ||--o{ JUICIO_INSTANCIA : recurso
    ESTADO_PROCESAL ||--o{ JUICIO_INSTANCIA : estado

    DEPENDENCIA {
        bigint id PK
        string nombre
        string tipo
        string nivel
        bigint canton_id FK
    }
    JUICIO {
        bigint id PK
        string cod_satje
        string numero_expediente_fiscal
        bigint asunto_id FK
        bigint unidad_id FK
        bigint estado_procesal_id FK
        string prioridad
        date fecha_inicio
    }
    JUICIO_INSTANCIA {
        bigint id PK
        bigint juicio_id FK
        smallint secuencia
        bigint tipo_instancia_id FK
        bigint tipo_recurso_id FK
        string recurrente
        bigint dependencia_id FK
        bigint estado_procesal_id FK
        date fecha_ingreso
        date fecha_resolucion
        boolean es_actual
    }
```

### 5.2 `procedimientos.tipo_accion_id`

- Es nullable para conservar procedimientos no penales y datos históricos.
- En Penal, el formulario de Juicios exige un tipo de acción cuando la materia tiene tipos activos y filtra los procedimientos por ese tipo.
- `Procedimiento::rules($id, $materia_id, $tipoAccionId)` valida que el tipo de acción pertenezca a la materia y controla la unicidad por materia/acción.

### 5.3 `fase`

Campos nuevos:

- `tipo_accion_id` nullable.
- `tipo_instancia_id` nullable.
- `orden`.
- `institucion_activa` (por ejemplo: Fiscalía, Fiscalía + Juez de Garantías Penales, Unidad Judicial Penal, Sala Provincial).

La unicidad de `fase.nombre` dejó de ser global y se reemplazó por una restricción por `materia_id + nombre`.

Fases y estados base para Penal creados por `CatalogoPenalService`:

| Fase | Tipo de acción | Tipo de instancia | Institución activa | Estados base |
|---|---|---|---|---|
| Investigación Previa | Pública | `PREPROCESAL_FISCAL` | Fiscalía | Denuncia / Parte policial; Diligencias investigativas; Archivo fiscal; Solicitud de formulación de cargos |
| Instrucción Fiscal | Pública | `PRIMERA_INSTANCIA` | Fiscalía + Juez de Garantías Penales | Audiencia de formulación de cargos; Instrucción en curso; Dictamen abstentivo; Dictamen acusatorio |
| Evaluación y Preparatoria de Juicio | Todas | `PRIMERA_INSTANCIA` | Unidad Judicial Penal | Presentación de querella; Audiencia preparatoria; Auto de sobreseimiento; Auto de llamamiento a juicio |
| Juicio | Todas | `PRIMERA_INSTANCIA` | Tribunal de Garantías Penales | Audiencia de juzgamiento; Sentencia escrita |
| Apelación | Todas | `SEGUNDA_INSTANCIA` | Sala Especializada de la Corte Provincial | Apelación en trámite; Audiencia de apelación; Resolución de apelación |
| Casación | Todas | `CASACION` | Sala Especializada de la Corte Nacional | Casación en trámite; Audiencia de casación; Resolución de casación |
| Revisión | Todas | `REVISION` | Sala Especializada de la Corte Nacional | Revisión en trámite; Resolución de revisión |
| Ejecución | Todas | `EJECUCION` | Unidad Judicial de origen | Ejecución de sentencia; Liquidación; Cumplimiento de pena |

Los estados se validan contra la materia, el tipo de acción (si existe) y la instancia desde la que se registran.

---

## 6. Causa matriz e instancias

### 6.1 `juicios`

Campos nuevos o modificados:

| Campo | Cambio |
|---|---|
| `cod_satje` | Ahora nullable; sigue siendo el número de proceso judicial/SATJE |
| `numero_expediente_fiscal` | Nuevo, nullable, único; NDD/expediente fiscal |
| `unidad_id` | Se conserva como caché de la dependencia de la instancia activa (o de la última conocida) |
| `estado_procesal_id` | Se conserva como caché del estado de la instancia activa; la fuente histórica es `juicio_instancias` |
| `abogado_representante_id` | Se mantiene como representante actual/de la causa |

La causa sigue relacionada con:

- `asunto_id` → `asuntos` → `procedimientos` → `tipo_accion` / `materias`.
- `participantes` (M:N con `customers` mediante `juicio_participante`).
- `abogados` (M:N con `users` mediante `juicio_user`; ahora el pivote también guarda `juicio_instancia_id`).
- `finanzas_juicios`, `pagos_juicios`, `facturas` y consultas asociadas.

### 6.2 `juicio_instancias`

| Campo | Uso |
|---|---|
| `juicio_id` | FK a la causa matriz |
| `secuencia` | Orden cronológico; único por `juicio_id` |
| `tipo_instancia_id` | Fiscalía, primera instancia, apelación, casación, etc. |
| `tipo_recurso_id` | Nullable; Apelación, Casación, Hecho, Revisión, Consulta |
| `recurrente` | Nullable; `ACTOR_VICTIMA`, `DEMANDADO_PROCESADO`, `FISCALIA`, `AMBOS` |
| `dependencia_id` | Fiscalía, Unidad Judicial, Sala o Corte donde se tramita |
| `estado_procesal_id` | Estado inicial/actual de esa instancia |
| `fecha_ingreso` | Fecha de ingreso/sorteo a la instancia |
| `fecha_resolucion` | Fecha de resolución o salida; se completa al abrir una instancia posterior |
| `es_actual` | Marca la instancia vigente |
| `observaciones` | Notas del cambio o recurso |

Reglas de operación:

- Al crear una instancia nueva, la anterior se marca `es_actual = false` y conserva sus datos.
- La nueva instancia se crea con `secuencia = max(secuencia) + 1`.
- La causa no se duplica; el cliente, los documentos generales y la facturación no se duplican.
- `JuicioInstanciaService` valida que la dependencia pertenezca al tipo de instancia.
- La aplicación debe garantizar que exista una sola instancia activa por causa; la base no impone un índice único parcial sobre `es_actual`.

### 6.3 Funcionarios por instancia

`juicio_instancia_funcionario`:

| Campo | Uso |
|---|---|
| `juicio_instancia_id` | Instancia donde actúa |
| `funcionario_id` | Funcionario del catálogo |
| `rol` | Juez, Juez Ponente, Fiscal, Secretario, Ayudante, Citador, etc. |
| `es_ponente` | Marca al juez ponente |
| `fecha_desde`, `fecha_hasta` | Vigencia opcional del cargo en la instancia |

Se migraron los registros de `juicio_funcionario` existentes a la instancia inicial de cada causa. La tabla antigua se conserva como legado.

### 6.4 Actuaciones y documentos por instancia

Tienen `juicio_instancia_id` nullable:

- `actividades`
- `audiencias`
- `documentos`
- `tareas`
- `juicio_historial_estados`
- `juicio_user`
- `pagos_juicios`

Los modelos asignan automáticamente la instancia activa al crear un registro si no se envía `juicio_instancia_id`. Los documentos continúan vinculados a `juicio_id` y a `documento_vinculos`; la instancia no duplica archivos.

### 6.5 Facturación

- `facturas` sigue siendo del cliente/causa y no se crea una factura por instancia.
- `pagos_juicios` puede guardar `juicio_instancia_id` para imputar el pago a una instancia, pero la factura y el cliente permanecen en la causa.
- `consultas` no se duplican; al convertirse en causa crean la causa matriz y su instancia inicial.

---

## 7. Servicios nuevos

### `CatalogoPenalService`

`asegurarParaMateria(Materia $materia)`:

- Crea `PUBLICA`, `PRIVADA` y `CONTRAVENCION` en `tipos_accion` si faltan.
- Crea las fases y estados penales base si faltan.
- Se invoca desde la migración cuando ya existe una materia Penal y desde el componente de Materias cuando se guarda una materia cuyo nombre contiene “penal”.

### `JuicioInstanciaService`

- `crearInicial(Juicio $juicio, array $datos)`.
- `actualizarInstanciaActual(Juicio $juicio, array $datos)`.
- `abrirNueva(Juicio $juicio, array $datos, ?int $userId)`.
  - Cierra la instancia activa.
  - Crea la siguiente.
  - Actualiza la caché `unidad_id`/`estado_procesal_id` de `juicios`.
  - Registra el evento en `juicio_historial_estados`.
- `cambiarEstadoActual(Juicio $juicio, $estadoId)`.

---

## 8. Migración y datos existentes

Archivo:

- SaaS tenant: `database/tenant/2026_12_15_000000_create_dependencias_and_juicio_instancias.php`
- Local: `database/migrations/2026_12_15_000000_create_dependencias_and_juicio_instancias.php` y copia en `database/tenant/`.

La migración:

1. Renombra `unidads` a `dependencias` conservando IDs.
2. Agrega `tipo`, `nivel`, `activo` a las dependencias existentes; las existentes quedan como `UNIDAD_JUDICIAL` / `PRIMERA`.
3. Crea `tipos_accion`, `tipos_instancia`, `tipos_recurso`.
4. Agrega `procedimientos.tipo_accion_id`.
5. Agrega campos nuevos a `fase` y cambia su unicidad a materia/nombre.
6. Crea `juicio_instancias` y `juicio_instancia_funcionario`.
7. Agrega `juicio_instancia_id` a actuaciones, documentos, tareas, historial, abogados del juicio y pagos.
8. Agrega `numero_expediente_fiscal` a `juicios` y hace nullable `cod_satje`.
9. Crea una instancia `PRIMERA_INSTANCIA` para cada juicio existente, con `dependencia_id = juicios.unidad_id` y `estado_procesal_id = juicios.estado_procesal_id`.
10. Asigna esa instancia a los registros históricos de actividades, audiencias, documentos, tareas, historial, abogados y pagos.
11. Copia `juicio_funcionario` a `juicio_instancia_funcionario`.
12. Si existe una materia Penal, ejecuta `CatalogoPenalService` para crear acciones, fases y estados base.

### Comandos pendientes de ejecutar

- SaaS: `php artisan tenants:migrate` (y `php artisan migrate` para la base central si corresponde).
- Local: `php artisan migrate`; si el entorno local venía usando la carpeta tenant, `php artisan migrate --path=database/tenant`.

> En este entorno de desarrollo no había conexión MySQL activa (`127.0.0.1:3306` rechazó la conexión), por lo que las migraciones no pudieron ejecutarse aquí. La validación realizada fue de sintaxis PHP y compilación de vistas Blade.

---

## 9. Inventario de tablas actualizado

### Central

`tenants`, `domains`, `plans`, `payment_histories`, `users` (central), `jobs`, `failed_jobs`, `notifications`, `migrations`.

### Tenant — identidad, configuración y catálogos

`users`, `password_resets`, `personal_access_tokens`, `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions`, `settings`, `mail_configurations`, `images`, `notifications`, `jobs`, `failed_jobs`, `provincias`, `cantones`, `dependencias`, `materias`, `materia_unidad`, `tipos_accion`, `procedimientos`, `asuntos`, `fase`, `estados_procesales`, `tipos_instancia`, `tipos_recurso`, `especialidades`, `especialidad_usuario`, `funcionarios`, `funcionario_unidad`, `tipos_actividades`, `plantillas_tipos_actividad`, `tipos_documentos`, `prioridad_alertas`.

### Tenant — causa y expediente

`juicios`, `juicio_instancias`, `juicio_instancia_funcionario`, `juicio_participante`, `juicio_user`, `juicio_funcionario` (legado), `juicio_historial_estados`, `actividades`, `audiencias`, `documentos`, `documento_vinculos`, `finanzas_juicios`, `pagos_juicios`, `tareas`, `tarea_adjuntos`, `tarea_historiales`, `consultas`.

### Tenant — clientes y facturación

`customers`, `facturas`, `detalle_facturas`, `factura_impuestos`, `xml_files`, `xml_facturas`, `deleted_facturas`, `categories`, `products`, `impuestos`, `impuesto_producto`, `payment_methods`, `cajas`, `arqueos`, `settings`, `mail_configurations`.

---

## 10. Riesgos y observaciones actualizadas

| # | Observación | Impacto | Recomendación |
|---|---|---|---|
| 1 | `es_actual` en `juicio_instancias` no tiene restricción única parcial | Podrían quedar dos instancias activas si se salta el servicio | Gestionar siempre desde `JuicioInstanciaService` en transacción; validar en pruebas |
| 2 | Las fases legadas pueden tener `tipo_accion_id`/`tipo_instancia_id` null | Se aceptan como comodín para compatibilidad | Completar catálogo desde Fases; las nuevas fases penales ya se crean con tipo |
| 3 | Procedimientos penales históricos pueden tener `tipo_accion_id` null | No aparecerán al seleccionar una acción penal hasta ser clasificados | Asignar tipo de acción en Gestión procesal > Procedimientos |
| 4 | `dependencia_id` de instancias creadas desde consultas puede quedar null | La causa convertida requiere completar la dependencia en carátula | Completar la instancia al editar la causa |
| 5 | `juicios.unidad_id` y `estado_procesal_id` son caché de la instancia activa | Si se actualizan fuera del servicio pueden desincronizarse | Usar `JuicioInstanciaService` o sincronizar al guardar carátula |
| 6 | `juicios.cod_satje` no tiene índice único físico | Pueden existir duplicados si se salta la validación de modelo | Evaluar índice único cuando los datos estén depurados |
| 7 | `finanzas_juicios.juicio_id` no tiene índice único | El modelo asume 1:1 pero la base permite varias filas | Mantener validación aplicativa o agregar índice único |
| 8 | `documento_vinculos` no valida que el registro vinculado sea del mismo juicio | Un documento podría vincularse a una actuación de otra causa | Validar en aplicación y auditar con consulta |
| 9 | La tabla legada `juicio_funcionario` se conserva | Puede haber dos fuentes si se sigue escribiendo en ella | La aplicación ya escribe en `juicio_instancia_funcionario`; migrar y retirar la legada cuando se valide |
| 10 | `tenants.suscription_type` sigue dependiendo de `plans.name` | Renombrar un plan rompe el límite de facturas | Evaluar `plan_id` o usar una clave estable |
| 11 | SoftDelete en juicios no elimina hijos | Datos huérfanos visibles si se consulta sin filtro | Filtrar `deleted_at` y definir política de retención |
| 12 | Estados de apelación/casación dependen de que existan fases por materia | Si no se crean, la instancia puede quedar sin estado válido | Crear fases de recursos/ejecución en catálogos por materia; Penal ya las tiene por defecto |

---

## 11. Consultas de verificación útiles

### 11.1 Causas con instancia activa y dependencia actual

```sql
SELECT
    j.id,
    j.cod_satje,
    j.numero_expediente_fiscal,
    ti.nombre AS instancia_actual,
    d.nombre AS dependencia_actual,
    d.tipo AS tipo_dependencia,
    ep.nombre AS estado_actual
FROM juicios j
LEFT JOIN juicio_instancias ji ON ji.juicio_id = j.id AND ji.es_actual = 1
LEFT JOIN tipos_instancia ti ON ti.id = ji.tipo_instancia_id
LEFT JOIN dependencias d ON d.id = ji.dependencia_id
LEFT JOIN estados_procesales ep ON ep.id = ji.estado_procesal_id
WHERE j.deleted_at IS NULL
ORDER BY j.id DESC;
```

### 11.2 Causas con más de una instancia activa

```sql
SELECT juicio_id, COUNT(*) AS activas
FROM juicio_instancias
WHERE es_actual = 1
GROUP BY juicio_id
HAVING COUNT(*) > 1;
```

### 11.3 Instancias con estado de otra materia o tipo de instancia

```sql
SELECT
    ji.id,
    ji.juicio_id,
    ep.nombre AS estado,
    f.materia_id AS materia_fase,
    p.materia_id AS materia_procedimiento,
    ti.codigo AS tipo_instancia,
    f.tipo_instancia_id AS tipo_fase
FROM juicio_instancias ji
JOIN juicios j ON j.id = ji.juicio_id
JOIN asuntos a ON a.id = j.asunto_id
JOIN procedimientos p ON p.id = a.procedimiento_id
JOIN estados_procesales ep ON ep.id = ji.estado_procesal_id
JOIN fase f ON f.id = ep.fase_id
JOIN tipos_instancia ti ON ti.id = ji.tipo_instancia_id
WHERE f.materia_id <> p.materia_id
   OR (f.tipo_instancia_id IS NOT NULL AND f.tipo_instancia_id <> ji.tipo_instancia_id);
```

### 11.4 Jerarquía penal: materia → tipo de acción → procedimiento → asunto

```sql
SELECT
    m.nombre AS materia,
    ta.nombre AS tipo_accion,
    p.nombre AS procedimiento,
    a.nombre AS asunto,
    COUNT(j.id) AS juicios
FROM materias m
JOIN tipos_accion ta ON ta.materia_id = m.id
LEFT JOIN procedimientos p ON p.tipo_accion_id = ta.id
LEFT JOIN asuntos a ON a.procedimiento_id = p.id
LEFT JOIN juicios j ON j.asunto_id = a.id AND j.deleted_at IS NULL
GROUP BY m.id, m.nombre, ta.id, ta.nombre, p.id, p.nombre, a.id, a.nombre
ORDER BY m.nombre, ta.nombre, p.nombre, a.nombre;
```

### 11.5 Registros operativos sin instancia

```sql
SELECT 'actividades' AS tabla, COUNT(*) AS sin_instancia FROM actividades WHERE juicio_instancia_id IS NULL
UNION ALL
SELECT 'audiencias', COUNT(*) FROM audiencias WHERE juicio_instancia_id IS NULL
UNION ALL
SELECT 'documentos', COUNT(*) FROM documentos WHERE juicio_instancia_id IS NULL
UNION ALL
SELECT 'tareas', COUNT(*) FROM tareas WHERE juicio_instancia_id IS NULL
UNION ALL
SELECT 'historial', COUNT(*) FROM juicio_historial_estados WHERE juicio_instancia_id IS NULL;
```

---

## 12. Conclusión

La base ahora soporta dos necesidades que antes no estaban cubiertas:

1. **Causas penales que nacen en Fiscalía** con expediente fiscal, sin exigir número SATJE hasta la sede judicial.
2. **Historial completo de grados y recursos** sin duplicar la causa matriz ni perder clientes, documentos o facturación.

La pieza central es `juicio_instancias`: la causa matriz conserva la relación comercial y documental, mientras cada instancia conserva su dependencia, estado, fechas, funcionarios y actuaciones asociadas.

Para cerrar el despliegue queda ejecutar las migraciones en SaaS y local y verificar las consultas de integridad de la sección 11, especialmente las instancias activas duplicadas y los procedimientos penales con `tipo_accion_id` pendiente.
