<?php 
	headerAdmin($data);
	getModal("modalCuentasBancarias",$data);
	getModal("modalTerceros",$data);
	
?>

<div class="d-flex align-items-center" style="margin: 4px 0;">
    <estado-formulario modo="edicion" :cambios="hayCambios" style="margin-left: auto;"></estado-formulario>
</div>
<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Información Retenedor</div>
    <div class="nav-item" @click="showTab(2)">Información Contribuyentes</div>
</div>
<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
		<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
		<div class="form-control w-25">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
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
						<option value="trimensual">Trimensual</option>
						<option value="semestral">Semestral</option>
					</select>
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Mes<span class="text-danger fw-bolder">*</span>:</label>
				<select v-model="periodoSeleccionado" :disabled="!tipoPeriodo" class="form-select">
					
					<option value="">Seleccione {{ tipoPeriodo ? (tipoPeriodo === 'mensual' ? 'mes' : tipoPeriodo === 'bimensual' ? 'bimestre' : tipoPeriodo === 'trimensual' ? 'trimestre' : tipoPeriodo === 'semestral' ? 'semestre' : 'período') : 'período' }}</option>
					
					<option v-if="tipoPeriodo === 'mensual'" v-for="(mes, index) in meses" :key="index" :value="mes.value">
						{{ mes.text }}
					</option>

					<option v-if="tipoPeriodo === 'bimensual'" v-for="(bimestre, index) in bimestres" :key="index" :value="bimestre.value">
						{{ bimestre.text }}
					</option>
					
					<option v-if="tipoPeriodo === 'trimensual'" v-for="(trimestre, index) in trimestres" :key="index" :value="trimestre.value">
						{{ trimestre.text }}
					</option>
					<option v-if="tipoPeriodo === 'semestral'" v-for="(semestre, index) in semestres" :key="index" :value="semestre.value">
						{{ semestre.text }}
					</option>
				</select>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Vigencia<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" v-model="vigencia" @input="actualizarVigencia" maxlength="4">
				</div>
			</div>
		</div>
		<div class="d-flex">
			<div class="form-control w-25">
				<label class="form-label">Sanciones<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="sanciones" @keyup="setValue(event, 2);" class="text-right">
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Intereses Por Mora<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="interesesMora" @keyup="setValue(event, 3);" class="text-right">
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Valor Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="valorRetencion" @keyup="setValue(event,1);" class="text-right">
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
					<input type="text" v-model="objRetenedor.cedulanit" @dblclick="isModalTercero=true;selectBusqueda=1;getSearch(1,'terceros');" 
					@change="selectBusqueda=1;getSearch(1,'terceros',objRetenedor.cedulanit)" class="bg-warning w-25">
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
					<input type="text" v-model="objRetenido.cedulanit" @dblclick="isModalTercero=true;selectBusqueda=2;getSearch(1,'terceros');" 
					@change="selectBusqueda=2;getSearch(1,'terceros',objRetenido.cedulanit)" class="bg-warning w-25">
					<input type="text" v-model="objRetenido.nombre" disabled>
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Valor Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="valorDetalle" @keyup="setValue(event,4);" class="text-right">
				</div>
			</div>
			<div class="form-control w-25 justify-between">
				<label class="form-label m-0" for=""></label>
				<button type="button" @click="addDet()" class="btn btn-primary">Agregar</button>
			</div>
		</div>
		<div class="overflow-auto" style="height:50vh">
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
					<tr tr v-for="(det,index) in arrayDetalles" :key="index" >
						<td class="text-center">{{index + 1}}</td>
						<td class="text-center">{{det.documento}}</td>
						<td>{{det.nombre}}</td>
						<td class="text-right">{{viewFormatNumber(det.valor)}}</td>
						<td class="text-center">
							<button type="button" class="btn btn-danger btn-sm m-0" @click="delDet(index)">Eliminar</button>
						</td>
					</tr>
					<tr>
						<td class="text-right fw-bold" colspan="3">Total</td>
						<td class="text-right">{{viewFormatNumber(totalDetalle)}}</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php footerAdmin($data); ?>
