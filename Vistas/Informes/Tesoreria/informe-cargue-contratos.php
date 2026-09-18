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
                <th>NIT del contratista</th>
				<th>Tipo del contratista</th>
                <th>Nombre del contratista</th>
                <th>Dirección del contratista</th>
                <th>Teléfono del contratista</th>
				<th>Email del contratista</th>
				<th>Municipio del contratista</th>
				<th  style="padding: 0 100px;">Tipo de contrato</th>
				<th>Fecha de la firma del contrato</th>
				<th>Número de contrato SECOP</th>
				<th>Valor antes de IVA</th>
				<th>Municipio Origen del Contrato</th>
				<th>Clasificación del contrato</th>
				<th>Fecha Inicio contrato</th>
				<th>Fecha Fin contrato</th>
				<th>Contratación</th>
				<th style="padding: 0 200px;">Objeto</th>
            </tr>
        </thead>
		<tbody>
			<tr class="text-center" v-for="(item,index) in listadoReporte" :key="index" @dblclick="">
				<td>{{ index + 1 }}</td>
				<td>{{ item.tercero }}</td>
				<td>{{ item.tipo_persona }}</td>
				<td class="text-left">{{ item.nombre_contratista }}</td>
				<td class="text-left">{{ item.direccion_contratista }}</td>
				<td class="text-left">{{ item.telefono_contratista }}</td>
				<td class="text-left">{{ item.email_contratista }}</td>
				<td>{{ item.municipo_contratista }}</td>
				<td>{{ item.Tipo_Contrato }}</td>
				<td>{{ item.fecha }}</td>
				<td>{{ item.secop_codigo }}</td>
				<td class="text-right">{{ $formatNumber(item.valor) }}</td>
				<td>{{ item.municipo_Entidad }}</td>
				<td>{{ item.Clasificacion_Contrato }}</td>
				<td>{{ item.fecha_inicio }}</td>
				<td>{{ item.fecha_terminacion }}</td>
				<td>{{ item.Tipo_Secop }}</td>
				<td class="text-left" >{{ item.objeto }}</td>
			</tr>
		</tbody>
	</table>
</div>
<?php footerAdmin($data); ?>