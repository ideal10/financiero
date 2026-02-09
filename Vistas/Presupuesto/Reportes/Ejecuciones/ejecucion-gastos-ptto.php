<?php headerAdmin($data); getModal("modalRubrosGastos");?>
<div v-show="isModalExcel" class="modal">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Exportar excel</h5>
                <button type="button" @click="isModalExcel=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-center flex-column p-4">
                    <app-button btn="excel" class="mb-2" @click="exportData(1)">Reporte general</app-button>
                    <app-button btn="excel" @click="exportData(2)">Reporte detallado</app-button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="workstation">
    <div class="workstation-sidebar">
        <div class="workstation-filters">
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
                    <multiselect tag="secciones"  title="Secciones"  format="-"  :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="arrSecciones"  v-model="selectSecciones">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'secciones'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                </div>
                <div class="w-50 d-flex">
                    <multiselect tag="dependencias"  title="Dependencias"  format="-" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="filterDependencias"  v-model="selectDependencias">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'dependencias'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="vigencia"  title="Vigencia del gasto"  format="-"  :values="['id']"  :showup="['id','nombre']" 
                        :options="arrVigencias"  v-model="selectVigencias">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'vigencia'+index" :data="data">
                                {{data.id+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <div class="form-control">
                        <label class="form-label mb-0" for="">Situación:</label>
                        <select v-model="selectSituacion">
                            <option value="">Todo</option>
                            <option value="CSF">CSF</option>
                            <option value="SSF">SSF</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="d-flex" v-if="flagInversion">
                <div class="w-50 d-flex">
                    <multiselect tag="tipos"  title="Tipo"  format="-" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="arrTipos"  v-model="selectTipos">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'tipos'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="sectores"  title="Sectores"  @change="cleanFiltroInversion()" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                    :options="arrSectores"  v-model="selectSectores">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'sectores'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="programas"  title="Programas"  @change="cleanFiltroInversion('programas')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="filterProgramas"  v-model="selectProgramas">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'programas'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    
                </div>
                <div class="w-50 d-flex">
                    <multiselect tag="productos"  title="Productos"  @change="cleanFiltroInversion('productos')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="filterProductos"  v-model="selectProductos">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'productos'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="indicadores"  title="Indicadores"  @change="cleanFiltroInversion('indicadores')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="filterIndicadores"  v-model="selectIndicadores">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'indicadores'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="metas"  title="Metas"  format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="filterMetas"  v-model="selectMetas">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'metas'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                </div>
            </div>
            <div class="d-flex">
                <div class="w-50 d-flex">
                    <multiselect tag="tipos"  v-if="!flagInversion" title="Tipo"  format="-" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="arrTipos"  v-model="selectTipos">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'tipos'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="fuentes"  title="Fuentes"  format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="arrFuentes"  v-model="selectFuentes">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'fuentes'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                    <multiselect tag="clasificadores"  title="Clasificadores"  format="-" :values="['id']"  :showup="['id','nombre']" 
                        :options="arrClasificadores"  v-model="selectClasificadores">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'clasificadores'+index" :data="data">
                                {{data.id+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                </div>
                <div class="w-50 d-flex">
                    <div class="form-control">
                        <label class="form-label mb-0" for="">Rubro inicial:</label>
                        <input type="input" v-model="strCuentaInicial" class="bg-warning cursor-pointer" @dblclick="modalRubrosGastos = true;getCuentasCcpet();selectTipoRango=1">
                    </div>
                    <div class="form-control">
                        <label class="form-label mb-0" for="">Rubro final:</label>
                        <input type="input" v-model="strCuentaFinal" class="bg-warning cursor-pointer" @dblclick="modalRubrosGastos = true;getCuentasCcpet();selectTipoRango=2">
                    </div> 
                    <div class="form-control justify-end">
                        <div></div>
                        <button type="button"  @click="generar" class="btn btn-primary">Generar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <app-button btn="filtro" class="w-100 d-flex justify-center mt-2" onclick="toggleWorkstation(this)">Filtros</app-button>
    <div class="workstation-display" ref="tablaDatos">
        <table class="table fw-normal">
                <thead>
                    <tr class="text-center bg-blue-water"><th colspan="19">Ejecución presupuestal de gastos</th></tr>
                    <tr class="text-center bg-blue-water">
                        <th>Rubro</th>
                        <th>Descripción</th>
                        <th>Inicial</th>
                        <th>Adición</th>
                        <th>Reducción</th>
                        <th>Crédito</th>
                        <th>Contracrédito</th>
                        <th>Definitivo</th>
                        <th>Disponibilidad</th>
                        <th>Compromisos</th>
                        <th>% Compromisos</th>
                        <th>Obligaciones</th>
                        <th>Pagos</th>
                        <th>% Pagos</th>
                        <th>Saldo por disponer</th>
                        <th>Saldo por comprometer</th>
                        <th>Cuentas por pagar</th>
                        <th>Compromisos por ejecutar</th>
                    </tr>
                </thead>
        </table>
    </div>  
</div>
<?php footerAdmin($data); ?>
