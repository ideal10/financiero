<?php headerAdmin($data);?>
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
		<label class="form-label" for="">Tipo de Liquidación:</label>
		<select v-model="intTipoLiquidacion">
			<option value="">Seleccionar</option>
			<option value="1">1 - LIQUIDACIÓN INDUSTRIA Y COMERCIO</option>
			<option value="2">2 - LIQUIDACIÓN OTROS TRIBUTOS</option>
			<option value="3">3 - LIQUIDACIÓN INGRESOS INTERNOS</option>
			<option value="4">4 - LIQUIDACIÓN RECAUDO TRANSFERENCIA</option>
			<option value="5">5 - LIQUIDACIÓN BIENES Y SERVICIOS</option>
		</select>
	</div>
	<div class="form-control justify-between">
		<div></div>
		<button type="button" @click="generar()" class="btn btn-primary">Generar</button>
	</div>
</div>

<div class="table-responsive overflow-auto" style="height:70vh" >
	<table class="table table-hover fw-normal">
		<thead>
            <tr class="text-center">
                <th>Nº</th>
                <th>Liquidación</th>
                <th>Descripción</th>
                <th>Fecha</th>
                <th>Valor</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.codigo }}</td>
				<td class="text-left">{{ item.detalle }}</td>
				<td>{{ item.fecha }}</td>
				<td class="text-right">{{ $formatNumber(item.valor) }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>