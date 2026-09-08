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
				<th class="text-center">No.</th>
				<th>Documento</th>
				<th>Funcionario</th>
				<th class="text-center">Salud</th>
				<th class="text-center">Pensión</th>
				<th class="text-center">Fondo solidaridad</th>
				<th class="text-center">Retención</th>
				<th class="text-center">Otros</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.cedulanit }}</td>
				<td class="text-left">{{ item.nombretercero }}</td>
				<td class="text-right">{{ $formatNumber(item.descuento_salud) }}</td>
				<td class="text-right">{{ $formatNumber(item.descuento_pension) }}</td>
				<td class="text-right">{{ $formatNumber(item.descuento_fondo) }}</td>
				<td class="text-right">{{ $formatNumber(item.descuento_retencion) }}</td>
				<td class="text-right">{{ $formatNumber(item.otros_descuentos) }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>