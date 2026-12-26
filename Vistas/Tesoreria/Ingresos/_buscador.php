<?php
/**
 * Las ventanas de búsqueda de los ingresos (ingreso_comun.js): la de rubros de
 * ingresos, igual a la de la modificación a la programación presupuestal, y la
 * de cuentas clasificadoras. Van antes de page-scroll-body.
 */
?>
    <div v-show="isModalRubro" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strRubroDestino === 'lista' ? 'Agregar la fuente de un rubro de ingresos' : 'Rubros de ingresos' }}</h5>
                    <button type="button" @click="isModalRubro = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="buscarRubro">Buscar:</label>
                            <input ref="buscarRubro" id="buscarRubro" type="search" placeholder="Rubro completo o una parte, nombre o fuente" v-model="strBuscarRubro" @input="buscarRubrosAlEscribir()">
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label" for="rubroDependencia">Dependencia:</label>
                            <select id="rubroDependencia" v-model="objFiltrosRubro.dependencia" @change="buscarRubros()">
                                <option value="">Todas</option>
                                <option v-for="d in objOpcionesRubro.dependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="rubroVigencia">Vigencia del gasto:</label>
                            <select id="rubroVigencia" v-model="objFiltrosRubro.vigencia_gasto" @change="buscarRubros()">
                                <option value="">Todas</option>
                                <option v-for="v in objOpcionesRubro.vigencias" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-sm">
                            <label class="form-label" for="rubroMedio">Medio de pago:</label>
                            <select id="rubroMedio" v-model="objFiltrosRubro.medio_pago" @change="buscarRubros()">
                                <option value="">Todos</option>
                                <option value="CSF">CSF</option>
                                <option value="SSF">SSF</option>
                            </select>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalRubro }}</strong> · clic en una fila para escoger el rubro</span>
                        <button v-if="hayFiltrosRubro" type="button" class="btn btn-primary btn-sm" @click="limpiarFiltrosRubro()">Limpiar filtros</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%;">Dep.</th>
                                    <th style="width: 1%;">Vig.</th>
                                    <th style="width: 1%;">Medio</th>
                                    <th style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(rubro, i) in arrRubros" :key="i" class="cursor-pointer" :class="{ 'fila-seleccionada': esRubroElegido(rubro) }" title="Clic para escoger el rubro" @click="elegirRubro(rubro)">
                                    <td>
                                        <div class="fw-bold">{{ rubro.rubro }} <span v-if="esRubroElegido(rubro)" class="badge badge-success">Elegido</span></div>
                                        <div class="celda-secundaria">{{ rubro.nombre }}</div>
                                    </td>
                                    <td>{{ rubro.fuente }}<div class="celda-secundaria">{{ rubro.nombre_fuente }}</div></td>
                                    <td class="text-center" :title="rubro.nombre_dependencia">{{ rubro.dependencia }}</td>
                                    <td class="text-center" :title="rubro.nombre_vigencia">{{ rubro.vigencia_gasto }}</td>
                                    <td class="text-center">{{ rubro.medio_pago }}</td>
                                    <td class="text-right text-nowrap">${{ dinero(rubro.saldo) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isBuscandoRubro" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="!arrRubros.length" class="text-center fw-normal">
                            No hay coincidencias en la búsqueda. Si el rubro no existe, hay que agregarlo:
                            <button type="button" class="btn btn-success btn-sm" @click="crearRubro()">Crear rubro</button>
                        </p>
                    </div>
                    <div v-if="intPaginasRubro > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaRubro }} de {{ intPaginasRubro }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaRubro > 1" @click="buscarRubros(intPaginaRubro - 1)">&lt;</li>
                            <li class="active">{{ intPaginaRubro }}</li>
                            <li v-show="intPaginaRubro < intPaginasRubro" @click="buscarRubros(intPaginaRubro + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Código o nombre" aria-label="Código o nombre" v-model="strBuscarModal" @input="buscarModalAlEscribir()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in arrModal" :key="item.code" class="cursor-pointer" title="Clic para escoger" @click="elegirModal(item)">
                                    <td>{{ item.code }}</td>
                                    <td>{{ item.name }}</td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="2" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay coincidencias en la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="arrModal.length >= <?= \Modules\Tesoreria\OtrosTributos\IngresoCatalog::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran los primeros resultados; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
