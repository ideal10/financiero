<?php headerAdmin($data); ?>
    <div class="table-responsive overflow-auto" style="height:50vh">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Vigencia</th>
                                <th>Tipo</th>
                                <th>Tipo de vehiculos</th>
                                <th>Porcentaje</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/TransTarifasLegales/ver/'+data.id">
                                <td class="text-center">{{data.id}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-center">{{data.vigencia}}</td>
                                <td>{{data.nombre_tipo}}</td>
                                <td>{{data.vehiculos}}</td>
                                <td class="text-center">{{data.tipo == 1 ? data.porcentaje+"%" : ""}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
