# Análisis de almacenamiento y crecimiento por tenants

**Proyecto:** Adlatere SaaS  
**Fecha:** 2026-12-15  
**Alcance:** Infraestructura, planes por almacenamiento, cuotas por tenant, respaldos y crecimiento progresivo según ventas.  
**Estado:** Documento de análisis. No implica cambios implementados.

---

## 1. Resumen ejecutivo

El servidor actual es un solo droplet con un disco de 24 GB. El uso real de archivos de los tenants es muy bajo (84 MB en total), pero el sistema ya consume 14 GB del disco, dejando solo 11 GB libres.

Con el disco actual no se pueden vender de forma segura los planes de almacenamiento propuestos. Antes de comercializar hay que:

1. Ampliar el disco del droplet o adjuntar un volumen.
2. Implementar cuotas lógicas por tenant.
3. Sacar los respaldos ZIP del disco principal.
4. Definir umbrales de crecimiento y alertas.
5. Migrar a DigitalOcean Spaces cuando se empiece a vender el plan de 250 GB.

El almacenamiento no es el costo principal del negocio; el costo principal es el servidor, soporte y operación. Pero el disco actual sí es una limitación real para vender los planes.

---

## 2. Estado actual del servidor

### 2.1 Disco

```text
Disco raíz:        24 GB
Usado:             14 GB
Libre:             11 GB
Uso:               57%
```

### 2.2 Almacenamiento de Laravel

```text
storage total:     84 MB
```

### 2.3 Uso por tenant

```text
tenantdespachouno     1.4 MB
tenantempresauno      328 KB
tenantcalex            88 KB
tenantperez            16 KB
tenantcrespoasociados  16 KB
```

### 2.4 Bases de datos

```text
tenantcalex         2.39 MB
tenantdespachouno   2.39 MB
adlatere            0.28 MB
```

### 2.5 Interpretación

- Los documentos de los tenants no son el problema actual.
- El disco está ocupado principalmente por sistema operativo, aplicación, servicios y otros datos del servidor.
- Existen aproximadamente 11 GB libres, pero no son 11 GB vendibles: hay que reservar margen operativo.

---

## 3. Planes propuestos

| Plan | Precio mensual | Precio anual | Almacenamiento | Público |
|---|---:|---:|---:|---|
| Prueba / Inicio | $10 pago único | No aplica | 5 GB | 2 meses |
| Independiente | $19.99 | $199 | 10 GB | Sí |
| Estudio | $49 | $490 | 50 GB | Sí |
| Firma | $95 | $950 | 250 GB | Sí |
| Instalación Local | $300 pago único | No aplica | Servidor del cliente | Producto separado |

Todos los planes SaaS incluyen:

```text
Usuarios ilimitados
Juicios ilimitados
Todas las funciones
Notificaciones internas
```

La diferencia entre planes es:

```text
Almacenamiento
Duración del plan de prueba
Nivel de soporte
Respaldos dedicados
```

---

## 4. Capacidad real del disco

### 4.1 Fórmula

```text
Capacidad vendible =
Disco total
- uso del sistema y aplicación
- 25% de margen de seguridad
- respaldos temporales
```

### 4.2 Con el disco actual de 24 GB

```text
24 GB
- 14 GB usados
- 6 GB de margen (25%)
≈ 4 GB disponibles para cuotas de clientes
```

Conclusión: en el disco actual solo se podrían vender aproximadamente 4 GB de cuota segura. No alcanza para un plan de 10 GB.

### 4.3 Proyección según disco

| Disco | Uso base | Reserva 25% | Capacidad vendible aproximada |
|---:|---:|---:|---:|
| 24 GB | 14 GB | 6 GB | 4 GB |
| 50 GB | 14 GB | 12.5 GB | 23.5 GB |
| 80 GB | 14 GB | 20 GB | 46 GB |
| 100 GB | 14 GB | 25 GB | 61 GB |
| 400 GB | 14 GB | 100 GB | 286 GB |

Estos valores son aproximados. Hay que dejar espacio para MySQL, logs, caché, archivos temporales y crecimiento de la aplicación.

---

## 5. Estrategia de crecimiento según ventas

No conviene comprar toda la infraestructura para 250 GB antes de venderla. La estrategia debe ser escalonada.

### Fase 0: antes de vender

Estado actual:

```text
Disco: 24 GB
Capacidad vendible: ~4 GB
```

Acciones:

- No vender planes de 10, 50 o 250 GB.
- Implementar cuota lógica por tenant.
- Mover respaldos ZIP fuera del disco principal.
- Definir planes y límites en base de datos.
- Implementar avisos de uso.

### Fase 1: primeros clientes pequeños

Objetivo:

```text
Plan Prueba 5 GB
Plan Independiente 10 GB
```

Acción:

- Ampliar droplet a 50–80 GB, o
- Adjuntar un volumen de 100 GB.

Con 80 GB de disco hay aproximadamente 46 GB vendibles. Eso permite vender:

```text
4 planes de 10 GB
o
9 planes de prueba de 5 GB
```

No conviene vender más cuota que la capacidad disponible, aunque los clientes usen menos.

### Fase 2: clientes medianos

Objetivo:

```text
Plan Estudio 50 GB
```

Acción:

- Subir a 100 GB o más.
- Evaluar mover archivos a DigitalOcean Spaces.

Con 100 GB de disco hay aproximadamente 61 GB vendibles. Solo alcanza para un plan de 50 GB con margen ajustado.

### Fase 3: clientes corporativos

Objetivo:

```text
Plan Firma 250 GB
```

Acción recomendada:

```text
Migrar archivos de tenants a DigitalOcean Spaces
```

El droplet queda para:

```text
Aplicación Laravel
MySQL
Caché
Logs
Configuración
```

Los archivos y respaldos quedan en Spaces.

---

## 6. Umbrales de decisión

| Uso del disco | Acción |
|---:|---|
| 70% | Revisar crecimiento y planificar ampliación |
| 80% | Alerta al administrador |
| 85% | Mover respaldos o archivos a Spaces |
| 90% | Bloquear nuevas subidas globalmente |
| 95% | Emergencia: ampliar disco o mover archivos |

No se debe esperar a que el disco llegue al 100%.

---

## 7. Cuota por tenant

### 7.1 Modelo recomendado

Agregar al plan:

```text
storage_limit_gb
```

Agregar seguimiento en la base central:

```text
tenants.storage_used_bytes
```

O una tabla:

```text
tenant_storage_usage
```

### 7.2 Qué debe contar

```text
Documentos del juicio
Actividades y PDFs originales
PDFs firmados
Audiencias
Adjuntos de tareas
Comprobantes de finanzas
Comprobantes de consultas
Certificados
Logos
```

### 7.3 Qué no debe contar

```text
Caché de Laravel
Logs
Archivos temporales
Backups automáticos del sistema
Copias ZIP de baja
```

### 7.4 Reglas de control

```text
80% del límite: aviso al administrador
90% del límite: aviso urgente
100% del límite: bloquear nuevas subidas
100% del límite: permitir consultar y descargar
```

No eliminar archivos automáticamente.

### 7.5 Recálculo

El uso no debe calcularse con `du` en cada petición. Se debe:

1. Actualizar el uso al subir o eliminar archivos.
2. Ejecutar un comando periódico de reconciliación.
3. Guardar el resultado en la base central.

Ejemplo de comando futuro:

```bash
php artisan tenants:recalcular-almacenamiento
```

---

## 8. Respaldos y baja de tenants

Actualmente el ZIP de baja se genera en:

```text
storage/app/backups/
```

Eso está en el mismo disco del droplet.

Problema:

```text
Tenant de 250 GB
+ ZIP temporal de 250 GB
= casi 500 GB necesarios durante la generación
```

Acciones recomendadas:

1. Mover respaldos ZIP a DigitalOcean Spaces o a un volumen separado.
2. No contar los respaldos dentro de la cuota del tenant.
3. Mantener los respaldos disponibles para entrega al cliente.
4. Verificar espacio libre antes de generar un ZIP.
5. No eliminar el tenant hasta que el ZIP exista y haya sido descargado.

---

## 9. Costos aproximados

Los precios exactos deben verificarse en la tarifa vigente de DigitalOcean.

### DigitalOcean Spaces

Aproximadamente:

```text
250 GB de almacenamiento por $5 USD/mes
más transferencia
```

Ventaja:

- Mucho más económico que un volumen de 250 GB.
- No consume disco del droplet.
- Ideal para archivos de clientes grandes y respaldos.

### Volumen de DigitalOcean

Aproximadamente:

```text
$0.10 USD por GB/mes
```

Ejemplos:

```text
100 GB ≈ $10/mes
250 GB ≈ $25/mes
```

### Droplet actual

El droplet de 24 GB no permite vender los planes de 10, 50 o 250 GB con seguridad. Hay que ampliarlo o adjuntar un volumen.

### Relación con los precios de los planes

El costo de almacenamiento es bajo frente a:

```text
$19.99 / $49 / $95 mensuales
```

El problema no es el margen del precio, sino la capacidad física del droplet actual.

---

## 10. Implementación recomendada

### Prioridad 1: habilitar la venta

- Ampliar disco a 50–80 GB o adjuntar volumen de 100 GB.
- Implementar `storage_limit_gb` en planes.
- Implementar servicio de cuota por tenant.
- Bloquear subidas al superar el 100%.
- Mover respaldos ZIP fuera del disco principal.

### Prioridad 2: control operativo

- Panel de uso de almacenamiento por tenant.
- Alertas al 80%, 90% y 100%.
- Comando de recálculo de uso.
- Reporte de capacidad vendida vs. capacidad física.
- Excluir caché, logs y temporales del conteo.

### Prioridad 3: escalar a 250 GB

- Configurar DigitalOcean Spaces.
- Mover archivos de tenants a prefijos por tenant.
- Mover respaldos ZIP a Spaces.
- Mantener el droplet solo para aplicación, MySQL y caché.
- Verificar descargas, PDFs, firmas y permisos.

---

## 11. Checklist antes de comercializar

- [ ] El disco no supera el 70% de uso.
- [ ] Existe al menos 25% de margen libre.
- [ ] Los respaldos ZIP se guardan fuera del disco principal.
- [ ] Los planes tienen `storage_limit_gb`.
- [ ] El sistema mide el uso real por tenant.
- [ ] Se bloquean nuevas subidas al superar el 100%.
- [ ] Existen avisos al 80% y 90%.
- [ ] El plan de prueba tiene 5 GB y 2 meses.
- [ ] Los planes técnicos de $0 y $1 están ocultos del público.
- [ ] Se definió si los precios incluyen IVA.
- [ ] El plan de 250 GB tiene una estrategia de almacenamiento separada.
- [ ] Existe un procedimiento de baja con respaldo descargable.
- [ ] Existe monitoreo de disco y alertas.

---

## 12. Decisión final recomendada

Para el estado actual:

```text
1. No vender todavía los planes de 10, 50 y 250 GB.
2. Ampliar el droplet a 80 GB o adjuntar un volumen de 100 GB.
3. Implementar cuota lógica por tenant.
4. Sacar respaldos ZIP del disco principal.
5. Vender primero Prueba 5 GB e Independiente 10 GB.
6. Al vender Estudio 50 GB, escalar a 100 GB o más.
7. Al vender Firma 250 GB, migrar archivos a DigitalOcean Spaces.
```

La meta no es comprar toda la infraestructura al inicio, sino **ir ampliando cuando la capacidad vendida se acerque al límite disponible**, manteniendo siempre un margen de seguridad del 25%.
