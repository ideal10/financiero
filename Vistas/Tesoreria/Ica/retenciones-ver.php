
<?php headerAdmin($data); ?>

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
				<input type="date" v-model="txtFecha" readonly>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Periodo Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex flex-column">
					<select v-model="tipoPeriodo" class="form-select mb-2" disabled>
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
				<select v-model="periodoSeleccionado" :disabled="!tipoPeriodo" class="form-select" disabled>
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
					<input type="text" v-model="vigencia" disabled>
				</div>
			</div>
		</div>
		<div class="d-flex">
			<div class="form-control w-25">
				<label class="form-label">Sanciones<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="sanciones" disabled class="text-right">
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Intereses Por Mora<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="interesesMora" disabled class="text-right">
				</div>
			</div>
			<div class="form-control w-25">
				<label class="form-label">Valor Retención<span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" :value="valorRetencion" disabled class="text-right">
				</div>
			</div>
		</div>
		<div class="d-flex">
			<div class="form-control">
				<label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" class="w-25" v-model="objBanco.cuenta_banco" disabled>
					<input type="text" :value="objBanco.nombre" disabled>
				</div>
			</div>
			<div class="form-control">
				<label class="form-label">Agente Retenedor <span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" v-model="objRetenedor.codigo" class="w-25" disabled>
					<input type="text" v-model="objRetenedor.nombre" disabled>
				</div>
			</div>
			
		</div>
		<div class="d-flex">
			<div class="form-control">
				<label class="form-label">Concepto: <span class="text-danger fw-bolder">*</span>:</label>
				<div class="d-flex">
					<input type="text" v-model="txtConcepto" disabled>
				</div>
			</div>
		</div>
	</div>
	<div class="nav-content">
		<div class="overflow-auto" style="height:50vh">
			<table class="table table-hover fw-normal">
				<thead>
					<tr class="text-center">
						<th>Codigo</th>
						<th>Documento</th>
						<th>Nombre</th>
						<th>Valor</th>
					</tr>
				</thead>
				<tbody>
					<tr tr v-for="(det,index) in arrayDetalles" :key="index">
						<td class="text-center">{{index + 1}}</td>
						<td class="text-center">{{det.documento}}</td>
						<td>{{det.nombre}}</td>
						<td class="text-right">{{viewFormatNumber(det.valor)}}</td>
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
