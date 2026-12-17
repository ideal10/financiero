<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Buscar:</label>
                <input
                    type="search"
                    placeholder="Buscar por tercero o detalle"
                    v-model="strBuscar"
                    @keyup.enter="getSearch(1, 'buscar')"
                >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Numero RP:</label>
                <input
                    type="number"
                    placeholder="Buscar Numero RP"
                    min="0"
                    v-model="strRp"
                    @keyup.enter="getSearch(1, 'buscar')"
                >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Tercero:</label>
                <input
                    type="text"
                    placeholder="Buscar Tercero"
                    v-model="strTercero"
                    @keyup.enter="getSearch(1, 'buscar')"
                >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Por estado:</label>
                <select class="text-center" v-model="strEstado" @change="getSearch(1, 'buscar')">
                    <option value="">Todo</option>
                    <option value="S" class="text-success">Activo</option>
                    <option value="R" class="text-danger">Reversado</option>
                    <option value="P" class="text-primary">Pagado</option>
                    <option value="N">Anulado</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Por página:</label>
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
                    <th>Obligación</th>
                    <th>Vigencia</th>
                    <th>Numero RP</th>
                    <th>Nombre</th>
                    <th>Detalle</th>
                    <th>Valor</th>
                    <th>Saldo pendiente</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="data.id_orden ?? index" @dblclick="view(data.id_orden)">
                    <td class="text-center">{{data.id_orden}}</td>
                    <td class="text-center">{{data.vigencia}}</td>
                    <td class="text-center">{{data.id_rp}}</td>
                    <td class="text-left">{{data.tercero}} - {{data.nombre}}</td>
                    <td class="text-left">{{data.conceptorden}}</td>
                    <td class="text-right">{{$formatNumber($parseDecimal(data.valorpagar))}}</td>
                    <td class="text-right fw-bold">{{$formatNumber($parseDecimal(data.saldo_pendiente))}}</td>
                    <td class="text-center">{{data.fecha}}</td>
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
                            <app-button btn="pdf" size="sm" title="Exportar PDF" @click.stop="pdf(data.id_orden)"></app-button>
                            <app-button btn="editar" @click="view(data.id_orden)"></app-button>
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
