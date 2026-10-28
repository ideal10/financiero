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

<div class="table-responsive overflow-auto" style="height:60vh" >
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
				<th>Liquidción</th>
				<th>Recibo de Caja</th>
				<th>Periodo Pagado</th>
				<th>Fecha Pago</th>
				<th>Valor Total</th>
				<th>Industria y Comercio</th>
				<th>Avisos y Tableros</th>
				<th>Bomberil</th>
				<th>Retenciones</th>
				<th>Sanciones</th>
				<th>Intereses</th>
				<th>Descuentos</th>
				<th>Anticipo Vigencia Anterior</th>
				<th>Anticipo Vigencia Actual</th>
				<th>Pago Voluntario</th>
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
				<td>{{ item.liquidacion }}</td>
				<td>{{ item.reciboCaja }}</td>
				<td>{{ item.ageliquidado }}</td>
				<td>{{ item.fecha }}</td>
				<td class="text-right">{{ $formatNumber(item.valor) }}</td>
				<td class="text-right">{{ $formatNumber(item.industria) }}</td>
				<td class="text-right">{{ $formatNumber(item.avisos) }}</td>
				<td class="text-right">{{ $formatNumber(item.bomberil) }}</td>
				<td class="text-right">{{ $formatNumber(item.retenciones) }}</td>
				<td class="text-right">{{ $formatNumber(item.sanciones) }}</td>
				<td class="text-right">{{ $formatNumber(item.intereses) }}</td>
				<td class="text-right">{{ $formatNumber(item.descuentos) }}</td>
				<td class="text-right">{{ $formatNumber(item.anticio_anterior) }}</td>
				<td class="text-right">{{ $formatNumber(item.anticio_actual) }}</td>
				<td class="text-right">{{ $formatNumber(item.pago_voluntario) }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>