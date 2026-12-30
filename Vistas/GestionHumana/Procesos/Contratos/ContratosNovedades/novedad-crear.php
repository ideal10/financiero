<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex w-75">
    <div class="form-control">
        <label class="form-label">Tipo de novedad <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectNovedad" @change="getTipoContratos">
            <option value="0">Seleccione</option>
            <option value="1">Renovar</option>
            <option value="2">Retirar</option>
        </select>
    </div>
    <div class="form-control" v-if="selectNovedad != 0">
        <label class="form-label">Contrato laboral <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="cursor-pointer bg-warning text-center" @dblclick="isModalContrato=true" @change="search('cod_contrato')" v-model="objContrato.id">
    </div>
    <div class="form-control" v-if="selectNovedad == 2">
        <label class="form-label">Motivo de retiro <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectRetiro">
            <option value="0">Seleccione</option>
            <option v-for="(data,index) in arrMotivos" :key="index" :value="data.id">{{ data.motivo}}</option>
        </select>
    </div>
    <div class="form-control" v-if="selectNovedad == 2">
        <label class="form-label" for="fecha_retiro">Fecha de retiro <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" id="fecha_retiro" v-model="txtFechaRetiro" title="El último día que trabajó. Con ella se liquidan sus prestaciones en Preliquidación.">
    </div>
</div>
<div v-if="selectNovedad == 1 && objContrato.id != ''">
    <!--TABS-->
    <div ref="rTabs" class="nav-tabs p-1">
        <div class="nav-item active" @click="showTab(1)">Información general</div>
        <div class="nav-item" @click="showTab(2)">Clausula de obligaciones</div>
        <div class="nav-item" @click="showTab(3)">Otras cláusulas</div>
        <div class="nav-item" @click="showTab(4)">Contrato</div>
    </div>
    <!--CONTENIDO TABS-->
    <div ref="rTabsContent" class="nav-tabs-content">
        <div class="nav-content active" >
            <div class="d-flex">
                <div :class="[objCargo.requisitos.length > 0 ? 'w-50': 'w-100' ]" class="me-2">
                    <h2 class="titulos m-0">Contrato laboral</h2>
                    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
                    <div class="d-flex w-100">
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label" for="vinculacion_contrato">Tipo de vinculación:</label>
                                <input type="text" id="vinculacion_contrato" :value="nombreVinculacion" disabled>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="tipo_contrato">Tipo de contrato <span class="text-danger fw-bolder">*</span>:</label>
                                <select id="tipo_contrato" v-model.number="selectContrato" :disabled="arrTiposContrato.length < 2">
                                    <option value="">Seleccione</option>
                                    <option v-for="tipo in arrTiposContrato" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label">Periodo de pago <span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="selectPeriodo">
                                    <option v-for="(data,index) in arrPeriodos" :value="data.codigo">{{data.nombre}}</option>
                                </select>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label">Fecha de ingreso <span class="text-danger fw-bolder">*</span>:</label>
                                <input type="date" v-model="txtFechaIngreso">
                            </div>
                            <div class="form-control" v-if="muestraTerminacion">
                                <label class="form-label">Fecha de terminación <span v-if="selectContrato != 0" class="text-danger fw-bolder">*</span>:</label>
                                <input type="date" v-model="txtFechaTerminacion">
                            </div>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label">Cuenta bancaria <span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <select v-model="selectBancos" @change="changeCuenta()">
                                    <option value="">Seleccione</option>
                                    <option v-for="(data,index) in objTercero.cuentas" :key="index" :value="data.codigo">
                                        {{ data.nombre }}
                                    </option>
                                </select>
                                <input type="text" placeholder="Número de cuenta" v-model="txtCuentaBancaria" disabled>
                            </div>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <input type="text" class="w-25" :value="objTercero.codigo" disabled >
                                <input type="text" :value="objTercero.nombre" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="w-100 d-flex">
                        <div class="w-50">
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Cargo <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="text" class="bg-warning cursor-pointer" :value="objCargo.nombre" @dblclick="isModalCargo=true" >
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label">Escala</label>
                                    <input type="number" :value="objCargo.escala" class="text-center" disabled>
                                </div>

                                <div class="form-control">
                                    <label class="form-label">Salario</label>
                                    <input type="text" :value="formatNum(objCargo.valor)" class="text-right" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label">Nivel salarial</label>
                                <input type="text" :value="objCargo.nivel_salarial"  disabled>
                            </div>
                        </div>
                    </div>
                    <div class="w-100 d-flex">
                        <div class="d-flex w-50">
                            <div class="form-control">
                                <label class="form-label">Jornada laboral <span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="selectJornada">
                                    <option value="1">Lunes a viernes</option>
                                    <option value="2">Lunes a sábado</option>
                                    <option value="3">Lunes a domingo</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label">Horario <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex align-items-center justify-between">
                                    <input type="time" v-model="txtJornadaLvInicio">
                                    <span class="me-1 ms-1">-</span>
                                    <input type="time" v-model="txtJornadaLvFinal">
                                </div>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control" v-if="selectJornada == 2 || selectJornada == 3">
                                <label class="form-label">Horario sábado <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex align-items-center justify-between">
                                    <input type="time" v-model="txtJornadaLsInicio">
                                    <span class="me-1 ms-1">-</span>
                                    <input type="time" v-model="txtJornadaLsFinal">
                                </div>
                            </div>
                            <div class="form-control" v-if="selectJornada == 3">
                                <label class="form-label">Horario domingo <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex align-items-center justify-between">
                                    <input type="time" v-model="txtJornadaLdInicio">
                                    <span class="me-1 ms-1">-</span>
                                    <input type="time" v-model="txtJornadaLdFinal">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="w-50">
                    <h2 class="titulos m-0">Cumplimiento de requisitos del cargo</h2>
                    <div v-if="objCargo.requisitos.length > 0">
                        <div class="overflow-auto d-flex mt-2" style="height:50vh">
                            <div v-for="(area,i) in objCargo.requisitos" :key="i" class="me-4">
                                <div class="form-control" v-if="area.is_checked" >
                                    <div class="d-flex align-items-center justify-between" >
                                        <label class="me-2 fw-bold" :for="'labelCheckName' + i">{{area.nombre}}</label>
                                    </div>
                                </div>
                                <hr>
                                <div v-if="area.is_checked" class="ms-4" >
                                    <div v-for="(tipos,j) in area.tipos" :key="j">
                                        <div class="form-control" v-if="tipos.is_checked" >
                                            <div class="d-flex align-items-center justify-between" >
                                                <label class="me-2 text-black-light fw-bold" :for="'labelCheckName' +i+j">{{tipos.nombre}}</label>
                                            </div>
                                        </div>
                                        <div v-if="tipos.is_checked" class="ms-4" >
                                            <hr>
                                            <div class="form-control" v-for="(requisitos,k) in tipos.requisitos" :key="k">
                                                <div class="d-flex align-items-center justify-between" v-if="requisitos.is_checked" >
                                                    <label class="me-2" :for="'labelCheckName' +i+j+k">{{requisitos.nombre}}</label>
                                                    <label :for="'labelCheckName' +i+j+k" class="form-switch">
                                                        <input type="checkbox" :id="'labelCheckName'+i+j+k" v-model="requisitos.checked">
                                                        <span></span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="nav-content">
            <div class="d-flex me-1 ms-1">
                <div class="w-50 me-2">
                    <h2 class="titulos m-0">Obligaciones empleador</h2>
                    <div class="d-flex">
                        <div class="form-control m-0 mt-2 mb-2">
                            <div class="d-flex">
                                <input type="text" v-model="txtObligacionEmpleador">
                                <button type="button" @click="addObligacion()" class="btn btn-primary">Agregar</button>
                            </div>
                        </div>
                    </div>
                    <h2 class="titulos m-0">Obligaciones creadas</h2>
                    <div class="overflow-auto" style="height:40vh">
                        <div class="form-control m-0 mb-1 mt-1 flex-row" v-for="(data,index) in arrObligaciones" :key="index" v-if="data.type == 1">
                            <input type="text" v-model="data.value">
                            <button type="button" class="btn btn-danger" @click="delItem(index)">Eliminar</button>
                        </div>
                    </div>
                </div>
                <div class="w-50">
                    <h2 class="titulos m-0">Obligaciones empleado</h2>
                    <div class="d-flex">
                        <div class="form-control m-0 mt-2 mb-2">
                            <div class="d-flex">
                                <input type="text" v-model="txtObligacionEmpleado">
                                <button type="button" @click="addObligacion(2)" class="btn btn-primary">Agregar</button>
                            </div>
                        </div>
                    </div>
                    <h2 class="titulos m-0">Obligaciones creadas</h2>
                    <div class="overflow-auto" style="height:40vh">
                        <div class="form-control m-0 mb-1 mt-1 flex-row" v-for="(data,index) in arrObligaciones" :key="index" v-if="data.type == 2">
                            <input type="text" v-model="data.value">
                            <button type="button" class="btn btn-danger" @click="delItem(index)">Eliminar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="nav-content">
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Cláusulas:</label>
                    <div class="d-flex">
                        <textarea  v-model="txtClausula"></textarea>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label">Parágrafo (opcional)</label>
                    <div class="d-flex">
                        <textarea  v-model="txtParagrafo"></textarea>
                        <button type="button" class="btn btn-primary" @click="addClausula()">Agregar</button>
                    </div>
                </div>
            </div>
            <h2 class="titulos m-0">Claúsulas creadas</h2>
            <div class="overflow-auto" style="height:40vh">
                <div v-for="(data,index) in arrClausulas" :key="index">
                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label fw-bold">Artículo.</label>
                            <textarea  v-model="data.clausula"></textarea>
                        </div>
                        <div class="form-control">
                            <label class="form-label fw-bold">Parágrafo</label>
                            <div class="d-flex">
                                <textarea  v-model="data.paragrafo"></textarea>
                                <button type="button" class="btn btn-danger" @click="delItem(index,2)">Eliminar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="nav-content">
            <div class="d-flex align-items-center flex-column">
                <p class="fw-bold text-center mb-3">Descargue el contrato generado y carguelo firmado. Este proceso también lo puede hacer una vez que haya guardado el contrato.</p>
                <button type="button" @click="exportData()" class="btn btn-primary text-center">Descargar contrato</button>
                <div class="form-control w-50"><label class="form-label">Contrato firmado:</label> <input type="file" @change="uploadFile(this)" accept="application/pdf"></div>
            </div>
        </div>
    </div>
</div>
<!-- MODALES-->
<div v-show="isModalContrato" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar contratos</h5>
                <button type="button" @click="isModalContrato=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" placeholder="Buscar" v-model="txtSearchContrato" @keyup="search('modal_contrato')" id="labelInputName">
                    </div>
                    <div class="form-control m-0 mb-3">
                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosContratos}}</span></label>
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
                            <tr v-for="(data,index) in arrContratosCopy" :key="index" @dblclick="selectItem(data,'contrato')">
                                <td>{{data.id}}</td>
                                <td>{{data.nombre_tercero}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div v-show="isModalCargo" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar cargos</h5>
                <button type="button" @click="isModalCargo=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" placeholder="Buscar" v-model="txtSearchCargo" @keyup="search('modal_cargo')" id="labelInputName">
                    </div>
                    <div class="form-control m-0 mb-3">
                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosCargos}}</span></label>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead class="text-center">
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrCargosCopy" :key="index" @dblclick="selectItem(data,'cargo')">
                                <td>{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-right">{{formatNum(data.valor)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>
