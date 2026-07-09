<?php headerAdmin($data); ?>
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
                <label class="form-label">Concepto:</label>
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
                    <th>Tercero</th>
                    <th>Banco</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.id)">
                    <td class="text-center">{{data.id}}</td>
                    <td>{{data.tercero.cedulanit+"-"+data.tercero.nombre}}</td>
                    <td>{{data.banco.cuenta_banco+"-"+data.banco.nombre}}</td>
                    <td >{{data.concepto}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-right">{{$formatNumber(data.valor)}}</td>
                    <td class="text-center">
                        <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
                            {{ data.estado == 'S' ? 'Activo' : 'Anulado'}}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex justify-center gap-2">
                            <app-button v-if="data.estado == 'S'" btn="pdf" @click="pdf(data.id)"></app-button>
                            <app-button btn="editar" @click="view(data.id)"></app-button>
                            <?php if(checkPermiso("d")){?> <app-button v-if="data.estado == 'S'" btn="eliminar" @click="del(data.id)"></app-button> <?php }?>
                        </div> 
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
