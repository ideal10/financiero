<?php headerAdmin($data); ?>
<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label">Vigencias:</label>
        <select v-model="intVigencia">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrVigencias" :key="index" :value="data">{{data}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Periodo:</label>
        <select v-model="intPeriodo">
            <option value="">Seleccione</option>
            <option value="1">Enero-Marzo</option>
            <option value="2">Abril-Junio</option>
            <option value="3">Julio-Septiembre</option>
            <option value="3">Octubre-Diciembre</option>
        </select>
    </div>
    <div class="form-control justify-between">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Número RP</th>
                <th>Fecha RP</th>
                <th>Actividades RP</th>
                <th>Fuente RP</th>
                <th>Localización</th>
                <th>Número contrato</th>
                <th>Tipo contrato</th>
                <th>Modalidad contrato</th>
                <th>Objeto</th>
                <th>Valor RP</th>
                <th>Valor contrato</th>
                <th>Estado ejecución</th>
                <th>Nombre contratista</th>
                <th>IDE contratista</th>
                <th>Plazo</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index">
                <td>{{data.rp}}</td>
                <td>{{data.fecha}}</td>
                <td>{{data.fut_codigo+"-"+data.fut_nombre}}</td>
                <td>{{data.fut_codigo_fuente+"-"+data.fut_nombre_fuente}}</td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>