<?php
/** Cómo queda la cuenta y lo que falta para guardarla, en Crear y en Ver. */
$strGuardar = 'Guardar cuenta';
?>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Número</dt><dd>{{ txtCuenta || '—' }}</dd></div>
                            <div><dt>Tipo</dt><dd>{{ strTipo || '—' }}</dd></div>
                            <div><dt>Naturaleza</dt><dd>{{ nombreNaturaleza(selectNaturaleza) || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Descripción</dt><dd>{{ txtDescripcion || '—' }}</dd></div>
                        </dl>
<?php require dirname(__DIR__, 3).'/Parametrizacion/Tesoreria/_guardar.php'; ?>
                    </section>
