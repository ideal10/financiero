# Normas de nómina (Parametrización)

Parametrización > Nómina > Normas de nómina: las normas que muestra el botón
**Norma** de [Variables generales](variables-generales.md),
[Variables de pago](variables-pago.md), [Parafiscales](parafiscales.md),
[Variables de descuentos](variables-descuentos.md),
[Parámetros de nómina](parametros-nomina.md) y las pantallas de nómina que calculan.
Las escribe Ideal 10 en el panel de ideal-10.com, para todas las entidades; aquí
**solo se consultan**, como los artículos de la Ayuda.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/normas/buscar` | `r` |
| Ver | `/parametrizacion/nomina/normas/ver/{id}` | `r` |

La opción es nueva: cada rol necesita su permiso. Los de crear, editar y anular no
hacen nada en ella.

## La copia de cada entidad

`hum_normas` es una copia de lo publicado (`CopiaNormas`), para que el botón siga
funcionando si ideal-10.com no responde.

- Se actualiza sola al abrir Normas de nómina o una pantalla con el botón. Cada sesión
  pregunta como mucho cada cinco minutos; si falló, al minuto.
- Queda igual a lo publicado: lo que se retira en el panel se borra aquí.
- Si el sitio no responde, no está configurado o no entrega ninguna norma útil, la
  copia no se toca y Buscar avisa que muestra la última.
- No escribe en Auditoría: no es un cambio de un usuario de la entidad.

La conexión es la de la Ayuda: `IDEAL10_API_URL` e `IDEAL10_API_TOKEN` en el `.env`
de cada instalación. El token se genera en el panel, en Financiero > Conexión.

## Lo que debe entregar ideal-10.com

**Pendiente en ese sitio**, que es otro proyecto. Mientras no exista, cada entidad
muestra las veintiocho primeras normas.

`GET /api/financiero/normas-nomina`, con el mismo token de la Ayuda
(`Authorization: Bearer …`). Todas las normas activas en una sola respuesta:

```json
{"data": [{
  "id": 1,
  "concepto": "uvt",
  "vigencia": 2026,
  "norma": "Resolución DIAN 238 de 2025",
  "articulo": "Artículo 1",
  "enlace": "https://normograma.dian.gov.co/dian/compilacion/docs/resolucion_dian_0238_2025.htm",
  "dice": "Fija la UVT de 2026 en $52.374."
}]}
```

| Campo | Regla |
|---|---|
| `id` | Entero positivo que no cambia |
| `concepto` | Una clave de `ConceptoNorma` (abajo) |
| `vigencia` | Cuatro cifras, o `null` si rige siempre |
| `norma`, `articulo`, `dice` | Obligatorios; hasta 150, 100 y 500 caracteres |
| `enlace` | Obligatorio, hasta 300; de una página `.gov.co`, del SENA o de la ESAP (`Cita::OTROS_SITIOS`) |

| Clave | Lleva vigencia |
|---|---|
| `uvt` (Unidad de Valor Tributario (UVT)) | Sí, o `null` |
| `salario` (Salario mínimo legal mensual) | Sí, o `null` |
| `transporte` (Auxilio de transporte) | Sí, o `null` |
| `base_transporte` (Tope para recibir auxilio de transporte) | Sí, o `null` |
| `alimentacion` (Subsidio de alimentación) | Sí, o `null` |
| `base_alimentacion` (Tope para recibir subsidio de alimentación) | Sí, o `null` |
| `base_fondo` (Fondo de solidaridad pensional) | No, siempre `null` |
| `arl` (Riesgos laborales (ARL)) | No, siempre `null` |
| `parafiscales` (Aportes parafiscales) | No, siempre `null` |
| `base_cotizacion` (Pagos que cotizan a salud y pensión) | No, siempre `null` |
| `salud` (Aporte a salud) | No, siempre `null` |
| `pension` (Aporte a pensión) | No, siempre `null` |
| `nivel_salarial` (Salario de cada nivel) | Sí, o `null` |
| `horas_mensuales` (Horas mensuales) | No, siempre `null` |
| `periodo_pago` (Periodo de pago) | No, siempre `null` |
| `descuentos` (Descuentos a favor de terceros) | No, siempre `null` |
| `horas_extras` (Horas extras y recargos) | No, siempre `null` |
| `incapacidades` (Incapacidades y licencias) | No, siempre `null` |
| `tipo_vinculacion` (Tipo de vinculación) | No, siempre `null` |
| `bonificacion_servicios` (Bonificación por servicios prestados) | Sí, o `null` |
| `prima_servicios` (Prima de servicios) | No, siempre `null` |
| `prima_navidad` (Prima de Navidad) | Sí, o `null` |
| `encargo` (Salario en un encargo) | No, siempre `null` |
| `cesantias` (Cesantías) | No, siempre `null` |
| `intereses_cesantias` (Intereses de las cesantías) | No, siempre `null` |
| `vacaciones` (Vacaciones) | No, siempre `null` |
| `prima_vacaciones` (Prima de vacaciones) | No, siempre `null` |
| `bonificacion_recreacion` (Bonificación especial de recreación) | Sí, o `null` |
| `indemnizacion_vacaciones` (Vacaciones compensadas en dinero) | No, siempre `null` |
| `retroactivos` (Retroactivos) | No, siempre `null` |
| `aprobacion_nomina` (Aprobar nómina) | No, siempre `null` |
| `certificado_laboral` (Certificado laboral) | No, siempre `null` |
| `redondeo_aportes` (Redondeo de los aportes) | No, siempre `null` |
| `retencion_pagos` (Pagos que tienen retención) | No, siempre `null` |
| `retencion_procedimiento` (Procedimientos 1 y 2) | No, siempre `null` |
| `retencion_deducciones` (Deducciones del empleado) | No, siempre `null` |
| `retencion_exenta` (Parte exenta del 25 %) | No, siempre `null` |
| `retencion_tope` (Tope de deducciones y rentas exentas) | No, siempre `null` |
| `retencion_tarifa` (Tabla de retención) | No, siempre `null` |

La norma que no cumple se salta y queda en el registro de errores; las demás se usan.
La primera respuesta reemplaza las ciento cuatro iniciales, así que el panel debe
empezar con ellas: están en las migraciones `2026_12_29_000145_create_hum_normas`,
`2026_12_29_000147_insert_hum_normas_aportes`, `2026_12_29_000149_insert_hum_normas_salario`,
`2026_12_30_000152_insert_hum_normas_descuentos`,
`2026_12_30_000153_insert_hum_normas_redondeo`,
`2026_12_30_000156_insert_hum_normas_retencion`,
`2026_12_30_000157_insert_hum_normas_novedades`,
`2026_12_30_000159_insert_hum_normas_vinculacion`,
`2026_12_30_000161_insert_hum_normas_contrato`,
`2026_12_30_000163_insert_hum_normas_prestaciones`,
`2026_12_30_000165_insert_hum_normas_vacaciones`,
`2026_12_30_000167_insert_hum_normas_navidad`,
`2026_12_30_000169_insert_hum_normas_retiro`,
`2026_12_30_000170_insert_hum_normas_retroactivos`,
`2026_12_30_000172_insert_hum_normas_aprobacion` y
`2026_12_30_000174_create_hum_certificados_laborales`.

## Reglas

- El concepto sale de una lista fija, `ConceptoNorma`, porque cada uno va unido a un
  campo o a un cálculo. Uno nuevo se agrega en el código, con su porqué, y después en
  el panel.
- Con vigencia, la norma se ve solo ese año; sin ella, siempre. Al cargar la de un año
  nuevo no se quita la anterior: es la que se ve al abrir ese año.

## Dónde vive el código

- `modules/GestionHumana/Norma/`: `ConceptoNorma`, `Cita` (revisa cada norma que
  llega), `NormasIdeal10` (la lee de la API), `CopiaNormas`, `NormaRepository`
  (`catalogo()` es lo que lee el botón) e `InvalidCita`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/NormasController.php`.
- Pantallas: `assets/js/Parametrizacion/Nomina/Normas/` (`buscar.js`, `ver.js`), con el
  [stylebook](../stylebook.md).
- El botón: `assets/js/Parametrizacion/Nomina/comun/norma.js` (`<boton-norma>`) en las
  pantallas con el stylebook; `assets/js/Components/norma_consulta.js`
  (`<norma-consulta>`) en las de Gestión Humana, que aún no lo usan.
- Pruebas: `tests/Unit/Modules/GestionHumana/Norma/`.

Para usar el botón en otra pantalla: su controlador llama a
`CopiaNormas::actualizar()`, pide los conceptos a `NormaRepository::catalogo()` y la
pantalla pone el botón junto al campo.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/normas/getDatosIniciales` | Los conceptos y si la copia está al día |
| POST | `…/normas/getBuscar` | Una página de normas |
| POST | `…/normas/getDatos` | Una norma y sus vecinas |
