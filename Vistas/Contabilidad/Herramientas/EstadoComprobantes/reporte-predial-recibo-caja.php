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
		<button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
	</div>
</div>

<div class="table-responsive overflow-auto" style="height:60vh" >
	<table class="table table-hover fw-normal">
		<thead>
            <tr class="text-center">
                <th>Nº</th>
                <th>Liquidación</th>
				<th>Fecha</th>
				<th>Código Catastral</th>
				<th>Contribuyente</th>
                <th>Concepto</th>
                <th>Valor</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.idpredial }}</td>
				<td>{{ item.fecha }}</td>
				<td>{{ item.codigocatastral }}</td>
				<td class="text-left">{{ item.nombretercero }}</td>
				<td class="text-left">{{ item.concepto }}</td>
				<td class="text-right">{{ $formatNumber(item.totaliquida) }}</td>
			</tr>
			<tr v-if="consultado && listadoReporte.length === 0">
				<td colspan="7" class="text-center text-muted">No hay liquidaciones de predial pagas sin recibo de caja en el período.</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>