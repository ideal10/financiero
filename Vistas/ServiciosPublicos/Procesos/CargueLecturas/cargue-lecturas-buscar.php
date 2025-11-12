<?php headerAdmin($data);?>
<div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Periodo liquidado <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectPeriodo">
                <option value="">Seleccione</option>
                <option v-for="item in arrPeriodos" :value="item">{{ item.mes_inicial }} {{ item.vigencia_inicial }} - {{ item.mes_final }} {{ item.vigencia_final }}</option>
            </select>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Ruta <span class="text-danger fw-bolder">*</span></label>
            <select v-model="intRutaId">
                <option value="">Seleccione</option>
                <option value="-1">TODAS</option>
                <option v-for="item in arrRutas" :value="item.id">{{ item.nombre }}</option>
            </select>
        </div> 
        
        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getLecturas">Busca lecturas</button>
        </div>
    </div>      
    
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código usuario</th>
                    <th>Nombre</th>
                    <th>Ruta</th>
                    <th>Secuencia</th>
                    <th>Lectura anterior</th>
                    <th>Lectura actual</th>
                    <th>Consumo actual</th>
                    <th>Promedio</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrLecturas" :key="index">
                    <td>{{ item.cod_usuario }}</td>
                    <td>{{ item.nombre }}</td>
                    <td>{{ item.nombre_ruta }}</td>
                    <td class="text-center">{{ item.secuencia_ruta }}</td>
                    <td class="text-center">{{ item.lectura_anterior }}</td>
                    <td class="text-center">{{ item.lectura_actual }}</td>
                    <td class="text-center">{{ item.consumo_actual }}</td>
                    <td class="text-center">{{ item.promedio }}</td>
                </tr>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>