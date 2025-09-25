<?php headerAdmin($data)?>
<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Presupuesto</div>
    <div class="nav-item" @click="showTab(2)">Control de fuentes</div>
</div>
<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <h2 class="titulos m-0">Información general</h2>
        <div class="d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Fecha de ingreso <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="date" v-model="strFecha">
                </div>
            </div>
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Acto administrativo <span class="text-danger fw-bolder">*</span>:</label>
                    <div class="d-flex">
                        <select v-model="selectActo"></select>
                        <input type="text" :value="intValorActo" class="text-right" disabled>
                    </div>
                </div>
                <div class="form-control">
                    <label for="labelCheckName3" class="me-2">Finalizar: </label>
                    <div class="d-flex">
                        <label for="labelCheckName3" class="form-switch">
                            <input type="checkbox" id="labelCheckName3" v-model="isFinalizar">
                            <span></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0">Cuenta CCPET y clasificadores complementarios</h2>
        <div class="d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Rubro <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" v-model="strRubro" placeholder="Programático-BPIM-fuente-dependencia-vigencia del gasto-medio de pago">
                </div>
                <div class="form-control">
                    <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="selectTipoCuenta">
                        <option value="-1">Seleccione</option>
                        <option value="I">Ingresos</option>
                        <option value="G">Gastos</option>
                    </select>
                </div>
            </div>
            <div class="w-50 d-flex">
                <div class="form-control" v-show="selectTipoCuenta == 'G'">
                    <label class="form-label">Tipo de gasto <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="selectTipoGasto">
                        <option value="1">Funcionamiento</option>
                        <option value="2">Servicio a la deuda</option>
                        <option value="3">Inversión</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Sección <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="selectSeccion">
                        <option value="-1">Seleccione</option>
                        <option value="I">Ingresos</option>
                        <option value="G">Gastos</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Dependencia <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="selectDependencia">
                        <option value="-1">Seleccione</option>
                        <option value="I">Ingresos</option>
                        <option value="G">Gastos</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="selectMedioPago">
                        <option value="-1">Seleccione</option>
                        <option value="I">Ingresos</option>
                        <option value="G">Gastos</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Vigencia de gasto <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="selectVigenciaGasto">
                        <option value="-1">Seleccione</option>
                        <option value="I">Ingresos</option>
                        <option value="G">Gastos</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control" v-show="selectTipoGasto !=3">
                <label class="form-label">Área <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectArea"></select>
            </div>
            <div class="form-control" v-show="selectTipoGasto !=3">
                <label class="form-label" for="">Cuenta presupuestal <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25"  v-model="objCuenta.codigo" >
                    <input type="text" disabled readonly v-model="objCuenta.nombre">
                </div>
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Proyecto <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25"  v-model="objProyecto.codigo" >
                    <input type="text" disabled readonly v-model="objProyecto.nombre">
                </div>
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Programático <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25"  v-model="objProgramatico.codigo" >
                    <input type="text" disabled readonly v-model="objProgramatico.nombre">
                </div>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fuente <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25" v-model="objFuente.codigo">
                    <input type="text" v-model="objFuente.nombre" disabled readonly>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text">
                    <button type="button" class="btn btn-primary">Agregar</button>
                </div>
            </div>
        </div>
        <div class="overflow-auto max-vh-50 overflow-x-hidden " >
            <table class="table table-hover fw-normal">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Tercero</th>
                        <th>Nombre tercero</th>
                        <th>Fecha inicio</th>
                        <th>Fecha fin</th>
                        <th>Tipo contrato</th>
                        <th>Renovación automática</th>
                        <th>Cargo</th>
                        <th>Salario</th>
                        <th>Periodo de pago</th>
                    </tr>
                </thead>
                <tbody>
                    <tr></tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content"></div>
</div>
<?php footerAdmin($data)?>