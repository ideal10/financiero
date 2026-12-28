<?php
/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Crear. Datos y
 * métodos: assets/js/Contabilidad/Recursos/catalogo_cuentas.js.
 */
headerAdmin(['seccion' => 'Contabilidad › Recursos'] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">El número da el tipo de la cuenta y propone su naturaleza. Antes debe existir la cuenta del nivel de arriba. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la cuenta</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Qué número tiene</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="cuenta">Número de cuenta<span class="text-danger">*</span></label>
                            <input type="text" id="cuenta" inputmode="numeric" autocomplete="off" placeholder="Solo dígitos" v-model="txtCuenta" @input="olvidarRevision()" @change="validaCuentaContable()">
                        </div>
                    </div>
                    <p v-if="strErrorCuenta" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorCuenta }}</p>
                    <p v-else-if="strTipo" class="celda-secundaria">Es una cuenta de tipo {{ strTipo }}.</p>

                    <p class="panel-formulario__paso"><span>2</span>Cómo se llama y qué naturaleza tiene</p>
<?php require __DIR__.'/_datos.php'; ?>
                </section>
<?php require __DIR__.'/_resumen.php'; ?>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
