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
	<div class="form-control"></div>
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
                <th>Tipo de Documento</th>
				<th>Documento</th>
                <th>Nombre</th>
                <th>Actividad</th>
                <th>Dirección</th>
				<th>Telefono</th>
				<th>Recibo de Caja</th>
				<th>Periodo Pagado</th>
				<th>Fecha Pago</th>
				<th>Valor</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.tipo_documento }}</td>
				<td>{{ item.tercero }}</td>
				<td class="text-left">{{ item.nombretercero }}</td>
				<td>{{ item.actividad }}</td>
				<td>{{ item.direccion }}</td>
				<td>{{ item.telefono }}</td>
				<td>{{ item.reciboCaja }}</td>
				<td>{{ item.ageliquidado }}</td>
				<td>{{ item.fecha }}</td>
				<td class="text-right">{{ $formatNumber(item.valor) }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>