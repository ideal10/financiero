<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label" for="">Tipo de descuento:</label>
                <select v-model="selectDescuento">
                    <option value="">Seleccione</option>
                    <option value="">Todo</option>
                    <option value="1">Por pronto pago</option>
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
            <div class="form-control justify-between w-25">
                <div></div>
                <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive overflow-auto" style="height:50vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Tipo</th>
                    <th>Fecha límite</th>
                    <th>Porcentaje</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/TransDescuentos/ver/'+data.id">
                    <td class="text-center">{{data.id}}</td>
                    <td class="text-center">{{data.tipo}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-center">{{data.porcentaje}}%</td>
                    <td class="text-center">
                        <div>
                            <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']"class="badge">{{ data.estado=="S" ? "Activo" : "Inactivo"}}</span>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center justify-center ">
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                <span></span>
                            </label>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
