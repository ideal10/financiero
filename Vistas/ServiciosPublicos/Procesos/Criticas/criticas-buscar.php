<?php headerAdmin($data);?>
<div>
    <div class="d-flex w-25">
        <div class="form-control">
            <label class="form-label m-0" for="">Tipo critica <span class="text-danger fw-bolder">*</span></label>
            <select v-model="tipoCriticaSeleccion">
                <option value="">Seleccione</option>
                <option value="1">Consumo negativo</option>
                <option value="2">Consumo elevado (suntuario)</option>
            </select>
        </div> 

        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getCriticas">Genera criticas</button>
        </div>
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código usuario</th>
                    <th>Nombre</th>
                    <th>Ruta</th>
                    <th>Dirección</th>
                    <th>Secuencia</th>
                    <th>Número medidor</th>
                    <th>Lectura actual</th>
                    <th>Consumo actual</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrLecturas" :key="index">
                    <td class="text-center">{{ item.cod_usuario }}</td>
                    <td>{{ item.nombre }}</td>
                    <td>{{ item.nombre_ruta }}</td>
                    <td>{{ item.direccion }}</td>
                    <td class="text-center">{{ item.secuencia_ruta }}</td>
                    <td>{{ item.numero_medidor }}</td>
                    <td class="text-center">{{ item.lectura_actual }}</td>
                    <td class="text-center">{{ item.consumo_actual }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>