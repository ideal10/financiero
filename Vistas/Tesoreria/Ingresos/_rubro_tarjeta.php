<?php
/**
 * El rubro de ingresos con su fuente y su sección en una tarjeta y, si la
 * cuenta lo pide, la cuenta clasificadora en otra; se escogen con un clic
 * (ingreso_comun.js). Va dentro de una panel-formulario__rejilla; los botones
 * de crear y quitar el rubro los pone cada formulario en su pie. Lo usan
 * Recaudo Impuestos y Retenciones Pagos; _rubro.php es la forma anterior.
 */
?>
                            <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objLinea.cuenta.code }" role="button" tabindex="0" title="Clic para buscar el rubro" @click="abrirRubros()" @keyup.enter="abrirRubros()">
                                <span class="selector-catalogo__etiqueta">Rubro de ingresos<span class="text-danger">*</span></span>
                                <span v-if="objLinea.cuenta.code" class="selector-catalogo__valor"><strong>{{ objLinea.cuenta.code }}{{ !isFuenteEnLista && objLinea.fuente.code ? '-' + objLinea.fuente.code : '' }}</strong>{{ objLinea.cuenta.name }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro con filtros</span>
                                <span v-if="objLinea.cuenta.code && !isFuenteEnLista" class="celda-secundaria">Fuente: {{ conNombre(objLinea.fuente) || 'sin fuente' }} · Sección: {{ nombreSeccion(objLinea.seccion) || 'sin sección' }}</span>
                            </div>
                            <div v-if="objLinea.clasificador" class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objLinea.clasificadora.code }" role="button" tabindex="0" title="Clic para buscar" @click="abrirModal('clasificadora')" @keyup.enter="abrirModal('clasificadora')">
                                <span class="selector-catalogo__etiqueta">{{ objClasificadores[objLinea.clasificador] }}<span class="text-danger">*</span></span>
                                <span v-if="objLinea.clasificadora.code" class="selector-catalogo__valor"><strong>{{ objLinea.clasificadora.code }}</strong>{{ objLinea.clasificadora.name }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar</span>
                            </div>
