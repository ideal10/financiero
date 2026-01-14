
<?php 
	headerAdmin($data);
	getModal("modalCuentasBancarias",$data);
	
?>

<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Información Retenedor</div>
    <div class="nav-item" @click="showTab(2)">Información Contribuyentes</div>
</div>
<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
		<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
		<div class="d-flex">
			<div class="form-control w-25">
				<label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
				<input type="date" v-model="txtFecha">
			</div>
			<div class="form-control w-25">
				<label class="form-label">Periodo Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex flex-column">
					<select v-model="tipoPeriodo" @change="cambiarTipoPeriodo" class="form-select mb-2">
						<option value="">Seleccione tipo</option>
						<option value="mensual">Mensual</option>
						<option value="bimensual">Bimensual</option>
					</select>
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Mes<span class="text-danger fw-bolder">*</span>:</label>
				<select v-model="periodoSeleccionado" :disabled="!tipoPeriodo" class="form-select">
					<option value="">Seleccione {{ tipoPeriodo ? (tipoPeriodo === 'mensual' ? 'mes' : 'bimestre') : 'período' }}</option>
					
					<option v-if="tipoPeriodo === 'mensual'" v-for="(mes, index) in meses" :key="index" :value="mes.value">
						{{ mes.text }}
					</option>

					<option v-if="tipoPeriodo === 'bimensual'" v-for="(bimestre, index) in bimestres" :key="index" :value="bimestre.value">
						{{ bimestre.text }}
					</option>
				</select>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Valor Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="valorRetencion" @keyup="setValue(event,1);">
				</div>
			</div>
		</div>
		<div class="d-flex">
			<div class="form-control">
				<label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" class="bg-warning cursor-pointer w-25" v-model="objBanco.cuenta_banco" @change="getSearch(1,'bancos',objBanco.cuenta_banco)" @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')">
					<input type="text" :value="objBanco.nombre" disabled>
				</div>
			</div>
			<div class="form-control">
				<label class="form-label">Agente Retenedor <span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" v-model="objRetenedor.codigo" @dblclick="isModalTercero=true;selectBusqueda=1" @change="search('cod_terceroR');" class="colordobleclik w-25">
					<input type="text" v-model="objRetenedor.nombre" disabled>
				</div>
			</div>
			
		</div>
		<div class="d-flex">
			<div class="form-control">
				<label class="form-label">Concepto: <span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" v-model="txtConcepto">
				</div>
			</div>
		</div>
	</div>
	<div class="nav-content">
		<div class="d-flex">
					<div class="form-control">
				<label class="form-label">Contribuyente<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" v-model="objRetenido.codigo" @dblclick="isModalTercero=true;selectBusqueda=2" @change="search('cod_terceroP');" class="colordobleclik w-25">
					<input type="text" v-model="objRetenido.nombre" disabled>
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Valor Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="valorDetalle" @keyup="setValue(event,2);">
				</div>
			</div>
			<div class="form-control w-25 justify-between">
				<label class="form-label m-0" for=""></label>
				<button type="button" @click="addDet()" class="btn btn-primary">Agregar</button>
			</div>
		</div>
		<div class="overflow-auto" style="height:35vh">
			<table class="table table-hover fw-normal">
				<thead>
					<tr class="text-center">
						<th>Codigo</th>
						<th>Documento</th>
						<th>Nombre</th>
						<th>Valor</th>
						<th>Opciones</th>
					</tr>
				</thead>
				<tbody>
					<tr tr v-for="(det,index) in arrayDetalles" :key="index" class="text-center">
						<td>{{index + 1}}</td>
						<td>{{det.documento}}</td>
						<td>{{det.nombre}}</td>
						<td>{{viewFormatNumber(det.valor)}}</td>
						<td>
							<button type="button" class="btn btn-danger btn-sm m-0" @click="delDet(index)">Eliminar</button>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>

<!-- MODALES-->
<div v-show="isModalTercero" class="modal">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Buscar contratos</h5>
				<button type="button" @click="isModalTercero=false;" class="btn btn-close"><div></div><div></div></button>
			</div>
			<div class="modal-body">
				<div class="d-flex flex-column">
					<div class="form-control m-0 mb-3">
						<input type="search" placeholder="Buscar" v-model="txtSearchTercero" @keyup="search('modal_contrato')" id="labelInputName">
					</div>
					<div class="form-control m-0 mb-3">
						<label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosTercero}}</span></label>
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
							<tr v-for="(data,index) in arrTercerosCopy" :key="index" @dblclick="selectItem(data)">
								<td>{{data.codigo}}</td>
								<td>{{data.nombre}}</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
<?php footerAdmin($data); ?>
