<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Plan desarrollo territorial <span class="text-danger fw-bolder">*</span></label>
            <select v-model="pdtId">
                <option value="">Seleccione</option>
                <option v-for="item in arrPdts" :value="item.id">{{ item.nombre_pdt }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="vigencia">
                <option value="">Seleccione</option>
                <option v-for="item in arrVigencias" :value="item.vigencia">{{ item.vigencia }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Sección presupuestal</label>
            <select v-model="codigoSeccionPresupuestal">
                <option value="">Seleccione</option>
                <option v-for="item in arrSeccionesPresupuestales" :value="item.id_cc">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Dependencia</label>
            <select v-model="codigoDependencia">
                <option value="">Seleccione</option>
                <option v-for="item in arrDependencias" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>

        
        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getEstructuraPresupuestalPoai">Generar</button>
        </div>  
    </div>

    <div class="overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Linea estrategica</th>
                    <th>Sector</th>
                    <th>Programa</th>
                    <th>Subprograma</th>
                    <th>Proyecto</th>
                    <th>Producto</th>
                    <th>
                        <div class="d-flex align-items-right gap-2" style="justify-content: center;">
                            <span>Indicador producto</span>
                            <input type="checkbox" v-model="checkIndicadorProducto" @change="armarRubro">
                        </div>
                    </th>
                    <th>
                         <div class="d-flex align-items-right gap-2" style="justify-content: center;">
                            Meta
                            <input type="checkbox" v-model="checkMeta" @change="armarRubro">
                        </div>
                    </th>
                    <th>Fuente</th>
                    <th>Rubro</th>
                    <th>Valor planeación</th>
                    <th>Valor presupuesto</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrEstructuraPresupuestal" :key="index" :class="item.estado ? 'bg-green-cyan' : 'bg-transparent'">
                    <td class="text-justify">{{ item.nombre_linea_estrategica }}</td>
                    <td class="text-justify">{{ item.sector }} - {{ item.nombre_sector }}</td>
                    <td class="text-justify">{{ formatCodigo(item.programa,[2,2]) }} - {{ item.nombre_programa }}</td>
                    <td class="text-justify">{{ item.sub_programa }} - {{ item.nombre_sub_programa }}</td>
                    <td class="text-justify">{{ item.bpin_proyecto }} - {{ item.nombre_proyecto }}</td>
                    <td class="text-justify">{{ formatCodigo(item.producto,[2,2,3]) }} - {{ item.nombre_producto }}</td>
                    <td class="text-justify">{{ formatCodigo(item.indicador_producto,[2,2,3,2]) }} - {{ item.nombre_indicador_producto }}</td>
                    <td class="text-justify">{{ item.codigo_meta }} - {{ item.nombre_meta }}</td>
                    <td class="text-justify">{{ item.codigo_fuente }} - {{ item.nombre_fuente }}</td>
                    <td class="text-justify">{{ item.rubro }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor_fuente) }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor_presupuesto) }}</td>
                    <td>
                        <?php if (checkPermiso("w", "ccp-capturapresupuestoinicial")) { ?>
                            <div class="d-flex align-items-center" style="justify-content: center;">
                                <boton btn="editar" @click="showAtributos(item)">Editar</boton>
                            </div>
                        <?php } ?>  
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div v-show="isModalAtributos" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Atributos</h5>
                <button type="button" @click="isModalAtributos=false; valorPresupuesto='0'; valorPresupuestoFormat='0';" class="btn btn-close"><div></div><div></div></button>
            </div>

            <div class="modal-header">
                <p>Rubro : {{ informacionRubro }}</p>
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
                        <label class="form-label m-0" for="">Situación/Fondo <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="situacionFondos" @change="getValorPresupuesto">
                            <option value="CSF">Con situación de fondos</option>
                            <option value="SSF">Sin situación de fondos</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label m-0" for="">Tipo de vigencia <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="codigoVigenciaGasto">
                            <option v-for="item in arrVigenciasGasto" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                        </select>
                    </div>

                    <div class="form-control">                                        
                        <label class="form-label m-0" for="">Politica pública <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="codigoPoliticaPublica">
                            <option v-for="item in arrPoliticasPublicas" :value="item.codigo">{{item.codigo}} - {{ item.nombre }}</option>
                        </select>
                    </div>

                    <div class="form-control">                                        
                        <label class="form-label m-0" for="">Detalle sectorial <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="detalleSectorial">
                            <option v-for="item in arrDetallesSectorial" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                        </select>
                    </div>

                    <div class="form-control">                                        
                        <label class="form-label m-0" for="">Sectorial gastoE <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="sectorialGasto">
                            <option v-for="item in arrGastoSectorial" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-end gap-2 p-1">
                <button type="button" class="btn btn-primary" @click="saveAtributos">Guardar</button>
                <button type="button" class="btn btn-danger" @click="isModalAtributos=false; valorPresupuesto='0'; valorPresupuestoFormat='0';">Cerrar</button>
            </div>  
        </div>
    </div>
</div>

<?php footerAdmin($data);?>