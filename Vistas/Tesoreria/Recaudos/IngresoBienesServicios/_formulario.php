<?php
/**
 * Los pasos y el resumen: los usan Crear y Ver cuando el recaudo se puede
 * cambiar. En Ver la liquidación no se cambia.
 *
 * @var string $textoGuardar  el botón del resumen
 */
$esCrear = $data['tipo_pagina'] === 1;
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del recaudo</h2></header>
                    <p class="panel-formulario__paso"><span>1</span><?= $esCrear ? 'Qué liquidación se recauda' : 'Liquidación que se recaudó' ?></p>
<?php if ($esCrear) { ?>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objLiquidacion }" role="button" tabindex="0" @click="abrirLiquidaciones()" @keyup.enter="abrirLiquidaciones()">
                            <span class="selector-catalogo__etiqueta">Liquidación<span class="text-danger">*</span></span>
                            <span v-if="objLiquidacion" class="selector-catalogo__valor"><strong>{{ objLiquidacion.number }}</strong>{{ objLiquidacion.third_party_name || objLiquidacion.third_party }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la liquidación pendiente</span>
                        </div>
                    </div>
<?php } ?>
                    <div v-if="objLiquidacion" class="datos-rubro--fondo">
                        <dl class="datos-rubro">
                            <div><dt>Liquidación</dt><dd><a :href="urlLiquidacion" target="_blank" rel="noopener" title="Abrir la liquidación en otra pestaña">{{ objLiquidacion.number }}</a></dd></div>
                            <div><dt>Fecha de la liquidación</dt><dd>{{ fechaCorta(objLiquidacion.date) }}</dd></div>
                            <div><dt>Valor sin IVA</dt><dd>${{ $formatNumber(objLiquidacion.value) }}</dd></div>
                        </dl>
                        <dl class="datos-rubro mt-2">
                            <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd>{{ conNombre(objLiquidacion.third_party, objLiquidacion.third_party_name) }}</dd></div>
                        </dl>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Dónde, cuándo y por qué entró el dinero</p>
                    <div class="panel-formulario__rejilla">
                        <div v-if="strForma === 'caja'" class="selector-catalogo selector-catalogo--doble selector-catalogo--elegido selector-catalogo--bloqueado">
                            <span class="selector-catalogo__etiqueta">Caja</span>
                            <span class="selector-catalogo__valor">{{ textoCuenta(objCuenta) }}</span>
                        </div>
                        <div v-else class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirModal('cuentas')" @keyup.enter="abrirModal('cuentas')">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number || objCuenta.account }}</strong>{{ objCuenta.name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar</span>
                        </div>
                        <label class="selector-catalogo" :class="{ 'selector-catalogo--elegido': strFecha }" for="fecha" @click="$refs.fecha.showPicker?.()">
                            <span class="selector-catalogo__etiqueta">Fecha<span class="text-danger">*</span></span>
                            <input type="date" id="fecha" ref="fecha" class="selector-catalogo__campo" v-model="strFecha">
                        </label>
                        <div v-if="hayCaja" class="form-control">
                            <span class="form-label">Forma de recaudo<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Forma de recaudo">
                                <button v-for="(nombre, codigo) in { banco: 'Banco', caja: 'Caja' }" :key="codigo" type="button" role="radio" :aria-checked="strForma === codigo" :class="{ 'segmentado--activo': strForma === codigo }" @click="elegirForma(codigo)">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control" :class="hayCaja ? 'campo-doble' : 'campo-ancho'">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= \Modules\Tesoreria\BienesServicios\NuevoIngreso::CONCEPT_LENGTH ?>" v-model="strConcepto" :disabled="!objLiquidacion" :placeholder="objLiquidacion ? 'Por qué entró el dinero' : 'Se propone el de la liquidación'"></textarea>
                            <p v-if="isConceptoCambiado" class="celda-secundaria m-0">Queda solo en el recaudo. El de la liquidación no cambia: «{{ objLiquidacion.concept }}».</p>
                        </div>
                    </div>
                    <p v-if="isFechaAnterior" class="nota-ayuda nota-ayuda--alerta" role="alert">La fecha del recaudo no puede ser anterior a la de la liquidación ({{ fechaCorta(objLiquidacion.date) }}).</p>
                    <p v-if="strErrorFecha" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorFecha }}</p>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
<?php require __DIR__.'/_valores.php'; ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <p v-for="aviso in arrAvisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta">{{ aviso }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>
