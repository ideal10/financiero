<?php headerAdmin($data);?>
<div class="d-flex w-75">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Tipo de novedad:</label>
        <select v-model="selectNovedad" disabled>
            <option value="0">Seleccione</option>
            <option value="1">Renovar</option>
            <option value="2">Retirar</option>
        </select>
    </div>
    <div class="form-control" v-if="selectNovedad != 0">
        <label class="form-label">Contrato laboral:</label>
        <input type="text" class="text-center" disabled v-model="objContrato.id">
    </div>
    <div class="form-control" v-if="selectNovedad == 2">
        <label class="form-label">Motivo de retiro:</label>
        <select v-model="selectRetiro" disabled>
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
        <div class="nav-content active">
            <div class="d-flex">
                <div :class="[objCargo.requisitos.length > 0 ? 'w-50': 'w-100' ]" class="me-2">
                    <h2 class="titulos m-0">Contrato renovado</h2>
                    <div class="d-flex w-100">
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label" for="vinculacion_contrato">Tipo de vinculación:</label>
                                <input type="text" id="vinculacion_contrato" :value="nombreVinculacion" disabled>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="tipo_contrato">Tipo de contrato:</label>
                                <select id="tipo_contrato" v-model.number="selectContrato" disabled>
                                    <option value="">Seleccione</option>
                                    <option v-for="tipo in arrTiposContrato" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label">Periodo de pago:</label>
                                <select v-model="selectPeriodo" disabled>
                                    <option v-for="(data,index) in arrPeriodos" :value="data.codigo">{{data.nombre}}</option>
                                </select>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label">Fecha de ingreso:</label>
                                <input type="date" v-model="txtFechaIngreso" disabled>
                            </div>
                            <div class="form-control" v-if="muestraTerminacion">
                                <label class="form-label">Fecha de terminación:</label>
                                <input type="date" v-model="txtFechaTerminacion" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label">Cuenta bancaria <span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <select v-model="selectBancos" @change="changeCuenta()" disabled>
                                    <option value="">Seleccione</option>
                                    <option v-for="(data,index) in objTercero.cuentas" :key="index" :value="data.codigo">
                                        {{ data.nombre }}
                                    </option>
                                </select>
                                <input type="text" placeholder="Número de cuenta" v-model="txtCuentaBancaria" disabled>
                            </div>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Tercero:</label>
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
                                    <label class="form-label">Cargo:</label>
                                    <input type="text" :value="objCargo.nombre" disabled>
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
                                <label class="form-label">Jornada laboral:</label>
                                <select v-model="selectJornada" disabled>
                                    <option value="1">Lunes a viernes</option>
                                    <option value="2">Lunes a sábado</option>
                                    <option value="3">Lunes a domingo</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label">Horario:</label>
                                <div class="d-flex align-items-center justify-between">
                                    <input type="time" disabled v-model="txtJornadaLvInicio">
                                    <span class="me-1 ms-1">-</span>
                                    <input type="time" disabled v-model="txtJornadaLvFinal">
                                </div>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control" v-if="selectJornada == 2 || selectJornada == 3">
                                <label class="form-label">Horario sábado:</label>
                                <div class="d-flex align-items-center justify-between">
                                    <input type="time" disabled v-model="txtJornadaLsInicio">
                                    <span class="me-1 ms-1">-</span>
                                    <input type="time" disabled v-model="txtJornadaLsFinal">
                                </div>
                            </div>
                            <div class="form-control" v-if="selectJornada == 3">
                                <label class="form-label">Horario domingo:</label>
                                <div class="d-flex align-items-center justify-between">
                                    <input type="time" disabled v-model="txtJornadaLdInicio">
                                    <span class="me-1 ms-1">-</span>
                                    <input type="time" disabled v-model="txtJornadaLdFinal">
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
                                                        <input type="checkbox" :id="'labelCheckName'+i+j+k" disabled :checked="requisitos.checked">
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
                    <div class="overflow-auto" style="height:50vh">
                        <div class="form-control m-0 mb-1 mt-1 flex-row" v-for="(data,index) in arrObligaciones" :key="index" v-if="data.type == 1">
                            <input type="text" v-model="data.value" disabled>
                        </div>
                    </div>
                </div>
                <div class="w-50">
                    <h2 class="titulos m-0">Obligaciones empleado</h2>
                    <div class="overflow-auto" style="height:50vh">
                        <div class="form-control m-0 mb-1 mt-1 flex-row" v-for="(data,index) in arrObligaciones" :key="index" v-if="data.type == 2">
                            <input type="text" v-model="data.value" disabled>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="nav-content">
            <h2 class="titulos m-0">Claúsulas creadas</h2>
            <div class="overflow-auto" style="height:50vh">
                <div v-for="(data,index) in arrClausulas" :key="index">
                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label fw-bold">Artículo.</label>
                            <textarea  v-model="data.clausula" disabled></textarea>
                        </div>
                        <div class="form-control">
                            <label class="form-label fw-bold">Parágrafo</label>
                            <div class="d-flex">
                                <textarea  v-model="data.paragrafo" disabled></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="nav-content">
            <div class="d-flex align-items-center flex-column">
                <p class="fw-bold text-center mb-3">Descargue el contrato generado y carguelo firmado.</p>
                <button type="button" @click="exportData()" class="btn btn-primary text-center">Descargar contrato</button>
                <div class="form-control w-50">
                    <label class="form-label">Contrato firmado:</label>
                    <a target="_blank" :href="txtRutaAnexo != ''? storageUrl('uploads', 'informacion/proyectos/temp/'+txtRutaAnexo) : ''" class="mb-3 fw-bolder" :class="[txtRutaAnexo !='' ? 'text-success' : 'text-danger']" >
                        {{ txtRutaAnexo != "" ? "Ver archivo actual" : "No hay archivo"}}
                    </a>
                    <input type="file" @change="uploadFile(this)" accept="application/pdf">
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>