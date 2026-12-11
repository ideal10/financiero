<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Dependencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="codigoDependencia" @change="cambioSeleccion">
                <option value="" disabled>Seleccione</option>
                <option v-for="item in arrDependencias" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Situación/Fondo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="situacionFondos" @change="cambioSeleccion">
                <option value="CSF">Con situación de fondos</option>
                <option value="SSF">Sin situación de fondos</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia del gasto <span class="text-danger fw-bolder">*</span></label>
            <select v-model="codigoVigenciaGasto" @change="cambioSeleccion">
                <option v-for="item in arrVigenciasGasto" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="vigencia" @change="cambioSeleccion">
                <option value="" disabled>Seleccione</option>
                <option v-for="item in arrVigencias" :value="item.vigencia">{{ item.vigencia }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Cuenta CCPET:</label>
            <input type="text" class="colordobleclik cursor-pointer" readonly @dblclick="getCuentasFiltro">
        </div>

        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getCatalogoCuentas">Generar</button>
            </div>
        </div>  
    </div>

    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>CCPET</th>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Valor</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in arrCuentas" :key="index" :class="item.tipo == 'A' ? 'fw-bold' : ''">
                <td class="text-left">{{ item.codigo }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td class="text-center">{{ item.tipo }}</td>
                <td class="text-right">{{ $formatNumber(item.valor_total) }}</td>
                <td>
                    <?php if (checkPermiso("w", "ccp-capturapresupuestoinicial")) { ?>
                        <div class="d-flex align-items-center" style="justify-content: center;" v-if="item.tipo == 'C' && item.codigo_auxiliar == null">
                            <boton btn="editar" @click="getFuentesPorRubro(item.codigo, item.nombre)">Editar</boton>
                        </div>
                    <?php } ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div v-show="isModalFuentes" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Listado de fuentes</h5>
                <button type="button" @click="isModalFuentes=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-header">
                <p>{{ informacionRubro }}</p>
            </div>

            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por código o nombre de la fuente" v-model="searchFuente" @keyup="searchModal('fuentes')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="w-25">Código</th>
                                <th>Nombre</th>
                                <th>Valor</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrFuentes" :key="index">
                                <td class="text-center">{{ item.codigo }}</td>
                                <td>{{ item.nombre }}</td>
                                <td>{{ $formatNumber(item.valor_fuente) }}</td>
                                <td>
                                    <?php if (checkPermiso("w", "ccp-capturapresupuestoinicial")) { ?>
                                        <div class="d-flex align-items-center" style="justify-content: center;">
                                            <boton btn="editar" @click="getAtributosPorRubroYFuente(item)">Editar</boton>
                                        </div>
                                    <?php } ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalAtributos" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Atributos</h5>
                <button type="button" @click="isModalAtributos=false;" class="btn btn-close"><div></div><div></div></button>
            </div>

            <div class="modal-header">
                <p>{{ informacionRubro }}</p>
            </div>

            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label m-0" for="">Valor presupuesto inicial <span class="text-danger fw-bolder">*</span></label>
                        <div class="form-number number-primary">
                            <span></span>
                            <input type="text" class="text-right" v-model="valorPresupuestoFormat" @input="formatInputNumber('valorPresupuestoFormat', 'valorPresupuesto')">
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="form-label m-0" for="">Tipo de vigencia <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="codigoVigenciaGasto">
                            <option v-for="item in arrVigenciasGasto" :value="item.codigo">{{ item.nombre }}</option>
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="form-label m-0" for="">Situación/Fondo <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="situacionFondos">
                            <option value="CSF">Con situación de fondos</option>
                            <option value="SSF">Sin situación de fondos</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-end gap-2 p-1">
                <button type="button" class="btn btn-primary" @click="guardar">Guardar</button>
                <button type="button" class="btn btn-danger" @click="isModalAtributos=false; this.informacionRubro = 'Rubro: ' +  codigoCuenta;">Cerrar</button>
            </div>  
        </div>
    </div>
</div>

<div v-show="isModalFiltroCuentas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Seleccionar cuenta CCPET</h5>
                <button type="button" @click="isModalFiltroCuentas = false" class="btn btn-close">
                    <div></div><div></div>
                </button>
            </div>

            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o código" v-model="searchCuenta" @input="isCheckAll = false">
                    </div>
                </div>

                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>
                                    <div class="d-flex justify-center">
                                        <label class="form-switch">
                                            <input type="checkbox" v-model="isCheckAll" @change="changeAll()">
                                            <span></span>
                                        </label>
                                    </div>
                                </th>
                                <th>CCPET</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCuentasFiltroFiltradas" :key="index">
                                <td class="text-center">
                                    <label class="form-switch">
                                        <input type="checkbox" :checked="item.is_checked" @change="changeStatus(item.codigo)">
                                        <span></span>
                                    </label>
                                </td>
                                <td>{{ item.codigo }}</td>
                                <td>{{ item.nombre }}</td>
                            </tr>

                            <tr v-if="arrCuentasFiltroFiltradas.length == 0">
                                <td colspan="3" class="text-center">No se encontraron cuentas</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data);?>