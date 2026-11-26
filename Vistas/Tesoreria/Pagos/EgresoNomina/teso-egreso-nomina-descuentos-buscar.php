<?php headerAdmin($data); ?>
    <input type="hidden" ref="tipoEgreso" value="3">
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label " for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial" >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Código:</label>
                <input type="text" v-model="strCodigo">
            </div>
            <div class="form-control">
                <label class="form-label" for="">CC/NIT:</label>
                <input type="text" v-model="strTercero">
            </div>
            <div class="form-control">
                <label class="form-label">Nomina:</label>
                <input type="search" v-model="strBuscar">
            </div>
            <div class="form-control">
                <label class="form-label">Estados:</label>
                <select v-model="strEstado">
                    <option value="">Todo</option>
                    <option v-for="(data,index) in arrEstados" :value="data.estado.caracter" :class="data.estado.texto_color">{{data.estado.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Por página:</label>
                <select v-model="selectPorPagina">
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
                <button type="button" @click="getSearch(1)" class="btn btn-primary">Buscar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nómina aprobada</th>
                    <th>CC/NIT</th>
                    <th>Nombre</th>
                    <th>Banco</th>
                    <th>Cuenta</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/tesoreria/pagos/nomina/descuentos/ver/3/'+data.id_egreso">
                    <td class="text-center">{{data.id_egreso}}</td>
                    <td class="text-center">{{data.id_orden}}</td>
                    <td>{{data.tercero}}</td>
                    <td>{{data.nombre}}</td>
                    <td>{{data.banco}}</td>
                    <td>{{data.cuentabanco}}</td>
                    <td >{{data.concepto}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-right">{{data.total_format}}</td>
                    <td class="text-center">
                        <span class="badge" :class="data.estado.clase">{{data.estado.nombre}}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
