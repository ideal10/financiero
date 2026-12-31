# Aviso del contrato con Ideal 10

Una franja en la barra superior de todas las pantallas, a la izquierda del
botón de ayuda, cuando la entidad no tiene contrato activo con Ideal 10 o está
por vencer. La ven todos los usuarios con la sesión abierta.

| Cuándo | Franja | Se cierra |
|---|---|---|
| No hay contrato activo | Roja: «Sin contrato activo con Ideal 10» | No |
| Faltan 15 días o menos | Informativa: «El contrato con Ideal 10 vence el …» | Sí, hasta volver a iniciar sesión o hasta el día siguiente |

## Reglas

- Es de Ideal 10 el contrato registrado a nombre del tercero `900633164`, sin
  anular. **Un RP sin registro de contrato no cuenta**, así que una entidad que
  no use el registro ve la franja roja. Tampoco se exige que tenga RP.
- Está activo desde el inicio hasta la terminación, los dos días incluidos, con
  sus adiciones y [novedades](seguimiento.md). Uno liquidado no lo está; uno
  suspendido sí. Sin fecha de terminación, no vence.
- Si otro contrato ya registrado empieza a más tardar el día siguiente al
  vencimiento, cuenta la terminación de ese.
- La propia Ideal 10 (el NIT de `configbasica`) no ve el aviso.
- Si no se puede consultar, queda en el log y no se muestra nada.

Un clic en la franja abre una ventana con el contrato, sus fechas y la
petición de registrar el vigente, con el lugar donde se hace. Si no cabe en la barra, se recorta; en pantallas angostas solo queda el
ícono, que también abre la ventana.

Para quitar la franja roja se registra el contrato: desaparece en la siguiente
página que se abra.

## Dónde está el código

- `modules/Contratacion/ContratoIdeal10/VigenciaContratoIdeal10.php`: las
  reglas, el NIT y los 15 días.
- `ContratosQuery::delTercero()` y `ReporteContratosQuery::delTercero()`: los
  contratos, sin calcular su ejecución.
- `app/Stylebook/FrameFactory.php` y `Frame.php`: lo entregan en `notice`, para
  las pantallas nuevas y las viejas.
- `assets/js/stylebook/frame_state.js`: recuerda el que se cerró.
- Lo dibuja `UiAppFrame`, de la librería, desde la versión 0.11.0.
- Tests: `tests/Unit/Modules/Contratacion/ContratoIdeal10/`,
  `tests/Unit/Stylebook/FrameFactoryTest.php` y `tests/js/frame_state.test.mjs`.
