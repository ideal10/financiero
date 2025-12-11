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
                <option value="" disabled>Seleccione</option>
                <option value="CSF">Con situación de fondos</option>
                <option value="SSF">Sin situación de fondos</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia del gasto <span class="text-danger fw-bolder">*</span></label>
            <select v-model="codigoVigenciaGasto" @change="cambioSeleccion">
                <option value="" disabled>Seleccione</option>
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

        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getCatalogoCuentas">Generar presupuesto inicial</button>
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
                            <boton btn="editar" @click="getCuentasAuxiliares(item.rubro)">Editar</boton>
                        </div>
                    <?php } ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data);?>