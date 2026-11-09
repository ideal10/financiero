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
				<th>Número de contrato secop</th>
                <th>Vigencia</th>
				<th>Valor adición sin IVA</th>
                <th>Fecha final</th>
                <th>Número de adición</th>
				<th style="padding: 0 200px;">Observaciones</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.secop_codigo }}</td>
				<td>{{ item.vigencia }}</td>
				<td class="text-right">{{ $formatNumber(item.valor) }}</td>
				<td>{{ item.fecha_terminacion}}</td>
				<td>{{ item.codigo}}</td>
				<td class="text-left" >{{ item.objeto }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>