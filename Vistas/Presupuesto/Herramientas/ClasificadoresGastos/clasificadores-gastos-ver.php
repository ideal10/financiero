<?php 
    headerAdmin($data);
?>

<div class="w-100">
        <div class="d-flex w-25 ">
            <div class="form-control">
                <label class="form-label">No. Clasificador<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text" style="text-align:center;"  v-model="intConsecutivo" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div>
                
            </div>
        </div>
    <div class="d-flex">
        <div style="display: none;" class="form-control">
            <label class="form-label">Fecha:</label>
            <input type="date" v-model="strFecha">
        </div>

        <div class="d-flex w-60">
            <div class="form-control">
                <h2>Buscar rubro</h2>

                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="text" placeholder="Buscar rubro" v-model="strBuscar" @input="onSearchRubro">
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1, 'rubro_gasto')">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Tipo:</label>
                        <select v-model="selectTipoCuenta" @change="getSearch(1,'rubro_gasto')">
                            <option value="">Todo</option>
                            <option value="funcionamiento">Funcionamiento</option>
                            <option value="deuda">Servicio a la deuda</option>
                            <option value="inversion">Inversión</option>
                        </select>
                    </div>
                </div>

                <table class="table table-hover fw-normal">
                    <thead>
                        <tr>
                            <th style="width: 30%;">Rubro</th>
                            <th>Nombre</th>
                        </tr>
                    </thead>

                    <tbody v-if="arrData.length > 0">
                        <tr v-for="(rubro, index) in arrData":key="index"@click="seleccionarRubro(rubro)" :class="{ 'table-primary': rubroSeleccionado(rubro) }" style="cursor: pointer;">
                            <td>{{ [rubro.subprograma,rubro.codigo, rubro.bpin, rubro.meta, rubro.fuente, rubro.dependencia, rubro.vigencia, rubro.medio_pago].filter(Boolean).join(' - ') }}</td>
                            <td>{{ [rubro.nombre, rubro.nombre_meta,rubro.nombre_fuente, rubro.nombre_dependencia, rubro.nombre_vigencia].filter(Boolean).join(' - ') }} </td>           
                        </tr>
                    </tbody>

                    <tbody v-else>
                        <tr>
                            <td colspan="2" class="text-center">
                                No hay rubros para mostrar
                            </td>
                        </tr>
                    </tbody>
                </table>
                <?php getComponent("paginacion",'rubro_gasto');?>
            </div>
        </div>

        <div class="d-flex w-40">
            <div class="form-control">
                <h2>Editar clasificador</h2>
                <div class="d-flex">
                    <input type="text" v-model="txtNombre" class="form-control" placeholder="Nombre de clasificador">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
                </div>

                <table class="table table-hover fw-normal">
                    <thead>
                        <tr>
                            <th colspan="2" class="text-center">
                                Rubros seleccionados
                            </th>
                        </tr>
                        <tr>
                            <th style="width: 30%;">Rubro</th>
                            <th>Nombre</th>
                        </tr>
                    </thead>

                    <tbody v-if="arrCuentasSeleccionadas.length > 0">
                        <tr v-for="(cuenta, index) in arrCuentasSeleccionadas" :key="index">
                            <td>{{ cuenta.codigo }}</td>
                            <td>{{ cuenta.nombre }}</td>
                        </tr>
                    </tbody>

                    <tbody v-else>
                        <tr>
                            <td colspan="2" class="text-center">
                                No hay rubros seleccionados
                            </td>
                        </tr>
                    </tbody>
                </table>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li></ul>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>