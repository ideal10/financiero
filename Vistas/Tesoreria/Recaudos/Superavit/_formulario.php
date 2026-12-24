<?php
/**
 * Los pasos y el resumen: los usan Crear y Ver cuando el superávit se puede
 * cambiar. En Ver el acto administrativo no se cambia.
 *
 * @var array<string, mixed> $data
 * @var string $textoGuardar  el botón del resumen
 */
$esCrear = $data['tipo_pagina'] === 1;
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del superávit</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Acto que adicionó los ingresos</p>
<?php if ($esCrear) { ?>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objActo }" role="button" tabindex="0" @click="abrirActos()" @keyup.enter="abrirActos()">
                            <span class="selector-catalogo__etiqueta">Acto administrativo<span class="text-danger">*</span></span>
                            <span v-if="objActo" class="selector-catalogo__valor" :title="objActo.name"><strong>{{ objActo.label }}</strong>{{ objActo.name }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el acto con ingresos por recaudar</span>
                        </div>
                    </div>
<?php } ?>
<?php require __DIR__.'/_acto.php'; ?>
                    <p v-if="objActo && objActo.is_finished === false" class="nota-ayuda nota-ayuda--alerta">El acto no está finalizado en Presupuesto: sus adiciones todavía pueden cambiar.</p>

                    <p class="panel-formulario__paso"><span>2</span>Cuándo y por qué se recauda</p>
                    <div class="panel-formulario__rejilla">
                        <label class="selector-catalogo" :class="{ 'selector-catalogo--elegido': strFecha }" for="fecha" @click="$refs.fecha.showPicker?.()">
                            <span class="selector-catalogo__etiqueta">Fecha<span class="text-danger">*</span></span>
                            <input type="date" id="fecha" ref="fecha" class="selector-catalogo__campo" v-model="strFecha">
                        </label>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= \Modules\Tesoreria\Superavit\Superavit::CONCEPT_LENGTH ?>" v-model="strConcepto" :disabled="!objActo" :placeholder="objActo ? 'Por qué se recauda' : 'Se propone el nombre del acto'"></textarea>
                        </div>
                    </div>
                    <p v-if="strErrorFecha" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorFecha }}</p>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Valor del superávit</dt><dd><strong>${{ $formatNumber(dblTotal) }}</strong></dd></div>
                        <div><dt>Se puede recaudar</dt><dd>${{ $formatNumber(dblTope) }}</dd></div>
                        <div><dt>Quedaría pendiente</dt><dd>${{ $formatNumber(Math.max(0, dblTope - dblTotal)) }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>
