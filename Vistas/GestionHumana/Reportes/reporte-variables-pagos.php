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
				<th>Nombre</th>
				<th>Sector</th>
				<th>Sección</th>
				<th>CC</th>
				<th>Cuenta</th>
				<th>Proyecto</th>
				<th>Programatico</th>
				<th>Fuente</th>
				<th>meta</th>		
				<th class="text-center">Valor</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.auxCodigo }} - {{ item.nombretipopago }}</td>
				<td>{{ item.nombreSector }}</td>
				<td>{{ item.seccionPresu }}</td>
				<td>{{ item.centroCosto }}</td>
				<td>{{ item.cuentaPresu }}</td>
				<td>{{ item.proyecto }}</td>
				<td>{{ item.programatico }}</td>
				<td>{{ item.fuente }}</td>
				<td>{{ item.meta }}</td>
				<td class="text-right">{{ $formatNumber(item.total_valor) }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>