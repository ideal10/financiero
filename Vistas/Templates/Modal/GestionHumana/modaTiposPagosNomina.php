<div v-show="isModalTiposPagosNomina" class="modal">
	<div class="modal-dialog modal-xl">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Buscar tipos de pago nomina</h5>
				<button type="button" @click="isModalTiposPagosNomina=false;" class="btn btn-close"><div></div><div></div></button>
			</div>
			<div class="modal-body">
				<div class="d-flex">
					<div class="form-control">
						<label class="form-label" for="">Código:</label>
						<input type="text" v-model="strCodigo" @keyup="getSearch(1,'variables_de_pago')">
					</div>
					<div class="form-control">
						<label class="form-label" for="">Nombre:</label>
						<input type="text" v-model="strBuscar" @keyup="getSearch(1,'variables_de_pago')">
					</div>
					<div class="form-control">
						<label class="form-label" for="">Por página:</label>
						<select v-model="selectPorPagina"  @change="getSearch(1,'variables_de_pago')">
							<option value="25">25</option>
							<option value="50">50</option>
							<option value="100">100</option>
							<option value="250">250</option>
							<option value="500">500</option>
							<option value="1000">1000</option>
							<option value="">Todo</option>
						</select>
					</div>
				</div>
				<div class="overflow-auto max-vh-50 overflow-x-hidden " >
					<table class="table table-hover fw-normal">
						<thead>
							<tr>
								<th>Código</th>
								<th>Nombre</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'variables_de_pago')">
								<td class="text-center">{{data.codigo}}</td>
								<td>{{data.nombre}}</td>
							</tr>
						</tbody>
					</table>
				</div>
				<?php getComponent("paginacion","variables_de_pago")?>
			</div>
		</div>
	</div>
</div>
