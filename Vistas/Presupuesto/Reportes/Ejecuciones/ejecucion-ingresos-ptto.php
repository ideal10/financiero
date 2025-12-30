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
    <div class="workstation-sidebar d-flex">
        <div class="workstation-filters">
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
            <multiselect tag="secciones"  title="Secciones"  format="-"  :values="['codigo']"  :showup="['codigo','nombre']" 
                :options="arrSecciones"  v-model="selectSecciones">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'secciones'+index" :data="data">
                        {{data.codigo+'-'+data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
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
            <div class="form-control justify-between">
                <label class="form-label mb-0"></label>
                <button type="button"  @click="generar" class="btn btn-primary">Generar</button>
            </div>
        </div>
        <div class="workstation-toggle">
            <button type="button" onclick="toggleWorkstation(this)" class="h-100 btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span></span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-160q-17 0-28.5-11.5T400-200v-240L168-736q-15-20-4.5-42t36.5-22h560q26 0 36.5 22t-4.5 42L560-440v240q0 17-11.5 28.5T520-160h-80Zm40-308 198-252H282l198 252Zm0 0Z"/></svg>
            </button>
        </div>
    </div>
    <div class="workstation-display" ref="tablaDatos">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center bg-blue-water"><th colspan="10">Ejecución presupuestal de ingresos</th></tr>
                <tr class="text-center bg-blue-water">
                    <th>Rubro</th>
                    <th>Descripción</th>
                    <th>Fuente</th>
                    <th>Inicial</th>
                    <th>Adición</th>
                    <th>Reducción</th>
                    <th>Definitivo</th>
                    <th>Total recaudos</th>
                    <th>Saldo por recaudar</th>
                    <th>En ejecución %</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>
