<?php
/**
 * Devolución de comisión > Crear, en pasos y con el resumen de lo que falta.
 * Datos y métodos: assets/js/Tesoreria/Pagos/devolucion_comision.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require __DIR__.'/_modales.php';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre el dinero que se devuelve de una comisión. Entra al banco y se descuenta de la cuenta de la obligación. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la devolución</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Obligación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objObligacion }" role="button" tabindex="0" @click="abrirObligaciones()" @keyup.enter="abrirObligaciones()">
                            <span class="selector-catalogo__etiqueta">Obligación de la comisión<span class="text-danger">*</span></span>
                            <span v-if="objObligacion" class="selector-catalogo__valor"><strong>{{ objObligacion.number }}</strong>{{ objObligacion.purpose }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la obligación</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="obligacion">O escriba el número</label>
                            <input type="text" id="obligacion" inputmode="numeric" v-model="strObligacion" @change="buscarObligacion()" autocomplete="off">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                            <input type="date" id="fecha" v-model="strFecha">
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Devolución</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria donde entra<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="objCuenta.holder_name"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.account_name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta bancaria</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="valor">Valor devolución<span class="text-danger">*</span></label>
                            <input type="text" id="valor" class="text-right" inputmode="decimal" placeholder="0.00" :value="strValor" @input="strValor = enMiles($event)" autocomplete="off">
                            <span v-if="isValorExcedido" class="text-danger small">No puede superar lo que queda por devolver.</span>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="detalle">Detalle<span class="text-danger">*</span></label>
                            <textarea id="detalle" class="formulario-textarea" rows="3" v-model="strDetalle"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Beneficiario</dt><dd>{{ objObligacion ? conNombre(objObligacion.third_party, objObligacion.third_party_name) : '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Objeto de la obligación</dt><dd>{{ objObligacion?.purpose || '—' }}</dd></div>
                        <div><dt>Valor obligación</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.value) : '—' }}</dd></div>
                        <div><dt>Ya legalizado</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.settled) : '—' }}</dd></div>
                        <div><dt>Ya devuelto</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.refunded) : '—' }}<div v-if="objObligacion?.refunds" class="celda-secundaria">Devolución {{ objObligacion.refunds }}</div></dd></div>
                        <div><dt>Queda por devolver</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.balance) : '—' }}</dd></div>
                        <div><dt>Valor devolución</dt><dd>${{ $formatNumber(valorNumerico) }}</dd></div>
                        <div><dt>Quedaría pendiente</dt><dd :class="{ 'text-danger': isValorExcedido }">{{ objObligacion ? '$' + $formatNumber(saldo) : '—' }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar devolución</button>
                </section>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
