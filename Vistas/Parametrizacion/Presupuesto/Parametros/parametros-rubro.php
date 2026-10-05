<?php headerAdmin($data); ?>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Manejo de presupuesto</div>
    <div class="nav-item" @click="showTab(2)">Visualización de rubro</div>
</div>
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <h2 class="titulos m-0 mt-3">Inversión</h2>
        <div class="form-control">
            <div class="d-flex align-items-center ">
                <label for="labelCheckOtrosMeta" class="me-2">Hasta meta: </label>
                <label for="labelCheckOtrosMeta" class="form-switch">
                    <input type="checkbox" id="labelCheckOtrosMeta" v-model="objOtros.meta">
                    <span></span>
                </label>
            </div>
        </div>
    </div>
    <div class="nav-content">
        <h2 class="titulos m-0 mt-3">Funcionamiento</h2>
        <div class="d-flex justify-between">
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckCuenta" class="me-2">Cuenta presupuestal: </label>
                    <label for="labelCheckCuenta" class="form-switch">
                        <input type="checkbox" id="labelCheckCuenta" v-model="objFuncionamiento.cuenta">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckFuenteFun" class="me-2">Fuente: </label>
                    <label for="labelCheckFuenteFun" class="form-switch">
                        <input type="checkbox" id="labelCheckFuenteFun" v-model="objFuncionamiento.fuente">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckDependencia" class="me-2">Dependencia: </label>
                    <label for="labelCheckDependencia" class="form-switch">
                        <input type="checkbox" id="labelCheckDependencia" v-model="objFuncionamiento.dependencia">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckVigencia" class="me-2">Vigencia del gasto: </label>
                    <label for="labelCheckVigencia" class="form-switch">
                        <input type="checkbox" id="labelCheckVigencia" v-model="objFuncionamiento.vigencia">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckMedioPago" class="me-2">Medio de pago: </label>
                    <label for="labelCheckMedioPago" class="form-switch">
                        <input type="checkbox" id="labelCheckMedioPago" v-model="objFuncionamiento.medio_pago">
                        <span></span>
                    </label>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0">Inversión</h2>
        <div class="d-flex justify-between">
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckSubprograma" class="me-2">Subprograma: </label>
                    <label for="labelCheckSubprograma" class="form-switch">
                        <input type="checkbox" id="labelCheckSubprograma" v-model="objInversion.subprograma">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckIndicador" class="me-2">Indicador: </label>
                    <label for="labelCheckIndicador" class="form-switch">
                        <input type="checkbox" id="labelCheckIndicador" v-model="objInversion.indicador">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckBpin" class="me-2">Bpin: </label>
                    <label for="labelCheckBpin" class="form-switch">
                        <input type="checkbox" id="labelCheckBpin" v-model="objInversion.bpin">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckMeta" class="me-2">Meta: </label>
                    <label for="labelCheckMeta" class="form-switch">
                        <input type="checkbox" id="labelCheckMeta" v-model="objInversion.meta">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckFuenteInv" class="me-2">Fuente: </label>
                    <label for="labelCheckFuenteInv" class="form-switch">
                        <input type="checkbox" id="labelCheckFuenteInv" v-model="objInversion.fuente">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckDependenciaInv" class="me-2">Dependencia: </label>
                    <label for="labelCheckDependenciaInv" class="form-switch">
                        <input type="checkbox" id="labelCheckDependenciaInv" v-model="objInversion.dependencia">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckVigenciaInv" class="me-2">Vigencia del gasto: </label>
                    <label for="labelCheckVigenciaInv" class="form-switch">
                        <input type="checkbox" id="labelCheckVigenciaInv" v-model="objInversion.vigencia">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckMedioPagoInv" class="me-2">Medio de pago: </label>
                    <label for="labelCheckMedioPagoInv" class="form-switch">
                        <input type="checkbox" id="labelCheckMedioPagoInv" v-model="objInversion.medio_pago">
                        <span></span>
                    </label>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0 mt-3">Ingresos</h2>
        <div class="d-flex justify-between">
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckCuentaIngreso" class="me-2">Cuenta presupuestal: </label>
                    <label for="labelCheckCuentaIngreso" class="form-switch">
                        <input type="checkbox" id="labelCheckCuentaIngreso" v-model="objIngreso.cuenta">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckFuenteIngreso" class="me-2">Fuente: </label>
                    <label for="labelCheckFuenteIngreso" class="form-switch">
                        <input type="checkbox" id="labelCheckFuenteIngreso" v-model="objIngreso.fuente">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckDependenciaIngreso" class="me-2">Dependencia: </label>
                    <label for="labelCheckDependenciaIngreso" class="form-switch">
                        <input type="checkbox" id="labelCheckDependenciaIngreso" v-model="objIngreso.dependencia">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckVigenciaIngreso" class="me-2">Vigencia del gasto: </label>
                    <label for="labelCheckVigenciaIngreso" class="form-switch">
                        <input type="checkbox" id="labelCheckVigenciaIngreso" v-model="objIngreso.vigencia">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <div class="d-flex align-items-center ">
                    <label for="labelCheckMedioPagoIngreso" class="me-2">Medio de pago: </label>
                    <label for="labelCheckMedioPagoIngreso" class="form-switch">
                        <input type="checkbox" id="labelCheckMedioPagoIngreso" v-model="objIngreso.medio_pago">
                        <span></span>
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>