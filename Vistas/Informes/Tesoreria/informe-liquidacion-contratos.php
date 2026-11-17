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

<div class="table-responsive overflow-auto" style="height:65vh" >
	<table class="table table-hover fw-normal">
		<thead>
            <tr class="text-center">
                <th>Nº</th>
				<th>Número de contrato SECOP</th>
				<th>Vigencia</th>
				<th>Valor Pago antes de IVA</th>
				<th>Es adición</th>
				<th>Fecha</th>
				<th>Número orden de pago</th>
				<!-- <th style="padding: 0 200px;">Objeto</th> -->
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.secop_codigo }}</td>
				<td>{{ item.vigencia}}</td>
				<td class="text-right">{{ $formatNumber(item.valorpagar) }}</td>
				<td>{{ item.tipo_pago }}</td>
				<td>{{ item.fechaVer }}</td>
				<td>{{ item.idCodigo }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>