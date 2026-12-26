<?php
/**
 * El formulario de una solicitud de modificación: el motivo y todos los
 * datos del PAA, con el mismo formulario del catálogo.
 */
$isNew = false;
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Motivo de la modificación</h2></header>
<?php require __DIR__.'/_saldo.php'; ?>
                    <p v-if="objSaldo.minimum > 0" class="nota-ayuda">El valor en la vigencia no puede quedar por debajo de {{ $formatNumber(objSaldo.minimum) }}, y los códigos ya certificados o solicitados no se pueden quitar.</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="solicitud-motivo">¿Por qué se modifica este PAA?<span class="text-danger">*</span> <span class="celda-secundaria">{{ strMotivo.length }}/300</span></label>
                            <textarea id="solicitud-motivo" class="form-textarea" rows="2" maxlength="300" v-model="strMotivo"></textarea>
                        </div>
                    </div>
                </section>
<?php require __DIR__.'/../PlanAdquisiciones/_formulario.php'; ?>
