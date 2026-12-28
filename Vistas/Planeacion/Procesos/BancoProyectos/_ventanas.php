<?php
/**
 * Las ventanas del formulario: el programa y las fuentes de una meta. Van antes
 * de page-scroll-body.
 */
?>
    <div v-if="strModal === 'programas'" class="modal" style="display: flex;" role="dialog" aria-modal="true" aria-labelledby="tituloProgramas" @keydown.esc="strModal = ''">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloProgramas">Elegir programa</h5>
                    <button type="button" aria-label="Cerrar" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">Salen los programas que tienen un plan indicativo activo en {{ objPlan?.nombre }}.</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" autocomplete="off" placeholder="Código o nombre del programa o del sector" v-model="strBuscarModal">
                        </div>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th style="width: 1%">Programa</th><th>Nombre</th><th>Sector</th></tr></thead>
                            <tbody>
                                <tr v-for="programa in programasFiltrados" :key="programa.codigo" class="cursor-pointer" tabindex="0" @click="elegirPrograma(programa)" @keyup.enter="elegirPrograma(programa)">
                                    <td class="text-center">{{ programa.codigo }}</td>
                                    <td>{{ programa.nombre }}<div class="celda-secundaria">{{ programa.subprograma }} {{ programa.nombre_subprograma }}</div></td>
                                    <td>{{ programa.sector }} - {{ programa.nombre_sector }}</td>
                                </tr>
                                <tr v-if="!programasFiltrados.length"><td colspan="3" class="text-center">{{ strBuscarModal ? 'Ningún programa coincide.' : 'El plan de desarrollo no tiene planes indicativos activos. Créelos en Plan indicativo.' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="strModal === 'fuentes'" class="modal" style="display: flex;" role="dialog" aria-modal="true" aria-labelledby="tituloFuentes" @keydown.esc="strModal = ''">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloFuentes">{{ objRecurso ? 'Cambiar la fuente' : 'Agregar fuentes' }} · Meta {{ objMeta.codigo }}</h5>
                    <button type="button" aria-label="Cerrar" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">{{ objRecurso ? 'Elija la fuente nueva: se conservan el año, el medio de pago y los valores.' : 'Marque una o varias fuentes y oprima Agregar; los valores se escriben después. CSF es con situación de fondos y SSF, sin situación de fondos.' }}</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" autocomplete="off" placeholder="Código o nombre de la fuente" v-model="strBuscarModal">
                        </div>
                        <template v-if="!objRecurso">
                            <div class="form-control campo-sm">
                                <label class="form-label" for="vigenciaModal">Año</label>
                                <select id="vigenciaModal" v-model="strVigencia"><option v-for="anio in anios" :key="anio" :value="anio">{{ anio }}</option></select>
                            </div>
                            <div class="form-control campo-md">
                                <span class="form-label">Medio de pago</span>
                                <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                                    <button v-for="medio in ['CSF', 'SSF']" :key="medio" type="button" role="radio" :aria-checked="strMedioPago === medio" :class="{ 'segmentado--activo': strMedioPago === medio }" @click="strMedioPago = medio">{{ medio }}</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="resumen-busqueda"><span>Fuentes: <strong>{{ fuentesFiltradas.length }}</strong> de {{ arrFuentes.length }}</span></div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th v-if="!objRecurso" style="width: 1%">Agregar</th><th style="width: 1%">Código</th><th>Nombre</th></tr></thead>
                            <tbody>
                                <tr v-for="fuente in fuentesFiltradas" :key="fuente.codigo" :class="{ 'cursor-pointer': !yaTiene(fuente), 'fila-agregada': yaTiene(fuente), 'fila-seleccionada': arrMarcadas.includes(fuente.codigo) }" @click="marcarFuente(fuente)">
                                    <td v-if="!objRecurso" class="text-center"><input type="checkbox" :checked="yaTiene(fuente) || arrMarcadas.includes(fuente.codigo)" :disabled="yaTiene(fuente)" :aria-label="'Marcar la fuente ' + fuente.codigo" @click.stop="marcarFuente(fuente)"></td>
                                    <td class="text-nowrap">{{ fuente.codigo }}</td>
                                    <td>{{ fuente.nombre }}<div v-if="yaTiene(fuente)" class="celda-secundaria">La meta ya la tiene con ese año y medio de pago</div></td>
                                </tr>
                                <tr v-if="!fuentesFiltradas.length"><td :colspan="objRecurso ? 2 : 3" class="text-center">Ninguna fuente coincide.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-if="!objRecurso" class="modal-footer align-items-center gap-2">
                    <span role="status">{{ arrMarcadas.length === 0 ? 'Ninguna fuente marcada' : arrMarcadas.length === 1 ? '1 marcada' : arrMarcadas.length + ' marcadas' }}</span>
                    <button type="button" class="btn btn-white" @click="strModal = ''">Cancelar</button>
                    <button type="button" class="btn btn-primary" :disabled="!arrMarcadas.length" @click="agregarFuentes()">Agregar</button>
                </div>
            </div>
        </div>
    </div>
