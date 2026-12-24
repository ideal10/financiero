<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Buscar:</label>
                <input
                    type="search"
                    placeholder="Buscar Egreso o Concepto"
                    v-model="strBuscar"
                    @keyup.enter="getSearch(1, 'buscar')"
                >
            </div>
            <div class="form-control">
                <label class="form-label">Orden de pago:</label>
                <input
                    type="number"
                    placeholder="Buscar Orden de pago"
                    min="0"
                    v-model="strOrden"
                    @keyup.enter="getSearch(1, 'buscar')"
                >
            </div>
            <div class="form-control">
                <label class="form-label">Tercero:</label>
                <input
                    type="text"
                    placeholder="Buscar Tercero"
                    v-model="strTercero"
                    @keyup.enter="getSearch(1, 'buscar')"
                >
            </div>
            <div class="form-control">
                <label class="form-label">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial">
            </div>
            <div class="form-control">
                <label class="form-label">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label">Por estado:</label>
                <select class="text-center" v-model="strEstado" @change="getSearch(1, 'buscar')">
                    <option value="">Todo</option>
                    <option value="S" class="text-success">Activo</option>
                    <option value="R" class="text-danger">Reversado</option>
                    <option value="P" class="text-primary">Pagado</option>
                    <option value="N">Anulado</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Por página:</label>
                <select class="text-center" v-model="selectPorPagina" @change="getSearch(1, 'buscar')">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="250">250</option>
                    <option value="500">500</option>
                    <option value="1000">1000</option>
                    <option value="">Todo</option>
                </select>
            </div>
            <div class="form-control justify-between">
                <div></div>
                <button type="button" @click="getSearch(1, 'buscar')" class="btn btn-primary">Buscar</button>
            </div>
        </div>
        <h2 class="titulos m-0">Resultados: {{ intTotalResultados }}</h2>
    </div>
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Egreso</th>
                    <th>Vigencia</th>
                    <th>Orden Pago</th>
                    <th>Nombre</th>
                    <th>Concepto</th>
                    <th>Valor</th>
                    <th>Fecha</th>
                    <th>Forma de pago</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="data.id_egreso ?? index" @dblclick="view(data.id_egreso)">
                    <td class="text-center">{{data.id_egreso}}</td>
                    <td class="text-center">{{data.vigencia}}</td>
                    <td class="text-center">{{data.id_orden}}</td>
                    <td class="text-left">{{data.tercero}} - {{data.nombre}}</td>
                    <td class="text-left">{{data.concepto}}</td>
                    <td class="text-right">{{$formatNumber($parseDecimal(data.valorpago))}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-center">{{formatFormaPago(data)}}</td>
                    <td class="text-center">
                        <span
                            class="badge"
                            :class="[data.estado == 'S' ? 'badge-success' : data.estado == 'P' ? 'badge-primary' : 'badge-danger']"
                        >
                            {{ data.estado == 'S' ? 'Activo' : data.estado == 'N' ? 'Anulado' : data.estado == 'P' ? 'Pagado' : 'Reversado' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="pdf" size="sm" title="Exportar PDF" @click.stop="pdf(data.id_egreso)"></app-button>
                            <app-button btn="editar" @click.stop="view(data.id_egreso)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrData.length === 0 && !isLoading">
                    <td colspan="10" class="text-center fw-bold">No se encontraron resultados para tu búsqueda.</td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion", 'buscar'); ?>
<?php footerAdmin($data); ?>
