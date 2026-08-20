<?php headerAdmin($data); ?>

<div class="d-flex">
    <div class="form-control w-35">
        <label class="form-label m-0" for="">Fecha inicial<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="fechaInicial">
    </div>

    <div class="form-control w-35">
        <label class="form-label m-0" for="">Fecha final<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="fechaFinal">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Documento tercero</label>
        <input type="search" class="text-center" v-model="searchTercero" placeholder="Documento de la persona o razón social a buscar obligaciones">
    </div>

    <div class="form-control w-35">
        <label class="form-label m-0" for="">Estado</label>
        <select v-model="estadoLegalizacion">
            <option value="">Seleccione</option>
            <option value="LEGALIZADAS">Legalizados</option>
            <option value="SIN_LEGALIZAR">Sin legalizar</option>
        </select>
    </div>

    <div class="form-control justify-between text-center w-15">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="getDataReporte()">Buscar</button>
    </div>
</div>

<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Obligación</th>
                <th>Fecha obligación</th>
                <th>Tercero</th>
                <th>Concepto obligacion</th>
                <th>Valor obligación</th>
                <th>Legalización</th>
                <th>Fecha legalización</th>
                <th>Valor legalización</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in dataReporte" :key="index" :c>
                <td>{{ item.obligacion_id }}</td>
                <td>{{ formatFecha(item.fecha_obligacion) }}</td>
                <td class="text-left">{{ item.documento_tercero }} - {{ item.nombre_tercero }}</td>
                <td class="text-left">{{ item.concepto }}</td>
                <td>{{ formatNumber(item.valor_obligacion) }}</td>
                <td>{{ item.legalizacion_id }}</td>
                <td>{{ formatFecha(item.fecha_legalizacion) }}</td>
                <td>{{ formatNumber(item.valor_legalizacion) }}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
