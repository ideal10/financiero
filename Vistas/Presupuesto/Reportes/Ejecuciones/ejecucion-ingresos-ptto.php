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
                <div class="d-flex w-50">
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
                <div class="d-flex w-50">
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
            <div class="d-flex">
                <div class="d-flex w-50">
                    <multiselect tag="fuentes"  title="Fuentes"  format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                        :options="arrFuentes"  v-model="selectFuentes">
                        <template v-slot="{options}">
                            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'fuentes'+index" :data="data">
                                {{data.codigo+'-'+data.nombre}}
                            </multiselect-option>
                        </template>
                    </multiselect>
                </div>
                <div class="d-flex w-50">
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
            </div>
        </div>
    </div>
    <app-button btn="filtro" class="w-100 d-flex justify-center mt-2" onclick="toggleWorkstation(this)"></app-button>



    <div ref="tabla" class="nav-tabs p-1">
        <div class="nav-item active" @click="showTab(1)">Tabla</div>
        <div class="nav-item"  @click="showTab(2)">Graficas</div>
    </div>
    
    <div ref="rTabsContent" class="nav-tabs-content">
        <div class="nav-content active ">
            <div class="workstation-display" ref="tablaDatos">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center bg-blue-water"><th colspan="10">Ejecución presupuestal de ingresos</th></tr>
                        <tr class="text-center bg-blue-water">
                            <th>Rubro</th>
                            <th>Descripción</th>
                            <th>Inicial</th>
                            <th>Adición</th>
                            <th>Reducción</th>
                            <th>Definitivo</th>
                            <th>Recaudo</th>
                            <th>Saldo por recaudar</th>
                            <th>En ejecución %</th>
                        </tr>
                    </thead>
                </table>
            </div>  
        </div>
    
        
        <div class="nav-content">
        
            <div class="d-flex w-100 justify-center">
                
                <div class="w-25 cursor-pointer cards mb-3 ">
                    <div class="d-flex align-items-center p-2">
                        <div class="me-2 p-2">
                        <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 576 512">
                            <path fill="#194ec0" d="M64 0C28.7 0 0 28.7 0 64L0 448c0 35.3 28.7 64 64 64l256 0c35.3 0 64-28.7 64-64l0-19.3c-2.7 1.1-5.4 2-8.2 2.7l-60.1 15c-3 .7-6 1.2-9 1.4c-.9 .1-1.8 .2-2.7 .2l-64 0c-6.1 0-11.6-3.4-14.3-8.8l-8.8-17.7c-1.7-3.4-5.1-5.5-8.8-5.5s-7.2 2.1-8.8 5.5l-8.8 17.7c-2.9 5.9-9.2 9.4-15.7 8.8s-12.1-5.1-13.9-11.3L144 381l-9.8 32.8c-6.1 20.3-24.8 34.2-46 34.2L80 448c-8.8 0-16-7.2-16-16s7.2-16 16-16l8.2 0c7.1 0 13.3-4.6 15.3-11.4l14.9-49.5c3.4-11.3 13.8-19.1 25.6-19.1s22.2 7.8 25.6 19.1l11.6 38.6c7.4-6.2 16.8-9.7 26.8-9.7c15.9 0 30.4 9 37.5 23.2l4.4 8.8 8.9 0c-3.1-8.8-3.7-18.4-1.4-27.8l15-60.1c2.8-11.3 8.6-21.5 16.8-29.7L384 203.6l0-43.6-128 0c-17.7 0-32-14.3-32-32L224 0 64 0zM256 0l0 128 128 0L256 0zM549.8 139.7c-15.6-15.6-40.9-15.6-56.6 0l-29.4 29.4 71 71 29.4-29.4c15.6-15.6 15.6-40.9 0-56.6l-14.4-14.4zM311.9 321c-4.1 4.1-7 9.2-8.4 14.9l-15 60.1c-1.4 5.5 .2 11.2 4.2 15.2s9.7 5.6 15.2 4.2l60.1-15c5.6-1.4 10.8-4.3 14.9-8.4L512.1 262.7l-71-71L311.9 321z"/>
                        </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Definitivo </h2>
                            <h1 class="fs-3" v-if="arrExportData.resumen">{{formatonumero(arrExportData.resumen.definitivo)}}</h1>
                            <p>Total programado para el período.</p>
                        </div>
                    </div>   
                </div>

                 <div class="w-25 cursor-pointer cards mb-3 ">
                    <div class="d-flex align-items-center p-2">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                                <path fill="#194ec0" d="M240.1 4.2c9.8-5.6 21.9-5.6 31.8 0l171.8 98.1L448 104l0 .9 47.9 27.4c12.6 7.2 18.8 22 15.1 36s-16.4 23.8-30.9 23.8L32 192c-14.5 0-27.2-9.8-30.9-23.8s2.5-28.8 15.1-36L64 104.9l0-.9 4.4-1.6L240.1 4.2zM64 224l64 0 0 192 40 0 0-192 64 0 0 192 48 0 0-192 64 0 0 192 40 0 0-192 64 0 0 196.3c.6 .3 1.2 .7 1.8 1.1l48 32c11.7 7.8 17 22.4 12.9 35.9S494.1 512 480 512L32 512c-14.1 0-26.5-9.2-30.6-22.7s1.1-28.1 12.9-35.9l48-32c.6-.4 1.2-.7 1.8-1.1L64 224z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Recaudo</h2>
                            <h1 class="fs-3" v-if="arrExportData.resumen">{{formatonumero(arrExportData.resumen.recaudo)}}</h1>
                            <p>Total recaudado para el periodo.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-25 cursor-pointer cards mb-3 ">
                    <div class="d-flex align-items-center p-2">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 384 512">
                                <path fill="#194ec0" d="M64 0C28.7 0 0 28.7 0 64L0 448c0 35.3 28.7 64 64 64l256 0c35.3 0 64-28.7 64-64l0-288-128 0c-17.7 0-32-14.3-32-32L224 0 64 0zM256 0l0 128 128 0L256 0zM64 80c0-8.8 7.2-16 16-16l64 0c8.8 0 16 7.2 16 16s-7.2 16-16 16L80 96c-8.8 0-16-7.2-16-16zm0 64c0-8.8 7.2-16 16-16l64 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-64 0c-8.8 0-16-7.2-16-16zm128 72c8.8 0 16 7.2 16 16l0 17.3c8.5 1.2 16.7 3.1 24.1 5.1c8.5 2.3 13.6 11 11.3 19.6s-11 13.6-19.6 11.3c-11.1-3-22-5.2-32.1-5.3c-8.4-.1-17.4 1.8-23.6 5.5c-5.7 3.4-8.1 7.3-8.1 12.8c0 3.7 1.3 6.5 7.3 10.1c6.9 4.1 16.6 7.1 29.2 10.9l.5 .1s0 0 0 0s0 0 0 0c11.3 3.4 25.3 7.6 36.3 14.6c12.1 7.6 22.4 19.7 22.7 38.2c.3 19.3-9.6 33.3-22.9 41.6c-7.7 4.8-16.4 7.6-25.1 9.1l0 17.1c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-17.8c-11.2-2.1-21.7-5.7-30.9-8.9c0 0 0 0 0 0c-2.1-.7-4.2-1.4-6.2-2.1c-8.4-2.8-12.9-11.9-10.1-20.2s11.9-12.9 20.2-10.1c2.5 .8 4.8 1.6 7.1 2.4c0 0 0 0 0 0s0 0 0 0s0 0 0 0c13.6 4.6 24.6 8.4 36.3 8.7c9.1 .3 17.9-1.7 23.7-5.3c5.1-3.2 7.9-7.3 7.8-14c-.1-4.6-1.8-7.8-7.7-11.6c-6.8-4.3-16.5-7.4-29-11.2l-1.6-.5s0 0 0 0c-11-3.3-24.3-7.3-34.8-13.7c-12-7.2-22.6-18.9-22.7-37.3c-.1-19.4 10.8-32.8 23.8-40.5c7.5-4.4 15.8-7.2 24.1-8.7l0-17.3c0-8.8 7.2-16 16-16z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Saldo por recaudar</h2>
                            <h1 class="fs-3" v-if="arrExportData.resumen">{{formatonumero(arrExportData.resumen.saldo)}}</h1>
                            <p>Total saldo por recaudar en el periodo.</p>
                        </div>
                    </div>   
                </div>

                 <div class="w-25 cursor-pointer cards mb-3 ">
                    <div class="d-flex align-items-center p-4">
                        <div class="me-2 p-1">
                            <svg xmlns="http://www.w3.org/2000/svg"  height="35px" viewBox="0 0 384 512" >
                                <path fill="#194ec0" d="M374.6 118.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0l-320 320c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0l320-320zM128 128A64 64 0 1 0 0 128a64 64 0 1 0 128 0zM384 384a64 64 0 1 0 -128 0 64 64 0 1 0 128 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">En ejecución %</h2>
                            <h1 class="fs-3" v-if="arrExportData.resumen">{{arrExportData.resumen.porcentaje_ejecucion}}</h1>
                            <p>Porcentaje ejecutado para el periodo.</p>
                        </div>
                    </div>   
                </div>
            </div>

           
            
            <div class="d-flex w-100 justify-center flex-column">
                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de Pastel: Proporción de Recaudado Total frente al Presupuestado Total</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart4 :resumen="arrExportData.resumen"></line-chart4>
                                    <p style="text-align: center; font-size: 12px; margin-top: 10px;">Nota: Los valores están expresados en millones ($)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de Doughnutt: Proporción de Recaudado Total frente Saldo Total</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart5 :resumen="arrExportData.resumen"></line-chart5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>   


                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de Líneas: Tendencia Mensual</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart2 :datos-mensuales="arrDatosMensuales"></line-chart2>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de Líneas: Tendencia Mensual Recaudo</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart7 :datos-mensuales="arrDatosMensuales"></line-chart7>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>   

                <div class="d-flex w-100 justify-center">

                <div class="w-45 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de Barras: Comparación Mensual de Presupuestado vs Recaudado</h2>
                    <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart3 :datos-mensuales="arrDatosMensuales"></line-chart3>
                                </div>
                            </div>
                        </div>
                    </div>

                    


                    <div class="w-30 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de Barras: Tendencia Mensual Recaudo</h2>
                    <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart8 :datos-mensuales="arrDatosMensuales"></line-chart8>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="w-25 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de barras horizontal</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart6 :resumen="arrExportData.resumen"></line-chart6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>   
             
            </div>               

        </div>

    
    </div>

    
    
</div>

<script src="https://cdn.jsdelivr.net/npm/vue@2.5.16/dist/vue.js"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@0.7.0"></script>



<?php footerAdmin($data); ?>

<!--<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>-->
