<?php 
    headerAdmin($data); 
?>
<div class="w-100">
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
                <label class="form-label">No. Rubro:</label>
                <input type="text" v-model="filtroRubro">
            </div>
            <div class="form-control">
                <label class="form-label">Concepto :</label>
                <input type="text" v-model="filtroConcepto">
                
            </div>
            <div class="form-control">
                <label class="form-label">Estados:</label>
                <select v-model="strEstado">
                    <option value="">Todo</option>
                    <option value="S" class="text-success fw-bold">Activo</option>
                    <option value="N" class="text-danger fw-bold">Anulado</option>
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
        
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>No Rubro</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="viewEdit(data.id_rubro)">
                    <td class="text-center">{{data.id_rubro}}</td>
                    <td class="text-left">{{data.concepto}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td style="text-align: right;">{{$formatNumber(data.total)}}</td>
                    <td class="text-center">
                        <span class="badge" :class="data.estado == 'S' ? 'badge-success' : 'badge-danger'">
                            {{data.estado == "S" ? "Activo" : "Anulado"}}
                        </span>
                    </td>
                    
                    <td>
                        <?php  if(checkPermiso("d","presupuesto/herramientas/reversion-rubros/buscar")){ ?>
                            <div class="d-flex justify-center" v-if="data.estado == 'S'">
                                <button type="button" @click="anular(data)" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                                </button>
                            </div>
                        <?php } ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>    
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>