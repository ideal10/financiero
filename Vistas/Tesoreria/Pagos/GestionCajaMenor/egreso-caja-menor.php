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
                <label class="form-label">Numero:</label>
                <input type="text" v-model="filtroNumeroAcuerdo">
            </div>
            <div class="form-control">
                <label class="form-label">Nombre :</label>
                <input type="text" v-model="filtroDetalleAcuerdo">
                
            </div>
            <div class="form-control">
                <label class="form-label">Tipo:</label>
                <select >
                    <option value="">Todo</option>
                    <option>Reintegro</option>
                    <option >Apertura</option>
                </select>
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
                    <th style="width: 10%;">Egreso</th>
                    <th style="width: 10%;">Fecha</th>
                    <th style="width: 10%;">RP</th>
                    <th style="width: 10%;">Tipo</th>
                    <th style="width: 10%;">Nombre</th>
                    <th style="width: 20%;">Descripcion</th>
                    <th style="width: 20%;">Valor</th>
                    <th style="width: 10%;">Estado</th>
                    <th style="width: 10%;">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="viewEdit(data.id_acuerdo)">
                    <td class="text-center">{{data.consecutivo}}</td>
                    <td class="text-left">{{data.detalle_acuerdo}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td style="text-align: right;">{{$formatNumber(data.valor)}}</td>
                    <td class="text-center">
                        <span class="badge" :class="data.estado == 'S' ? 'badge-success' : 'badge-danger'">
                            {{data.estado == "S" ? "Activo" : "Anulado"}}
                        </span>
                    </td>
                    
                    <td>                         
                        <?php if (true) { ?>
                            <div class="d-flex align-items-center" style="justify-content: center;" v-if="data.estado == 'S'">
                                <boton btn="editar" @click="getDatos(data.id_acuerdo)"></boton>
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