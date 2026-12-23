<?php
/**
 * El rubro de ingresos, de donde salen la cuenta presupuestal, la fuente y la
 * sección, escogido como en la modificación a la programación presupuestal; y,
 * si la cuenta tiene clasificador, su cuenta clasificadora
 * (ingreso_comun.js). Va dentro de una panel-formulario__rejilla.
 *
 * @var string $cuentaObligatoria  '' o la marca (*) de obligatorio
 */
?>
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objLinea.cuenta.code }"
                            role="button" tabindex="0" @click="abrirRubros()" @keyup.enter="abrirRubros()">
                            <span class="selector-catalogo__etiqueta">Rubro de ingresos<?= $cuentaObligatoria ?></span>
                            <span v-if="objLinea.cuenta.code" class="selector-catalogo__valor"><strong>{{ objLinea.cuenta.code }}{{ !isFuenteEnLista && objLinea.fuente.code ? '-' + objLinea.fuente.code : '' }}</strong>{{ objLinea.cuenta.name }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro con filtros</span>
                        </div>
                        <dl v-if="objLinea.cuenta.code" class="datos-rubro campo-ancho">
                            <div class="datos-rubro__completo"><dt>Cuenta presupuestal</dt><dd>{{ conNombre(objLinea.cuenta) }}</dd></div>
                            <template v-if="!isFuenteEnLista">
                                <div><dt>Fuente</dt><dd :title="objLinea.fuente.name">{{ conNombre(objLinea.fuente) || 'Sin fuente' }}</dd></div>
                                <div><dt>Sección presupuestal</dt><dd>{{ nombreSeccion(objLinea.seccion) || 'Sin sección' }}</dd></div>
                            </template>
                        </dl>
                        <div class="campo-ancho">
                            <button v-if="objLinea.cuenta.code" type="button" class="btn btn-white btn-sm me-1" title="Quitar el rubro elegido" @click="quitarRubro()">Quitar rubro</button>
                            <button type="button" class="btn btn-success btn-sm" title="El rubro no existe: crearlo en otra pestaña sin perder lo que lleva aquí; luego búsquelo de nuevo" @click="crearRubro()">Crear rubro</button>
                        </div>
                        <div v-if="objLinea.clasificador" class="form-control campo-ancho">
                            <label class="form-label" for="clasificadora">{{ objClasificadores[objLinea.clasificador] }}<span class="text-danger">*</span></label>
                            <div class="d-flex">
                                <input type="text" id="clasificadora" class="w-30 me-1 colordobleclik" title="Doble clic para buscar" placeholder="Código o doble clic" v-model="objLinea.clasificadora.code" @change="buscarClasificadora()" @dblclick="abrirModal('clasificadora')" autocomplete="off">
                                <input type="text" aria-label="Nombre de la cuenta clasificadora" :value="objLinea.clasificadora.name" :title="objLinea.clasificadora.name" disabled>
                            </div>
                        </div>
