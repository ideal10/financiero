<?php 
    headerAdmin($data);
    getModal("modalTerceros");
    getModal("Presupuesto/modalRubros");
    getModal("modalCargos");
    getModal("modalFuentes");
?>
<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Información general</div>
    <div class="nav-item" @click="showTab(2)">Presupuesto</div>
    <div class="nav-item" @click="showTab(3)">Seguridad social</div>
    <div class="nav-item" @click="showTab(4)">Clausula de obligaciones</div>
    <div class="nav-item" @click="showTab(5)">Otras cláusulas</div>
    <div class="nav-item" @click="showTab(6)">Contrato</div>
</div>

<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="d-flex">
            <div :class="[objCargo.requisitos?.length > 0 ? 'w-50': 'w-100' ]" class="me-2">
                <h2 class="titulos m-0">Contrato laboral</h2>
                <div class="w-50 d-flex">
                    <div class="form-control">
                        <label class="form-label" for="">Código:</label>
                        <div class="d-flex">
                            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
                            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                        </div>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Estado:</label>
                        <span :class="txtEstado == 'ACTIVO'  ? 'badge-success' : txtEstado == 'RENOVADO' ? 'badge-warning' : 'badge-danger'"class="badge">{{ txtEstado}}</span>
                    </div>
                </div>
                <div class="d-flex w-100">
                    <div class="w-50 d-flex">
                        <div class="form-control">
                            <label class="form-label">Tipo de contrato:</label>
                            <select :value="selectContrato" disabled>
                                <option value="1">Indefinido</option>
                                <option value="2">Fijo</option>
                                <!--<option value="3">Obra o labor</option>-->
                                <option value="4">Aprendiz</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Periodo de pago:</label>
                            <select :value="selectPeriodo" disabled>
                                <option v-for="(data,index) in arrPeriodos" :value="data.codigo">{{data.nombre}}</option>
                            </select>
                        </div>
                    </div>
                    <div class="w-50 d-flex">
                        <div class="form-control">
                            <label class="form-label">Fecha de ingreso:</label>
                            <input type="date" :value="txtFechaIngreso" disabled>
                        </div>
                        <div class="form-control" v-if="selectContrato == 3">
                            <label class="form-label">Nombre de la obra o labor:</label>
                            <input type="text" :value="txtNombreLabor" disabled>
                        </div>
                        <div class="form-control" v-if="selectContrato == 2 || selectContrato == 4">
                            <label class="form-label">Fecha de terminación:</label>
                            <input type="date" :value="txtFechaTerminacion" disabled>
                        </div>
                        <div class="form-control" v-if="selectContrato == 2">
                            <label class="form-label">Renovación automática:</label>
                            <label for="labelCheckName" class="form-switch">
                                <input type="checkbox" id="labelCheckName" v-model="isAutomatico">
                                <span></span>
                            </label>
                        </div>
                    </div>
                </div>
<?php require __DIR__.'/_vinculacion.php'; ?>
                <div class="w-100 d-flex">
                    <div class="w-50">
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label">Cargo:</label>
                                <input type="text"  :value="objCargo.nombre" disabled>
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
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
                        <div class="d-flex">
                            <input type="text" class="w-25" disabled v-model="objTercero.codigo">
                            <input type="text" v-model="objTercero.nombre" disabled>
                        </div>
                    </div>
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
                </div>
                <div class="w-100 d-flex">
                    <div class="d-flex w-50">
                        <div class="form-control">
                            <label class="form-label">Jornada laboral:</label>
                            <select :value="selectJornada" disabled>
                                <option value="1">Lunes a viernes</option>
                                <option value="2">Lunes a sábado</option>
                                <option value="3">Lunes a domingo</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Horario:</label>
                            <div class="d-flex align-items-center justify-between">
                                <input type="time" :value="txtJornadaLvInicio" disabled>
                                <span class="me-1 ms-1">-</span>
                                <input type="time" :value="txtJornadaLvFinal" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="w-50 d-flex">
                        <div class="form-control" v-if="selectJornada == 2 || selectJornada == 3">
                            <label class="form-label">Horario sábado:</label>
                            <div class="d-flex align-items-center justify-between">
                                <input type="time" :value="txtJornadaLsInicio" disabled>
                                <span class="me-1 ms-1">-</span>
                                <input type="time" :value="txtJornadaLsFinal" disabled>
                            </div>
                        </div>
                        <div class="form-control" v-if="selectJornada == 3">
                            <label class="form-label">Horario domingo:</label>
                            <div class="d-flex align-items-center justify-between">
                                <input type="time" :value="txtJornadaLdInicio" disabled>
                                <span class="me-1 ms-1">-</span>
                                <input type="time" :value="txtJornadaLdFinal" disabled>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="w-50">
                <h2 class="titulos m-0">Cumplimiento de requisitos del cargo</h2>
                <div :class="[objCargo.requisitos?.length > 0 ? 'w-50': 'd-none']">
                    <div class="overflow-auto d-flex mt-2" style="height:30vh">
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
        <h2 class="titulos m-0">Afectación presupuestal</h2>
        <div>
            <div class="d-flex">
                <div class="w-50 d-flex">
                    <div class="form-control">
                        <label class="form-label">Vinculación <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectVinculacion">
                            <option value="T">Temporal</option>
                            <option value="P">Permanente</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Presupuesto salarios <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectPttoSalario" @change="selectTipoPtto">
                            <option value="F">Funcionamiento</option>
                            <option value="I">Inversión</option>
                            <option value="G">Gastos comercialización</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Presupuesto otros pagos <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectPttoPagos" @change="selectTipoPtto">
                            <option value="F">Funcionamiento</option>
                            <option value="I">Inversión</option>
                            <option value="G">Gastos comercialización</option>
                        </select>
                    </div>
                </div>
                <div class="w-50 d-flex">
                    <div class="form-control">
                        <label class="form-label">Presupuesto parafiscales <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectPttoPara" @change="selectTipoPtto">
                            <option value="F">Funcionamiento</option>
                            <option value="I">Inversión</option>
                            <option value="G">Gastos comercialización</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Unidad ejecutora <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectUnidad">
                            <option value="-1" selected>Seleccione</option>
                            <option v-for="(data,index) in arrUnidades" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Sección presupuestal <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectSeccion">
                            <option value="-1" selected>Seleccione</option>
                            <option v-for="(data,index) in filteredSecciones" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Centro de costo <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectCentro">
                            <option value="-1" selected>Seleccione</option>
                            <option v-for="(data,index) in filteredCentros" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                        </select>
                    </div>
                </div>
            </div>
            <div v-if="selectPttoSalario == 'I'">
                <div class="d-flex">
                    <div class="d-flex w-50">
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Sector<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center colordobleclik cursor-pointer" v-model="objProyecto.sector" @dblclick="isModalRubro = true;getSearch(1,'rubros');" readonly>
                        </div>
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Programa<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center" v-model="objProyecto.programa"   readonly>
                        </div>
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Producto<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center" v-model="objProyecto.producto" readonly>
                        </div>
                    </div>
                    <div class="d-flex w-50">
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Indicador<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center" v-model="objProyecto.indicador"  readonly>
                        </div>
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Meta</label>
                            <input type="text" class="text-center" v-model="objProyecto.meta"  readonly>
                        </div>
                        <div class="form-control" >
                            <label class="form-label m-0" for="">BPIN<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center" v-model="objProyecto.bpin" readonly>
                        </div>
                    </div>
                </div>
                <div class="d-flex">
                    <div class="w-50 d-flex">
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" v-model="objProyecto.nombre" readonly>
                        </div>
                    </div>
                    <div class="w-50 d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Fuente<span class="text-danger fw-bolder">*</span></label>
                            <div class="d-flex">
                                <input type="text" class="text-center w-25 colordobleclik" v-model="objFuente.codigo" @change="getSearch(1,'fuentes',objFuente.codigo);" @dblclick="isModalFuente=true;getSearch(1,'fuentes')">
                                <input type="text" v-model="objFuente.nombre" disabled>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0">Forma de pago</h2>
        <div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Unidad ejecutora:</label>
                    <select v-model="selectPagoUnidad">
                        <option value="-1" selected>Seleccione</option>
                        <option v-for="(data,index) in arrUnidades" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Sección presupuestal:</label>
                    <select v-model="selectPagoSeccion">
                        <option value="-1" selected>Seleccione</option>
                        <option v-for="(data,index) in filteredPagoSecciones" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Centro de costo:</label>
                    <select v-model="selectPagoCentro">
                        <option value="-1" selected>Seleccione</option>
                        <option v-for="(data,index) in filteredPagoCentros" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Porcentaje:</label>
                    <div class="d-flex">
                        <input type="number" v-model="txtFormaPorcentaje">
                        <button type="button" class="btn btn-primary" @click="addFormaPago">Agregar</button>
                    </div>
                </div>
            </div>
            <div class="table-responsive overflow-auto" style="height:30vh">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Unidad ejecutora</th>
                            <th>Sección presupuestal</th>
                            <th>Centro de costo</th>
                            <th>Porcentaje</th>
                            <th>Opciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(data,index) in arrFormasPago" :key="index">
                            <td>{{data.unidad.codigo+" - "+data.unidad.nombre}}</td>
                            <td>{{data.seccion.codigo+" - "+data.seccion.nombre}}</td>
                            <td>{{data.centro.codigo+" - "+data.centro.nombre}}</td>
                            <td class="text-center">{{data.porcentaje}}%</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-danger" @click="delItem(index,3)">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                                </button>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right">Total</td>
                            <td class="text-center">{{totalFormaPorcentaje}}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="nav-content">
        <div class="d-flex">
            <div class="w-50">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">EPS:</label>
                        <div class="d-flex">
                            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objEps.cedulanit" @change="getSearch(1,'terceros',objEps.cedulanit);terceroType=2;" @dblclick="isModalTercero=true;getSearch(1,'terceros');terceroType=2">
                            <input type="text" v-model="objEps.nombre" disabled>
                        </div>
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Fecha EPS:</label>
                        <input type="date" v-model="txtFechaEps">
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">ARL:</label>
                        <div class="d-flex">
                            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objArl.cedulanit" @change="getSearch(1,'terceros',objArl.cedulanit);terceroType=3;" @dblclick="isModalTercero=true;getSearch(1,'terceros');terceroType=3">
                            <input type="text" v-model="objArl.nombre" disabled>
                        </div>
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Fecha ARL:</label>
                        <input type="date" v-model="txtFechaArl">
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">AFP:</label>
                        <div class="d-flex">
                            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objAfp.cedulanit" @change="getSearch(1,'terceros',objAfp.cedulanit);terceroType=4;" @dblclick="isModalTercero=true;getSearch(1,'terceros');terceroType=4">
                            <input type="text" v-model="objAfp.nombre" disabled>
                        </div>
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Fecha AFP:</label>
                        <input type="date" v-model="txtFechaAfp">
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Fondo de censantías:</label>
                        <div class="d-flex">
                            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objFondo.cedulanit" @change="getSearch(1,'terceros',objFondo.cedulanit);terceroType=5;" @dblclick="isModalTercero=true;getSearch(1,'terceros');terceroType=5">
                            <input type="text" v-model="objFondo.nombre" disabled>
                        </div>
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Fecha cesantías:</label>
                        <input type="date" v-model="txtFechaCesantias">
                    </div>
                </div>
            </div>
            <div class="w-50">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Pago de cesantías:</label>
                        <select v-model="selectPagoCesantias">
                            <option value="A">Anual</option>
                            <option value="M">Mensual</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Nivel de riesgo:</label>
                        <select v-model="selectRiesgo">
                            <option v-for="(data,index) in arrRiesgos" :value="data.codigo">{{data.codigo+" - "+data.tarifa+" - "+data.nombre}}</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Porcentaje salud:</label>
                        <input type="number" v-model="txtParaSaludFuncionario">
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Porcentaje pensión:</label>
                        <input type="number" v-model="txtParaPensionFuncionario">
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
                    <template v-for="(data,index) in arrObligaciones" :key="index">
                    <div class="form-control m-0 mb-1 mt-1 flex-row" v-if="data.type == 1">
                        <input type="text" :value="data.value" disabled>
                    </div>
                    </template>
                </div>
            </div>
            <div class="w-50">
                <h2 class="titulos m-0">Obligaciones empleado</h2>
                <div class="overflow-auto" style="height:50vh">
                    <template v-for="(data,index) in arrObligaciones" :key="index">
                    <div class="form-control m-0 mb-1 mt-1 flex-row" v-if="data.type == 2">
                        <input type="text" :value="data.value" disabled>
                    </div>
                    </template>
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
                        <textarea  :value="data.clausula" disabled></textarea>
                    </div>
                    <div class="form-control">
                        <label class="form-label fw-bold">Parágrafo</label>
                        <div class="d-flex">
                            <textarea  :value="data.paragrafo" disabled></textarea>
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
            <div class="form-control w-50">
                <label class="form-label">Contrato firmado:</label>
                <a target="_blank" :href="txtRutaAnexo != ''? storageUrl('uploads', 'informacion/proyectos/temp/'+txtRutaAnexo) : '#'" class="mb-3 fw-bolder" :class="[txtRutaAnexo !='' ? 'text-success' : 'text-danger']" >
                    {{ txtRutaAnexo != "" ? "Ver archivo actual" : "No hay archivo"}}
                </a>
                <input type="file" @change="uploadFile($event)" accept="application/pdf">
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>