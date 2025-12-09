<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Ruta <span class="text-danger fw-bolder">*</span></label>
            <select v-model="intRutaId">
                <option value="">Seleccione</option>
                <option v-for="item in arrRutas" :value="item.id">{{ item.nombre }}</option>
            </select>
        </div> 
        
        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="generaRuta">Genera ruta</button>
        </div>

        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="descargarPlantilla">Descargar plantilla</button>
        </div>

        <div class="form-control justify-between">
            <label class="form-label" for=""></label>
            <input type="file" id="inputFileElementId" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" @change="capturarPlantilla">
        </div>

        <div class="form-control justify-between w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="carguePlantilla">Cargar plantilla</button>    
        </div>
    </div>      
    
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código usuario</th>
                    <th>Nombre</th>
                    <th>Dirección</th>
                    <th>Secuencia</th>
                    <th>Número medidor</th>
                    <th>Lectura anterior</th>
                    <th>Consumo anterior</th>
                    <th>Lectura actual</th>
                    <th>Consumo actual</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrUsuarios" :key="index">
                    <td class="text-center">{{ item.cod_usuario }}</td>
                    <td>{{ item.nombre }}</td>
                    <td>{{ item.direccion }}</td>
                    <td class="text-center">{{ item.codigo_ruta }}</td>
                    <td>{{ item.numero_medidor }}</td>
                    <td class="text-center">{{ item.lectura_anterior }}</td>
                    <td class="text-center">{{ item.consumo_anterior }}</td>
                    <td>
                        <div class="form-control">
                            <input type="number" class="text-center" v-model="item.lectura_actual" @change="calculaConsumo(index)">
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.lectura_actual" :key="index">{{data}}</li></ul>
                        </div>
                    </td>
                    <td>
                        <div class="form-control">
                            <input type="number" class="text-center" v-model="item.consumo_actual" @change="validaConsumo(index)">
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.consumo_actual" :key="index">{{data}}</li></ul>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>