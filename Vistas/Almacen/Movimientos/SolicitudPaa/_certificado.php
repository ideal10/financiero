<?php
/**
 * El formulario de una solicitud de certificado: fecha, valor contra el
 * saldo, información complementaria y los códigos del PAA que se certifican.
 */
?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del certificado</h2></header>
<?php require __DIR__.'/_saldo.php'; ?>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control">
                                <label class="form-label" for="solicitud-fecha">Fecha del certificado<span class="text-danger">*</span></label>
                                <input id="solicitud-fecha" type="date" class="text-center" v-model="objCertificado.date" :min="objPaa.year + '-01-01'" :max="objPaa.year + '-12-31'">
                            </div>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="solicitud-valor">Valor a certificar<span class="text-danger">*</span></label>
                                <label class="campo-moneda">
                                    <span>$</span>
                                    <input id="solicitud-valor" type="text" class="text-right" inputmode="decimal" placeholder="0.00" :value="objCertificado.value" @input="objCertificado.value = enMiles($event)">
                                </label>
                                <span v-if="excedeSaldo" class="text-danger">Pasa del valor disponible.</span>
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="solicitud-informacion">Información complementaria <span class="celda-secundaria">{{ objCertificado.complement.length }}/500</span></label>
                                <textarea id="solicitud-informacion" class="form-textarea" rows="3" maxlength="500" placeholder="Opcional. Sale en el certificado; por ejemplo: Certificado inicial para contratación de estudios" v-model="objCertificado.complement"></textarea>
                            </div>
                        </div>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Códigos UNSPSC que se certifican<span class="text-danger">*</span></h2>
                            <span class="panel-formulario__contador">{{ arrCertificar.length }} de {{ objPaa.codes.length }}</span>
                            <button v-if="objPaa.codes.length > 1" type="button" class="btn btn-white btn-sm" @click="marcarCodigos()">{{ arrCertificar.length === objPaa.codes.length ? 'Quitar todos' : 'Marcar todos' }}</button>
                        </header>
                        <ul class="lista-rubros">
                            <li v-for="producto in objPaa.codes" :key="producto.code">
                                <div class="lista-rubros__cuerpo">
                                    <strong>{{ producto.code }}</strong>
                                    <span class="celda-secundaria">{{ producto.name || 'No existe en el catálogo' }}</span>
                                </div>
                                <label class="form-switch" :for="'solicitud-codigo-' + producto.code" :aria-label="'Certificar el código ' + producto.code">
                                    <input :id="'solicitud-codigo-' + producto.code" type="checkbox" :value="producto.code" v-model="arrCertificar">
                                    <span></span>
                                </label>
                            </li>
                        </ul>
                    </section>
                </div>
