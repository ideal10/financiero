<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Vigencia<span class="text-danger fw-bolder">*</span></label>
        <select v-model="vigencia" class="text-center">
            <option value="">Seleccione</option>
            <option v-for="item in vigencias" :value="item.vigencia">{{ item.vigencia }}</option>
        </select>
    </div> 

    <div class="form-control justify-between text-center w-15">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="getInformeSeguimiento">Generar</button>
    </div>  
</div>

<table class="table table-hover fw-normal">
    <thead>
        <tr class="text-center">
            <th>Código</th>
            <th>Descripción</th>
            <th>Fecha de inicio</th>
            <th>Valor vigencia actual</th>
            <th>Total certificado</th>
            <th>Saldo</th>
            <th>Porcentaje</th>
        </tr>
    </thead>
    <tbody>
        <tr v-for="(item,index) in dataPaa" :key="index" class="text-center">
            <td>{{ item.codplan }}</td>
            <td class="text-left">{{ item.descripcion }}</td>
            <td>{{ formatFecha(item.fecha_inicio) }}</td>
            <td>{{ $formatNumber(item.valor_vigencia) }}</td>
            <td>{{ $formatNumber(item.total_solicitado) }}</td>
            <td>{{ $formatNumber(item.saldo) }}</td>
            <td>{{ item.porcentaje }}%</td>
        </tr>
    </tbody>
</table>
<?php footerAdmin($data);?>