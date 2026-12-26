<?php
/**
 * La ventana para escoger qué se paga: se marcan varios. Una retención que se
 * reparte entre destinos sale una vez por cada uno. Va antes de
 * page-scroll-body.
 */
?>
    <div v-if="isModalConceptos" class="modal" style="display: flex;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Retenciones e ingresos por pagar</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalConceptos = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-lg">
                            <span class="form-label">Tipo</span>
                            <div class="segmentado" role="radiogroup" aria-label="Tipo">
                                <button v-for="(nombre, tipo) in { '': 'Todos', R: 'Retenciones', I: 'Ingresos' }" :key="tipo" type="button" role="radio" :aria-checked="strTipoConcepto === tipo" :class="{ 'segmentado--activo': strTipoConcepto === tipo }" @click="strTipoConcepto = tipo">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-lg">
                            <span class="form-label">Mostrar</span>
                            <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                                <button type="button" role="radio" :aria-checked="isSoloTerceros" :class="{ 'segmentado--activo': isSoloTerceros }" @click="isSoloTerceros = true">De terceros</button>
                                <button type="button" role="radio" :aria-checked="!isSoloTerceros" :class="{ 'segmentado--activo': !isSoloTerceros }" @click="isSoloTerceros = false">Todos</button>
                            </div>
                        </div>
                    </div>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <span class="form-label">Destino</span>
                            <div class="segmentado" role="radiogroup" aria-label="Destino">
                                <button v-for="[destino, nombre] in [['', 'Todos'], ['M', 'Municipal'], ['D', 'Departamental'], ['N', 'Nacional'], ['otro', 'Otro']]" :key="destino" type="button" role="radio" :aria-checked="strDestino === destino" :class="{ 'segmentado--activo': strDestino === destino }" @click="strDestino = destino">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-xl">
                            <label class="form-label" for="conceptoTexto">Buscar</label>
                            <input type="search" id="conceptoTexto" ref="buscarConcepto" placeholder="Código o nombre" v-model="strBuscarConcepto">
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ conceptosFiltrados.length }}</strong> · Elegidos: <strong>{{ arrElegidos.length }}</strong> · clic en una fila para agregarla o quitarla</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%"></th>
                                    <th style="width: 1%">Tipo</th>
                                    <th style="width: 1%">Código</th>
                                    <th>Nombre</th>
                                    <th style="width: 1%">Destino</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="concepto in conceptosFiltrados" :key="clave(concepto)" class="cursor-pointer" :class="{ 'fila-seleccionada': isElegido(concepto) }" @click="alternarConcepto(concepto)">
                                    <td class="text-center"><input type="checkbox" :checked="isElegido(concepto)" :aria-label="'Pagar ' + concepto.name" @click.stop="alternarConcepto(concepto)"></td>
                                    <td>{{ nombreTipo(concepto.kind) }}</td>
                                    <td class="text-center fw-bold">{{ concepto.code }}</td>
                                    <td>{{ concepto.name }}</td>
                                    <td>{{ nombreDestino(clasificacion(concepto)) || "Otro" }}</td>
                                </tr>
                                <tr v-if="!conceptosFiltrados.length">
                                    <td colspan="5" class="text-center">No hay retenciones ni ingresos activos que coincidan con los filtros.<template v-if="isSoloTerceros"> Para ver también los propios, elija Todos en Mostrar.</template></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" @click="isModalConceptos = false">Listo</button>
                </div>
            </div>
        </div>
    </div>
