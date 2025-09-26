<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label " for="">Buscar:</label>
                <input type="text" v-model="txtSearch" @keyup="arrayFilter()" placeholder="Buscar por código o nombre">
            </div>
        </div>
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Tipo movimiento</th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Tipo comprobante</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-show="arrData.length == 0">
                    <td colspan="5">
                        <div style="text-align: center; font-size:large" class="h4 text-center">
                            No hay tipos de movimientos creados
                        </div>
                    </td>
                </tr>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/parametrizacion/almacen/tipo-movimiento/ver/'+data.id">
                    <td class="text-center">{{ data.nombre_movimiento }}</td>
                    <td class="text-center">{{ data.codigo }}</td>
                    <td>{{ data.nombre }}</td>
                    <td>{{ data.tipo_comp }} - {{ data.nombre_comprobante }}</td>
                    <td>
                        <div class="d-flex justify-center">
                            <button type="button" @click="delate(data)" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>