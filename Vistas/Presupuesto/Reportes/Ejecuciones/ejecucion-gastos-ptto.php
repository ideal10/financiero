<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label " for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Dependencias:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultiple1" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleCheckAll1" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleCheckAll1">
                                Todos
                            </label>
                        </li>
                        <!-- <li  v-for="(data,index) in arrTipos" :key="index">
                            <label :for="'multipleCheck'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" id="'multipleCheck'+index" :checked="data.is_checked">
                            </label>
                        </li> -->
                    </ul>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Secciones:</label>
                <select></select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Situación:</label>
                <select>
                    <option value="">Todo</option>
                    <option value="csf">CSF</option>
                    <option value="ssf">SSF</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Vigencia del gasto:</label>
                <select>
                    <option value="">Todo</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Tipo:</label>
                <select>
                    <option value="">Todo</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fuentes:</label>
                <div class="select-wrapper">
                    <div class="select-multiple" id="selectMultiple1" onclick="showMultipleSelect(this)"> Seleccione</div>
                    <ul class="select-multiple-content d-none">
                        <li >
                            <label for="multipleCheckAll1" >
                                <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleCheckAll1">
                                Todos
                            </label>
                        </li>
                        <!-- <li  v-for="(data,index) in arrTipos" :key="index">
                            <label :for="'multipleCheck'+index" >
                                <input type="checkbox"  onchange="getCheckMultipleSelect(this)" id="'multipleCheck'+index" :checked="data.is_checked">
                            </label>
                        </li> -->
                    </ul>
                </div>
            </div>
            <div class="form-control justify-between">
                <div></div>
                <button type="button"  class="btn btn-primary">Buscar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nómina aprobada</th>
                    <th>CC/NIT</th>
                    <th>Nombre</th>
                    <th>Banco</th>
                    <th>Cuenta</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Opciones</th>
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
