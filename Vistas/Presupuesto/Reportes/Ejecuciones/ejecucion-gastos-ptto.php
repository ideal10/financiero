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
        <table class="table fw-normal">
            <thead>
                
            </thead>
            <tbody ref="tablaDatos">
                <tr class="text-center bg-blue-water fw-bold">
                    <td>Rubro</td>
                    <td>Descripción</td>
                    <td>Sector</td>
                    <td>Programa</td>
                    <td>Producto</td>
                    <td>Fuente</td>
                    <td>Situación</td>
                    <td>Inicial</td>
                    <td>Adición anterior</td>
                    <td>Adición actual</td>
                    <td>Reducción anterior</td>
                    <td>Reducción actual</td>
                    <td>Crédito anterior</td>
                    <td>Crédito actual</td>
                    <td>Contracrédito anterior</td>
                    <td>Contracrédito actual</td>
                    <td>Disponibilidad anterior</td>
                    <td>Liberación de disponibilidad anterior</td>
                    <td>Disponibilidad actual</td>
                    <td>Liberación de disponibilidad actual</td>
                    <td>Total disponibilidad</td>
                    <td>Total liberación de disponibilidad</td>
                    <td>Definitivo</td>
                    <td>%</td>
                    <td>Saldo por apropiar</td>
                    <td>Compromiso anterior</td>
                    <td>Liberación de compromiso anterior</td>
                    <td>Compromiso actual</td>
                    <td>Liberación de compromiso actual</td>
                    <td>Total compromisos</td>
                    <td>Total liberación de compromisos</td>
                    <td>Compromisos definitivo</td>
                    <td>Saldo por comprometer</td>
                    <td>%</td>
                    <td>Obligaciones anteriores</td>
                    <td>Obligaciones actuales</td>
                    <td>Total obligaciones</td>
                    <td>Saldo compromisos por obligar</td>
                    <td>Pagos anteriores</td>
                    <td>Pagos actuales</td>
                    <td>Total pagos</td>
                    <td>Saldo</td>
                </tr>
            </tbody>
        </table>
    </div>
<!--     <?php getComponent("paginacion",'buscar');?> -->
<?php footerAdmin($data); ?>
