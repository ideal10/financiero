<?php headerAdmin($data); ?>
    <input type="hidden" ref="tipoEgreso" value="1">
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
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/contabilidad/herramientas/reflejar/egreso-nomina/ver/'+data.id_egreso">
                    <td class="text-center">{{data.id_egreso}}</td>
                    <td class="text-center">{{data.id_orden}}</td>
                    <td>{{data.tercero}}</td>
                    <td>{{data.nombre}}</td>
                    <td>{{data.banco}}</td>
                    <td>{{data.cuentabanco}}</td>
                    <td >{{data.concepto}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-right">{{data.pago_format}}</td>
                    <td>
                        <div class="d-flex justify-center">
                            <button type="button"  @click="reflejar(data.id_egreso)" class="btn btn-sm btn-primary btn-primary-hover d-flex justify-between align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                    <path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z">
                                    </path>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
