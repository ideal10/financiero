<?php
/**
 * La ventana para escoger qué se paga: una retención o un ingreso de terceros.
 * Va antes de page-scroll-body.
 */
?>
    <div v-if="isModalConceptos" class="modal" style="display: flex;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Retenciones e ingresos de terceros</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalConceptos = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-md">
                            <span class="form-label">Tipo</span>
                            <div class="segmentado" role="radiogroup" aria-label="Tipo">
                                <button v-for="(nombre, tipo) in { '': 'Todos', R: 'Retenciones', I: 'Ingresos' }" :key="tipo" type="button" role="radio" :aria-checked="strTipoConcepto === tipo" :class="{ 'segmentado--activo': strTipoConcepto === tipo }" @click="strTipoConcepto = tipo">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-xl">
                            <label class="form-label" for="conceptoTexto">Buscar</label>
                            <input type="search" id="conceptoTexto" ref="buscarConcepto" placeholder="Código o nombre" v-model="strBuscarConcepto" @keyup.enter="conceptosFiltrados.length === 1 && elegirConcepto(conceptosFiltrados[0])">
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ conceptosFiltrados.length }}</strong> · clic en una fila para escogerla</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Tipo</th>
                                    <th style="width: 1%">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="concepto in conceptosFiltrados" :key="concepto.kind + concepto.code" class="cursor-pointer" :class="{ 'fila-seleccionada': concepto === objConcepto }" title="Clic para escogerla" @click="elegirConcepto(concepto)">
                                    <td>{{ nombreTipo(concepto.kind) }}</td>
                                    <td class="text-center fw-bold">{{ concepto.code }}</td>
                                    <td>{{ concepto.name }}</td>
                                </tr>
                                <tr v-if="!conceptosFiltrados.length">
                                    <td colspan="3" class="text-center">No hay retenciones ni ingresos de terceros activos que coincidan con la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
