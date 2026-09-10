<?php headerAdmin($data); ?>
<div v-show="isModal" class="modal">
	<div class="modal-dialog modal-md">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">{{selectMode == 1 ? "Exportar a PDF" : "Exportar a Excel"}}</h5>
				<button type="button" @click="isModal=false;" class="btn btn-close">
					<div></div>
					<div></div>
				</button>
			</div>
			<div class="modal-body">
				<div class="d-flex">
					<div class="form-control" v-show="selectMode == 1">
						<div class="d-flex">
							<select v-model="selectPrint">
								<option value="1">Detalle retenciones por bancos</option>
								<option value="2">Detalle por bancos</option>
							</select>
							<button type="button" class="btn btn-primary" @click="exportData()">{{txtBtn}}</button>
						</div>
					</div>
					<div class="form-control" v-show="selectMode == 2">
						<div class="d-flex">
							<select v-model="selectExcel">
								<option value="1">Detalle retenciones por bancos</option>
								<option value="2">Detalle por bancos</option>
							</select>
							<button type="button" class="btn btn-primary" @click="exportData()">{{txtBtn}}</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<div class="d-flex">
	<div class="form-control">
		<label class="form-label m-0" for="">Fecha inicial:</label>
		<input type="date" v-model="txtFechaInicial" @change="filter()">
	</div>
	<div class="form-control">
		<label class="form-label m-0" for="">Fecha final:</label>
		<input type="date" v-model="txtFechaFinal" @change="filter()">
	</div>
	<div class="form-control">
		<label class="form-label m-0" for="">Destino económico:</label>
		<select v-model="selectDestino" @change="filter">
			<option value="T">Todo</option>
			<option value="">Otros</option>
			<option value="N">Nacional</option>
			<option value="D">Departamental</option>
			<option value="M">Municipal</option>
			<option value="NO">Nomina</option>
		</select>
	</div>
	<div class="form-control">
		<label class="form-label m-0" for="">Tipo:</label>
		<div class="d-flex">
			<select class="w-50" v-model="selectTipo" @change="filter">
				<option value="T">Todos</option>
				<option value="D">Descuentos</option>
				<option value="R">Retenciones</option>
				<option value="I">Ingresos</option>
			</select>
			<select v-model="selectRetenciones" @change="filter">
				<option value="">Todos</option>
				<option v-for="(data,index) in arrDataCopy" :key="index" :value="data.sigla+'-'+data.codigo">{{data.sigla+"-"+data.codigo+"-"+data.nombre}}</option>
			</select>
			<button type="button" @click="add" class="btn btn-primary">Actualizar</button>
		</div>
	</div>
</div>

<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
	<div class="nav-item active" @click="showTab(1)">Retenciones e ingresos</div>
	<div class="nav-item" @click="showTab(2)">Detalle retenciones por banco</div>
	<div class="nav-item" @click="showTab(3)">Detalle por bancos</div>
</div>

<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content">
	<div class="nav-content active">
		<div class="table-responsive">
			<table class="table fw-normal">
				<thead>
					<tr>
						<th>Tipo</th>
						<th>Nombre</th>
						<th>Opciones</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="(data,index) in arrRetenciones" :key="index">
						<td>{{data.sigla+"-"+data.codigo}}</td>
						<td>{{data.nombre}}</td>
						<td class="d-flex justify-center">
							<app-button btn="eliminar" @click="del(data.codigo)"></app-button>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
	<div class="nav-content">
		<div class="overflow-y" style="height:50vh">
			<table class="table fw-normal">
				<thead>
					<tr>
						<th>Retenciones/ingresos</th>
						<th>Cuenta bancaria</th>
						<th>Banco</th>
						<th>Base</th>
						<th>Valor</th>
					</tr>
				</thead>
				<tbody ref="tableData"></tbody>
				<tfoot>
					<tr class="bg-blue-light fw-bold">
						<td class="fw-bold">Valor en letras</td>
						<td>{{txtTotalLetras}}</td>
						<td class="text-right fw-bold">Total</td>
						<td class="text-right">{{formatNumero(txtCuentas)}}</td>
						<td class="text-right">{{formatNumero(txtTotal)}}</td>
					</tr>
				</tfoot>
			</table>
		</div>
	</div>
	<div class="nav-content">
		<div class="overflow-y" style="height:50vh">
			<table class="table fw-normal">
				<thead>
					<tr>
						<th>Còdigo</th>
						<th>Nombre</th>
						<th>Valor</th>
					</tr>
				</thead>
				<tbody ref="tableDataBanco"></tbody>
				<tfoot>
					<tr class="bg-blue-light fw-bold">
						<td colspan="2" class="text-right fw-bold">Total</td>
						<td class="text-right">{{formatNumero(txtTotal)}}</td>
					</tr>
					<tr class="bg-blue-light fw-bold">
						<td  class="fw-bold">Valor en letras:</td>
						<td colspan="2" >{{txtTotalLetras}}</span></td>
					</tr>
				</tfoot>
			</table>
		</div>
	</div>
</div>

<?php footerAdmin($data); ?>