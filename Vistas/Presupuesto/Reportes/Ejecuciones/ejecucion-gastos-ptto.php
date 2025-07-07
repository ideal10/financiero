<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label mb-0" for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial">
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="">Situación:</label>
                <select v-model="selectSituacion">
                    <option value="">Todo</option>
                    <option value="CSF">CSF</option>
                    <option value="SSF">SSF</option>
                </select>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label mb-0" for="">Secciones:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultipleSecciones" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleSeccionesAll" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleSeccionesAll">
                                Todos
                            </label>
                        </li>
                        <li  v-for="(data,index) in arrSecciones" :key="index">
                            <label :for="'multipleSeccionCheck'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" id="'multipleSeccionCheck'+index" :checked="data.is_checked">
                                {{data.codigo+'-'+data.nombre}}
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="">Dependencias:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultipleDependencias" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleDependenciasAll" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleDependenciasAll">
                                Todos
                            </label>
                        </li>
                        <li  v-for="(data,index) in arrDependencias" :key="index">
                            <label :for="'multipleDependenciaCheck'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" id="'multipleDependenciaCheck'+index" :checked="data.is_checked">
                                {{data.codigo+'-'+data.nombre}}
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="">Fuentes:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultipleFuentes" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleFuentesAll" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleFuentesAll">
                                Todos
                            </label>
                        </li>
                        <li  v-for="(data,index) in arrFuentes" :key="index">
                            <label :for="'multipleFuente'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" :id="'multipleFuente'+index" :checked="data.is_checked">
                                {{data.codigo+'-'+data.nombre}}
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label mb-0" for="">Vigencia del gasto:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultipleVigencias" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleVigenciasAll" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleVigenciasAll">
                                Todos
                            </label>
                        </li>
                        <li  v-for="(data,index) in arrVigencias" :key="index">
                            <label :for="'multipleVigencia'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.id+'-'+data.nombre" :id="'multipleVigencia'+index" :checked="data.is_checked">
                                {{data.id+'-'+data.nombre}}
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="">Areas:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultipleAreas" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li>
                            <label for="multipleAreasAll" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleAreasAll">
                                Todos
                            </label>
                        </li>
                        <li  v-for="(data,index) in arrAreas" :key="index">
                            <label :for="'multipleAreaCheck'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" id="'multipleAreaCheck'+index" :checked="data.is_checked">
                                {{data.codigo+'-'+data.nombre}}
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="">Tipo:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultipleTipos" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleTiposAll" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleTiposAll">
                                Todos
                            </label>
                        </li>
                        <li  v-for="(data,index) in arrTipos" :key="index">
                            <label :for="'multipleTipo'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" :id="'multipleTipo'+index" :checked="data.is_checked">
                                {{data.codigo+'-'+data.nombre}}
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="form-control justify-between">
                <div></div>
                <button type="button"  @click="generar" class="btn btn-primary">Generar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height:50vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Rubro</th>
                    <th>Descripción</th>
                    <th>Sector</th>
                    <th>Programa</th>
                    <th>Producto</th>
                    <th>Fuente</th>
                    <th>Situación de fondos</th>
                    <th>Inicial</th>
                    <th>Adición anterior</th>
                    <th>Adición actual</th>
                    <th>Total adición</th>
                    <th>Reducción anterior</th>
                    <th>Reducción actual</th>
                    <th>Total reducción</th>
                    <th>Crédito anterior</th>
                    <th>Crédito actual</th>
                    <th>Total crédito</th>
                    <th>Contracrédito anterior</th>
                    <th>Contracrédito actual</th>
                    <th>Total contracrédito</th>
                    <th>Disponibilidad anterior</th>
                    <th>Liberación de disponibilidad anterior</th>
                    <th>Disponibilidad actual</th>
                    <th>Liberación de disponibilidad actual</th>
                    <th>Total disponibilidad</th>
                    <th>Total liberación de disponibilidad</th>
                    <th>Definitivo</th>
                    <th>%</th>
                    <th>Saldo por apropiar</th>
                    <th>Compromiso anterior</th>
                    <th>Liberación de compromiso anterior</th>
                    <th>Compromiso actual</th>
                    <th>Liberación de compromiso actual</th>
                    <th>Total compromisos</th>
                    <th>Total liberación de compromisos</th>
                    <th>Compromisos definitivo</th>
                    <th>Saldo por comprometer</th>
                    <th>%</th>
                    <th>Obligaciones anteriores</th>
                    <th>Obligaciones actuales</th>
                    <th>Total obligaciones</th>
                    <th>Saldo compromisos por obligar</th>
                    <th>Pagos anteriores</th>
                    <th>Pagos actuales</th>
                    <th>Total pagos</th>
                    <th>Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    
                </tr>
            </tbody>
        </table>
    </div>
<!--     <?php getComponent("paginacion",'buscar');?> -->
<?php footerAdmin($data); ?>
