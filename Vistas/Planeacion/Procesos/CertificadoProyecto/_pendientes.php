<?php
/**
 * La lista de Crear: las solicitudes pendientes y sin vencer, primero la que
 * vence antes, con aviso de las que no tienen presupuesto suficiente.
 */
?>
        <section class="tareas-lista" aria-label="Solicitudes pendientes de certificar">
            <div class="tareas-lista__estado">
                <div class="form-control p-0">
                    <label class="form-label" for="buscarPendiente">Solicitudes pendientes ({{ intPendientes }})</label>
                    <input type="search" id="buscarPendiente" placeholder="Número, objeto o área" v-model="strBuscar" @input="buscarConPausa()" @keyup.enter="buscarPendientes()">
                </div>
            </div>
            <div class="tareas-lista__cuerpo" :aria-busy="isBuscando">
                <div v-for="grupo in grupos" :key="grupo.codigo">
                    <h3 class="tareas-lista__grupo" :class="'tareas-lista__grupo--' + grupo.codigo">{{ grupo.titulo }} <span>{{ grupo.filas.length }}</span></h3>
                    <ul>
                        <li v-for="fila in grupo.filas" :key="fila.number">
                            <button type="button" class="tareas-fila" :class="['tareas-fila--' + colorPendiente(fila), { 'tareas-fila--activa': fila.number === objSolicitud?.id }]" :aria-current="fila.number === objSolicitud?.id" @click="abrirPendiente(fila.number)">
                                <span class="tareas-fila__titulo">{{ fila.number }} · {{ fila.concept || 'Sin objeto' }}</span>
                                <span class="tareas-fila__persona">{{ fila.area || 'Sin área' }}</span>
                                <span class="tareas-fila__datos">
                                    <strong>{{ dinero(fila.value) }}</strong>
                                    <span v-if="!fila.covered" class="text-danger" title="El presupuesto que queda no alcanza para certificarla">No alcanza</span>
                                    <span>{{ textoVencimiento(fila) }}</span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
                <div v-if="!arrPendientes.length" class="panel-formulario__vacio">
                    <span v-if="isBuscando">Cargando…</span>
                    <strong v-else-if="strErrorPendientes" class="text-danger">{{ strErrorPendientes }}</strong>
                    <template v-else>
                        <strong>{{ strBuscar.trim() ? 'Ninguna solicitud coincide' : 'No hay solicitudes pendientes' }}</strong>
                        <span v-if="!strBuscar.trim()">Aquí aparecen las que estén sin certificar y sin vencer.</span>
                    </template>
                </div>
            </div>
            <div v-if="intPaginas > 1" class="tareas-lista__paginas">
                <button v-if="intPagina > 1" type="button" class="btn btn-sm btn-primary" @click="buscarPendientes(intPagina - 1)">Anterior</button>
                <span>Página {{ intPagina }} de {{ intPaginas }}</span>
                <button v-if="intPagina < intPaginas" type="button" class="btn btn-sm btn-primary" @click="buscarPendientes(intPagina + 1)">Siguiente</button>
            </div>
        </section>
