<?php
/**
 * La ventana para reversar el traslado, desde Ver. Va antes de
 * page-scroll-body.
 */
use Modules\Tesoreria\TrasladoBancario\Traslado;

?>
    <div v-if="isModalReversion" class="modal" style="display: flex;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reversar el traslado {{ objDocumento.number }}</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalReversion = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">El traslado queda reversado y se crea un comprobante contable con los débitos y créditos al revés, en la fecha que elija.</p>
                    <p v-if="avisoOtraEntidad" class="nota-ayuda nota-ayuda--alerta">{{ avisoOtraEntidad }}</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFechaReversion" campo="fecha-reversion" etiqueta="Fecha de la reversión" :minima="objDocumento.date"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="motivo"><span>Por qué se reversa<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strMotivo.length }} / <?= Traslado::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="motivo" ref="motivo" class="formulario-textarea" rows="2" maxlength="<?= Traslado::CONCEPT_LENGTH ?>" placeholder="Más de 12 caracteres. Sale en el comprobante de la reversión" v-model="strMotivo"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-white" @click="isModalReversion = false">Cancelar</button>
                    <button type="button" class="btn btn-danger" :disabled="isLoading" @click="reversar()">Reversar</button>
                </div>
            </div>
        </div>
    </div>
