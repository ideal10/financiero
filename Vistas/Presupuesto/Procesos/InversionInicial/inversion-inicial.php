<?php headerAdmin($data); $flagMeta = isset($data['flag_meta']) ? intval($data['flag_meta']) === 1 : intval(configBasica()["meta"] ?? 0) === 1;?>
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
    </div>
    <div class="d-flex">
        <multiselect tag="sectores"  title="Sectores"  @change="cleanFiltroInversion()" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
        :options="arrSectores"  v-model="selectSectores">
            <template v-slot="{options}">
                <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'sectores'+index" :data="data">
                    {{data.codigo+'-'+data.nombre}}
                </multiselect-option>
            </template>
        </multiselect>

        <multiselect tag="programas"  title="Programas"  @change="cleanFiltroInversion('programas')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
            :options="filterProgramas"  v-model="selectProgramas" ref="programas">
            <template v-slot="{options}">
                <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'programas'+index" :data="data">
                    {{data.codigo+'-'+data.nombre}}
                </multiselect-option>
            </template>
        </multiselect>

        <multiselect tag="productos"  title="Productos"  @change="cleanFiltroInversion('productos')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
            :options="filterProductos"  v-model="selectProductos" ref="productos">
            <template v-slot="{options}">
                <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'productos'+index" :data="data">
                    {{data.codigo+'-'+data.nombre}}
                </multiselect-option>
            </template>
        </multiselect>

         <multiselect tag="indicadores"  title="Indicadores"  @change="cleanFiltroInversion('indicadores')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
            :options="filterIndicadores"  v-model="selectIndicadores" ref="indicadores">
            <template v-slot="{options}">
                <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'indicadores'+index" :data="data">
                    {{data.codigo+'-'+data.nombre}}
                </multiselect-option>
            </template>
        </multiselect>

        
        <div class="form-control justify-between text-center w-50">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getEstructuraPresupuestalPoai">Generar</button>
        </div>  
    </div>

    <div v-if="totalNoEnPlaneacion > 0" class="p-1 mt-1 mb-1 bg-warning" style="border-radius: 4px;">
        <strong>Atención:</strong> Se encontraron <strong>{{ totalNoEnPlaneacion }}</strong> rubro(s) con presupuesto inicial registrado que ya no figuran en la programación sugerida por Planeación (resaltados en amarillo). Como encargado de Presupuesto puede conservarlos, editarlos o eliminarlos si no tienen ejecución.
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
                    <th>Indicador producto</th>
                    <?php if($flagMeta){ ?>
                    <th>Meta</th>
                    <?php } ?> 
                    <th>Fuente</th>
                    <th>Rubro</th>
                    <th title="Valor sugerido desde el Banco de Proyectos en Planeación">Valor planeación</th>
                    <th title="Valor definitivo aprobado en Presupuesto Inicial">Valor presupuesto</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrEstructuraPresupuestal" :key="index" :class="item.en_planeacion === false ? 'bg-warning' : (item.estado ? 'bg-green-cyan' : 'bg-transparent')">
                    <td class="text-justify">{{ item.nombre_linea_estrategica }}</td>
                    <td class="text-justify">{{ item.sector }} - {{ item.nombre_sector }}</td>
                    <td class="text-justify">{{ formatCodigo(item.programa,[2,2]) }} - {{ item.nombre_programa }}</td>
                    <td class="text-justify">{{ item.sub_programa }} - {{ item.nombre_sub_programa }}</td>
                    <td class="text-justify">{{ item.bpin_proyecto }} - {{ item.nombre_proyecto }}</td>
                    <td class="text-justify">{{ formatCodigo(item.producto,[2,2,3]) }} - {{ item.nombre_producto }}</td>
                    <td class="text-justify">{{ formatCodigo(item.indicador_producto,[2,2,3,2]) }} - {{ item.nombre_indicador_producto }}</td>
                    <?php if($flagMeta){ ?>
                    <td class="text-justify">{{ item.codigo_meta }} - {{ item.nombre_meta }}</td>
                    <?php } ?>  
                    <td class="text-justify">
                        <div>{{ item.codigo_fuente }} - {{ item.nombre_fuente }}</div>
                        <span v-if="item.en_planeacion === false" class="badge badge-warning" title="Este rubro tiene presupuesto inicial registrado, pero ya no figura en la programación sugerida de Planeación. Puede conservarlo, editarlo o eliminarlo si no tiene ejecución.">No está en Planeación</span>
                    </td>
                    <td class="text-justify">{{ item.rubro }}</td>
                    <td class="text-right" :title="getTooltipPlaneacion(item)">{{ $formatNumber(item.valor_fuente) }}</td>
                    <td class="text-right" :title="getTooltipPresupuesto(item)">{{ $formatNumber(item.valor_presupuesto) }}</td>
                    <td>
                        <?php if (checkPermiso("w", "ccp-capturapresupuestoinicial")) { ?>
                            <div class="d-flex align-items-center gap-1" style="justify-content: center;">
                                <boton btn="editar" @click="showAtributos(item)" title="Editar valor y atributos del presupuesto inicial">Editar</boton>
                                <boton v-if="item.estado" btn="eliminar" @click="deleteAtributos(item)" title="Eliminar este rubro del presupuesto inicial (solo si no tiene ejecución)"></boton>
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
                <button type="button" @click="closeModalAtributos()" class="btn btn-close"><div></div><div></div></button>
            </div>

            <div class="modal-header">
                <div>
                    <p class="m-0"><strong>Rubro:</strong> {{ informacionRubro }}</p>
                    <p v-if="arrItem.en_planeacion !== false" class="m-0" style="font-size: 0.85em;">
                        Sugerencia de Planeación: {{ $formatNumber(arrItem.valor_fuente) }}
                        <span v-if="Number(arrItem.valor_planeacion_csf) > 0 || Number(arrItem.valor_planeacion_ssf) > 0">
                            (CSF: {{ $formatNumber(arrItem.valor_planeacion_csf) }} | SSF: {{ $formatNumber(arrItem.valor_planeacion_ssf) }})
                        </span>
                        — Presupuesto tiene la decisión final sobre valor y situación de fondos.
                    </p>
                    <p v-else class="m-0 text-danger" style="font-size: 0.85em;">
                        Este rubro no figura en la programación sugerida actual de Planeación. Puede ajustar su valor, dejarlo en 0 o eliminarlo desde la tabla si no tiene ejecución.
                    </p>
                </div>
            </div>

            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label m-0" for="">Valor presupuesto inicial <span class="text-danger fw-bolder">*</span></label>
                        <div class="form-number number-primary">
                            <span></span>
                            <input type="text" class="text-right" v-model="valorPresupuestoFormat" @input="formatInputNumber('valorPresupuestoFormat', 'valorPresupuesto')" title="Digite el valor asignado para la situación de fondos seleccionada. Si lo deja en 0 se retirará esa situación de fondos (si no tiene ejecución).">
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="form-label m-0" for="">Situación/Fondo <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="situacionFondos" @change="getValorPresupuesto" title="Seleccione si el valor corresponde a Con Situación de Fondos (CSF) o Sin Situación de Fondos (SSF)">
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
                        <label class="form-label m-0" for="">Sectorial gasto <span class="text-danger fw-bolder">*</span></label>
                        <select v-model="sectorialGasto">
                            <option v-for="item in arrGastoSectorial" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-end gap-2 p-1">
                <button type="button" class="btn btn-primary" @click="saveAtributos">Guardar</button>
                <button type="button" class="btn btn-danger" @click="closeModalAtributos()">Cerrar</button>
            </div>  
        </div>
    </div>
</div>

<?php footerAdmin($data);?>
