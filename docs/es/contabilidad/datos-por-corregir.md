# Datos por corregir en la parametrización contable

Datos dañados que un error ya corregido dejó en las bases de las entidades.
El código ya no los produce, pero los que existen siguen ahí: hay que revisarlos
y arreglarlos a mano, entidad por entidad.

**Estado:** pendiente (registrado el 2026-12-28). Falta revisar producción: lo
que sigue se midió en copias locales de las bases.

## 1. Cuentas guardadas bajo el código `exist`

### Qué pasó

Al crear un concepto contable con un nombre que ya existía, el modelo respondía
`"existe"` y el controlador tomaba ese texto como el código del concepto nuevo.
No se creaba la cabecera en `conceptoscontables`, pero las cuentas sí se
insertaban en `conceptoscontables_det`, y la pantalla decía "Guardado". La
columna `codigo` es `varchar(5)`, por eso quedó `exist`.

Son filas huérfanas: no pertenecen a ningún concepto y ninguna pantalla las
muestra. Se acumulan, porque el borrado previo buscaba `existe` y no encontraba
`exist`; por eso un grupo puede mezclar varios intentos y traer filas repetidas.

Al **editar** con un nombre repetido, las cuentas quedaron bien en su concepto,
pero el nombre y el porcentaje no cambiaron. Eso no deja rastro que se pueda
consultar.

Afectaba a Tesorería, Almacén, Gestión Humana y Tránsito
(`contabilidad_vue/parametros_contables/`, que ya se eliminó: ver
[Programación contable](programacion-contable.md)). Los tres de Activos tenían el mismo
error, pero su columna `id_cab` es numérica y las filas quedarían con
`id_cab = 0`. Se corrigió en `fc042bb168`.

### Dónde se encontró

| Base (copia local) | Tipo | Módulo | Filas |
|---|---|---|---|
| `san_juan_alcal` | C (ingresos) | 4 | 3 |
| `san_juan_alcal` | GB (gasto bancario) | 4 | 1 |
| `san_juan_alcal` | RE (retención causación) | 4 | 6 |
| `san_juan_alcal` | RI (retención ingresos) | 4 | 2 |
| `cubarral_alcal` | C (ingresos) | 4 | 2 |

Sin filas `exist` en `financiero`, `santa_rosalia_alcal`, `cubarral_servicios`
ni `aguas_castillo`. Sin filas de Activos con `id_cab = 0` en ninguna; en
`cubarral_servicios` no se comprobó, porque no tiene esas tablas.

### Cómo encontrarlas

```sql
SELECT * FROM conceptoscontables_det WHERE codigo = 'exist' ORDER BY modulo, tipo;

SELECT * FROM acti_activos_det WHERE id_cab = 0;
SELECT * FROM acti_depreciacionactivos_det WHERE id_cab = 0;
SELECT * FROM acti_deterioro_det WHERE id_cab = 0;
```

### Cómo arreglarlas

No las borre sin revisarlas: son cuentas que alguien configuró creyendo que
habían quedado guardadas.

1. Haga una copia de las filas.
2. Con el contador de la entidad, compare cada grupo (tipo y módulo) con los
   conceptos de ese tipo. El nombre que se escribió no quedó guardado; solo se
   sabe que ya lo tenía otro concepto del mismo tipo y módulo.
3. Si al concepto le faltan esas cuentas, agréguelas desde su pantalla, no con SQL.
4. Cuando el grupo esté resuelto, elimine sus filas `exist`.

## 2. Conceptos que quedaron a medias por el error 500

### Qué pasó

Al guardar desde una pantalla abierta por la portada del módulo, sin opción de
menú, el registro de auditoría fallaba (`opcion_id` nulo) después de escribir la
cabecera y antes de escribir las cuentas. La pantalla recibía un error 500:

- al crear, el concepto quedó sin cuentas;
- al editar, cambiaron el nombre y el porcentaje, pero no las cuentas.

Se corrigió en `1cc252cb27`. El caso reportado fue el concepto 23 de retención
de ingresos (tipo RI, módulo 4).

### Cómo encontrarlos

```sql
SELECT c.codigo, c.nombre, c.tipo, c.modulo
FROM conceptoscontables c
LEFT JOIN conceptoscontables_det d
    ON d.codigo = c.codigo AND d.tipo = c.tipo AND d.modulo = c.modulo
WHERE d.codigo IS NULL
ORDER BY c.modulo, c.tipo, c.codigo;
```

Un concepto sin cuentas **no siempre es un error**: Tesorería permite guardarlo
así, y hay casos en casi todas las bases revisadas. La lista solo dice cuáles
revisar. Las ediciones a medias no se pueden detectar con una consulta: hay que
preguntar a quien recibió el error, o buscar el error de `opcion_id` en el log
del servidor.

### Cómo arreglarlos

Abra el concepto en su pantalla, complete las cuentas y guarde.

## Al terminar

Anote aquí cada entidad revisada, con la fecha. Cuando estén todas, elimine esta
guía y su enlace en [docs/es/README.md](../README.md).
