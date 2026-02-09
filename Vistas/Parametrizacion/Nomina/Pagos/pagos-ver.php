<?php headerAdmin($data);?>
<!--TABS-->
<div ref="rTabs" class="nav-tabs bg-white p-1">
	<div class="nav-item active" @click="showTab(1)">Variables</div>
	<div class="nav-item" v-show="isProvisiona" @click="showTab(2)">Provisiona</div>
</div>
<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content bg-white">
	<div class="nav-content active">
		<div>
			<p class="m-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
			<div class="d-flex w-100">
				<div class="form-control w-25">
					<label class="form-label" for="">Código:</label>
					<div class="d-flex">
						<button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
						<input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
						<button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
					</div>
				</div>
				<div class="form-control">
					<label class="form-label" for="">Nombre<span class="text-danger fw-bolder">*</span>:</label>
					<input type="text" v-model="txtNombre">
				</div>
			</div>
			<div class="d-flex justify-between mb-3 mt-3">
				<div class="form-control">
					<div class="d-flex align-items-center ">
						<label for="labelCheckName1" class="me-2">Paga salud: </label>
						<label for="labelCheckName1" class="form-switch">
							<input type="checkbox" id="labelCheckName1" v-model="isSalud">
							<span></span>
						</label>
					</div>
				</div>
				<div class="form-control">
					<div class="d-flex align-items-center ">
						<label for="labelCheckName2" class="me-2">Paga pensión: </label>
						<label for="labelCheckName2" class="form-switch">
							<input type="checkbox" id="labelCheckName2" v-model="isPension">
							<span></span>
						</label>
					</div>
				</div>
				<div class="form-control">
					<div class="d-flex align-items-center ">
						<label for="labelCheckName3" class="me-2">Paga ARL: </label>
						<label for="labelCheckName3" class="form-switch">
							<input type="checkbox" id="labelCheckName3" v-model="isArl">
							<span></span>
						</label>
					</div>
				</div>
				<div class="form-control">
					<div class="d-flex align-items-center ">
						<label for="labelCheckName4" class="me-2">Paga parafiscales: </label>
						<label for="labelCheckName4" class="form-switch">
							<input type="checkbox" id="labelCheckName4" v-model="isFiscales">
							<span></span>
						</label>
					</div>
				</div>
				<div class="form-control">
					<div class="d-flex align-items-center ">
						<label for="labelCheckName5" class="me-2">Provisiona: </label>
						<label for="labelCheckName5" class="form-switch">
							<input type="checkbox" id="labelCheckName5" v-model="isProvisiona">
							<span></span>
						</label>
					</div>
				</div>
			</div>
			<div>
				<div class="d-flex">
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Funcionamiento:</label>
						<select id="labelSelectName2" v-model="selectFuncionamiento">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrFuncionamiento" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Temporal funcionamiento:</label>
						<select id="labelSelectName2" v-model="selectTempFuncionamiento">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrTempFuncionamiento" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Inversión:</label>
						<select id="labelSelectName2" v-model="selectInversion">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrInversion" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
				</div>
				<div class="d-flex">
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Inversión temporal:</label>
						<select id="labelSelectName2" v-model="selectTempInversion">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrTempInversion" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Gastos comercialización:</label>
						<select id="labelSelectName2" v-model="selectComercio">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrComercio" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Temporal gastos comercialización:</label>
						<select id="labelSelectName2" v-model="selectTempComercio">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrTempComercio" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
				</div>
				<div class="d-flex">
					<div class="form-control">
						<label class="form-label" for="labelSelectName2">Viaticos:</label>
						<select id="labelSelectName2" v-model="selectServicios">
							<option value="0" selected>Seleccione</option>
							<option v-for="(data,index) in arrServicios" :key="index" :value="data.codigo">
								{{ data.codigo}} - {{ data.nombre}}
							</option>
						</select>
					</div>
					<div class="form-control"></div>
					<div class="form-control"></div>
				</div>
			</div>
		</div>
	</div>
	<div class="nav-content">
		<div class="d-flex">
			<div class="form-control w-75">
				<label class="form-label" for="labelSelectName2">Seleccionar variables:</label>
				<div class="d-flex">
					<select v-model="selectVariable" id="labelSelectName2" class="w-50">
						<option value="0" selected>Seleccione</option>
						<option v-for="(data,index) in arrVariables" :key="index" :value="data.codigo">
							{{ data.codigo+"-"+data.nombre}}
						</option>
					</select>
					<button type="button" class="btn btn-primary" @click="addVariable">Agregar</button>
				</div>
			</div>
		</div>
		<div class="overflow-auto max-vh-50 overflow-x-hidden p-2" >
			<table class="table fw-normal">
				<thead>
					<tr>
						<th>Código</th>
						<th>Nombre</th>
						<th>Opciones</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="(data,index) in arrSelVariables" :key="index">
						<td>{{data.codigo}}</td>
						<td>{{data.nombre}}</td>
						<td>
							<button type="button" class="btn btn-danger m-1" @click="delVariable(index)">Eliminar</button>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php footerAdmin($data); ?>