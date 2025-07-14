<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="w-50 d-flex">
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
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label mb-0" for="">Secciones:</label>
                    <div class="select-wrapper">
                        <div class="select-multiple" id="selectMultipleSecciones" data-default="1" onclick="showMultipleSelect(this)"> Seleccione</div>
                        <ul class="select-multiple-content d-none">
                            <li >
                                <label for="multipleSeccionesAll" >
                                    <input type="checkbox"  value="all" @click="filtrar(true,'','all')" onchange="getCheckMultipleSelect(this,true)" id="multipleSeccionesAll">
                                    Todos
                                </label>
                            </li>
                            <li  v-for="(data,index) in arrSecciones" :key="index">
                                <label :for="'multipleSeccionCheck'+index" >
                                    <input type="checkbox"  @click="filtrar(true,data)" onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" id="'multipleSeccionCheck'+index" :checked="data.is_checked">
                                    {{data.codigo+'-'+data.nombre}}
                                </label>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label mb-0" for="">Dependencias:</label>
                    <div class="select-wrapper">
                        <div class="select-multiple" id="selectMultipleDependencias" data-default="1" onclick="showMultipleSelect(this)"> Seleccione</div>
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
            </div>
        </div>
        <div class="d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label mb-0">Vigencia del gasto:</label>
                    <div class="select-wrapper" >
                        <div class="select-multiple" id="selectMultipleVigencias" data-default="1" onclick="showMultipleSelect(this)"> Seleccione</div>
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
                            <input type="search" placeholder="buscar" data-type="search">
                            <li>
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
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label mb-0" for="">Tipo:</label>
                    <div class="select-wrapper" >
                        <div class="select-multiple"  @change="filtrar" id="selectMultipleTipos" data-default="1,2,3" onclick="showMultipleSelect(this)"> Seleccione</div>
                        <ul class="select-multiple-content d-none">
                            <li >
                                <label for="multipleTiposAll" >
                                    <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleTiposAll">
                                    Todos
                                </label>
                            </li>
                            <li  v-for="(data,index) in arrTipos" :key="index">
                                <label :for="'multipleTipo'+index">
                                    <input type="checkbox"  @change="filtrar" onchange="getCheckMultipleSelect(this)" :value="data.codigo+'-'+data.nombre" :id="'multipleTipo'+index" :checked="data.is_checked">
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
    </div>
    <div class="table-responsive" style="height:60vh" ref="tablaDatos">
    </div>
<!--     <?php getComponent("paginacion",'buscar');?> -->
<?php footerAdmin($data); ?>
