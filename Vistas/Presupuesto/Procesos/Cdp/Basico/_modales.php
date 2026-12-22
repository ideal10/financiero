    <div v-show="blnModalRubros" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rubros de {{ esInversion ? 'inversión' : 'gastos' }} · vigencia {{ vigenciaRubro() }}</h5>
                    <button type="button" @click="blnModalRubros = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label">Buscar:</label>
                            <input ref="buscarRubro" type="search" :placeholder="esInversion ? 'Inicio del BPIN, del proyecto o de la fuente' : 'Inicio del código, del nombre o de la fuente'" v-model="strBuscarRubro" @input="buscarRubrosConPausa()" @keyup.enter="buscarRubros(1)" @search="buscarRubros(1)">
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Dependencia:</label>
                            <select v-model="objFiltrosRubro.dependencia" @change="buscarRubros(1)">
                                <option value="">Todas</option>
                                <option v-for="d in objOpcionesRubro.dependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label">Vigencia del gasto:</label>
                            <select v-model="objFiltrosRubro.vigencia_gasto" @change="buscarRubros(1)">
                                <option value="">Todas</option>
                                <option v-for="v in objOpcionesRubro.vigencias" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-sm">
                            <label class="form-label">Medio de pago:</label>
                            <select v-model="objFiltrosRubro.medio_pago" @change="buscarRubros(1)">
                                <option value="">Todos</option>
                                <option value="CSF">CSF</option>
                                <option value="SSF">SSF</option>
                            </select>
                        </div>
                    </div>
                    <div v-if="esInversion" class="formulario-fila">
                        <div class="form-control campo-lg">
                            <label class="form-label">Sector:</label>
                            <select v-model="objFiltrosRubro.sector" @change="objFiltrosRubro.programa = objFiltrosRubro.producto = ''; buscarRubros(1)">
                                <option value="">Todos</option>
                                <option v-for="s in objOpcionesRubro.sectores" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Programa:</label>
                            <select v-model="objFiltrosRubro.programa" @change="objFiltrosRubro.producto = ''; buscarRubros(1)">
                                <option value="">Todos</option>
                                <option v-for="p in programasRubro" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Producto:</label>
                            <select v-model="objFiltrosRubro.producto" @change="buscarRubros(1)">
                                <option value="">Todos</option>
                                <option v-for="p in productosRubro" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalRubros }}</strong> · clic en una fila para escoger el rubro</span>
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
                                <tr v-for="(rubro, i) in arrRubros" :key="i" class="cursor-pointer" :class="{ 'fila-seleccionada': esRubroElegido(rubro), 'fila-agregada': yaAgregado(rubro) }"
                                    :title="yaAgregado(rubro) ? 'Ya está en el detalle: lo que agregue sale del mismo saldo' : 'Clic para escoger el rubro'" @click="elegirRubro(rubro)">
                                    <td>
                                        <div class="fw-bold">{{ rubro.rubro }}
                                            <span v-if="esRubroElegido(rubro)" class="badge badge-success">Elegido</span>
                                            <span v-else-if="yaAgregado(rubro)" class="badge badge-warning">Ya agregado</span>
                                        </div>
                                        <div class="celda-secundaria">{{ rubro.nombre }}</div>
                                        <div v-if="rubro.program" class="celda-secundaria">Indicador {{ rubro.program }} - {{ rubro.nombre_indicador }}</div>
                                    </td>
                                    <td>{{ rubro.source }}<div class="celda-secundaria">{{ rubro.nombre_fuente }}</div></td>
                                    <td class="text-center" :title="rubro.nombre_dependencia">{{ rubro.budget_section }}</td>
                                    <td class="text-center" :title="rubro.nombre_vigencia">{{ rubro.expense_validity }}</td>
                                    <td class="text-center">{{ rubro.payment_method }}</td>
                                    <td class="text-right text-nowrap" :class="{ 'text-danger': rubro.saldo <= 0 }">${{ $formatNumber(rubro.saldo) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isBuscandoRubro" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="!arrRubros.length" class="text-center fw-normal">No hay rubros con presupuesto en la vigencia que coincidan con la búsqueda.</p>
                    </div>
                    <div v-if="intPaginasRubros > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaRubros }} de {{ intPaginasRubros }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaRubros > 1" @click="buscarRubros(intPaginaRubros - 1)">&lt;</li>
                            <li class="active">{{ intPaginaRubros }}</li>
                            <li v-show="intPaginaRubros < intPaginasRubros" @click="buscarRubros(intPaginaRubros + 1)">&gt;</li>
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
                    <h5 class="modal-title">{{ titulosModal[strModal] }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'fuente' && strModal != 'programatico'" class="form-control">
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Código</th>
                                    <th>Nombre</th>
                                    <th v-if="strModal == 'cuenta'" style="width: 1%;">Tipo</th>
                                    <th v-if="strModal == 'cdp'" class="text-nowrap" style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, index) in arrModal" :key="index" class="cursor-pointer" :class="{ 'fw-bold': item.type == 'A' }" @dblclick="elegirModal(item)">
                                    <td>{{ item.code }}</td>
                                    <td>{{ item.name }}</td>
                                    <td v-if="strModal == 'cuenta'" class="text-center">{{ item.type }}</td>
                                    <td v-if="strModal == 'cdp'" class="text-right text-nowrap">${{ $formatNumber(item.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="isModalCpc" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strClasificadorCpc == '2' ? 'Bienes transportables' : 'Servicios' }}</h5>
                    <button type="button" @click="isModalCpc = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Buscar producto: código o nombre" v-model="strBuscarCpc" @keyup.enter="buscarCpc()" @search="buscarCpc()">
                    </div>
                    <div v-if="arrRutaCpc.length" class="d-flex flex-wrap align-items-center mb-2">
                        <button type="button" class="btn btn-sm btn-white me-1" @click="abrirNivelCpc(null)">Inicio</button>
                        <button v-for="(nodo, index) in arrRutaCpc" :key="nodo.code" type="button" class="btn btn-sm btn-white me-1" @click="abrirNivelCpc(index)">{{ nodo.code }}</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 15%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="nodo in arrCpc" :key="nodo.code" class="cursor-pointer" :class="{ 'fw-bold': !nodo.selectable }" @dblclick="elegirCpc(nodo)">
                                    <td>{{ nodo.code }}</td>
                                    <td>{{ nodo.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrCpc.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
