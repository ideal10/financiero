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
                
                <div class="w-22 cursor-pointer cards">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                                <path fill="#4a90c2" d="M64 32C28.7 32 0 60.7 0 96L0 416c0 35.3 28.7 64 64 64l384 0c35.3 0 64-28.7 64-64l0-224c0-35.3-28.7-64-64-64L80 128c-8.8 0-16-7.2-16-16s7.2-16 16-16l368 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L64 32zM416 272a32 32 0 1 1 0 64 32 32 0 1 1 0-64z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Definitivo </h2>
                            <h1 class="fs-3" v-if="arrDatosGraficas.resumen">{{formatonumero(arrDatosGraficas.resumen.definitivo)}}</h1>
                            <p>Total programado para el período.</p>
                        </div>
                    </div>   
                </div>

                 <div class="w-22 cursor-pointer cards">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                                <path fill="#419278" d="M512 80c0 18-14.3 34.6-38.4 48c-29.1 16.1-72.5 27.5-122.3 30.9c-3.7-1.8-7.4-3.5-11.3-5C300.6 137.4 248.2 128 192 128c-8.3 0-16.4 .2-24.5 .6l-1.1-.6C142.3 114.6 128 98 128 80c0-44.2 86-80 192-80S512 35.8 512 80zM160.7 161.1c10.2-.7 20.7-1.1 31.3-1.1c62.2 0 117.4 12.3 152.5 31.4C369.3 204.9 384 221.7 384 240c0 4-.7 7.9-2.1 11.7c-4.6 13.2-17 25.3-35 35.5c0 0 0 0 0 0c-.1 .1-.3 .1-.4 .2c0 0 0 0 0 0s0 0 0 0c-.3 .2-.6 .3-.9 .5c-35 19.4-90.8 32-153.6 32c-59.6 0-112.9-11.3-148.2-29.1c-1.9-.9-3.7-1.9-5.5-2.9C14.3 274.6 0 258 0 240c0-34.8 53.4-64.5 128-75.4c10.5-1.5 21.4-2.7 32.7-3.5zM416 240c0-21.9-10.6-39.9-24.1-53.4c28.3-4.4 54.2-11.4 76.2-20.5c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 19.3-16.5 37.1-43.8 50.9c-14.6 7.4-32.4 13.7-52.4 18.5c.1-1.8 .2-3.5 .2-5.3zm-32 96c0 18-14.3 34.6-38.4 48c-1.8 1-3.6 1.9-5.5 2.9C304.9 404.7 251.6 416 192 416c-62.8 0-118.6-12.6-153.6-32C14.3 370.6 0 354 0 336l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 342.6 135.8 352 192 352s108.6-9.4 148.1-25.9c7.8-3.2 15.3-6.9 22.4-10.9c6.1-3.4 11.8-7.2 17.2-11.2c1.5-1.1 2.9-2.3 4.3-3.4l0 3.4 0 5.7 0 26.3zm32 0l0-32 0-25.9c19-4.2 36.5-9.5 52.1-16c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 10.5-5 21-14.9 30.9c-16.3 16.3-45 29.7-81.3 38.4c.1-1.7 .2-3.5 .2-5.3zM192 448c56.2 0 108.6-9.4 148.1-25.9c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 44.2-86 80-192 80S0 476.2 0 432l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 438.6 135.8 448 192 448z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Recaudo</h2>
                            <h1 class="fs-3" v-if="arrDatosGraficas.resumen">{{formatonumero(arrDatosGraficas.resumen.recaudo)}}</h1>
                            <p>Total recaudado para el periodo.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 576 512">
                                <path fill="#d6b866" d="M304 240l0-223.4c0-9 7-16.6 16-16.6C443.7 0 544 100.3 544 224c0 9-7.6 16-16.6 16L304 240zM32 272C32 150.7 122.1 50.3 239 34.3c9.2-1.3 17 6.1 17 15.4L256 288 412.5 444.5c6.7 6.7 6.2 17.7-1.5 23.1C371.8 495.6 323.8 512 272 512C139.5 512 32 404.6 32 272zm526.4 16c9.3 0 16.6 7.8 15.4 17c-7.7 55.9-34.6 105.6-73.9 142.3c-6 5.6-15.4 5.2-21.2-.7L320 288l238.4 0z"/>
                            </svg>
                            
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Saldo por recaudar</h2>
                            <h1 class="fs-3" v-if="arrDatosGraficas.resumen">{{formatonumero(arrDatosGraficas.resumen.saldo)}}</h1>
                            <p>Total saldo por recaudar en el periodo.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-1">
                            <svg xmlns="http://www.w3.org/2000/svg" height="35px" viewBox="0 0 512 512">
                                <path fill="#3f6b8c" d="M64 64c0-17.7-14.3-32-32-32S0 46.3 0 64L0 400c0 44.2 35.8 80 80 80l400 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L80 416c-8.8 0-16-7.2-16-16L64 64zm406.6 86.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L320 210.7l-57.4-57.4c-12.5-12.5-32.8-12.5-45.3 0l-112 112c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L240 221.3l57.4 57.4c12.5 12.5 32.8 12.5 45.3 0l128-128z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">En ejecución %</h2>
                            <h1 class="fs-3" v-if="arrDatosGraficas.resumen">{{arrDatosGraficas.resumen.porcentaje_ejecucion}}</h1>
                            <p>Porcentaje ejecutado para el periodo.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-12 cursor-pointer cards">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-1">
                            <svg xmlns="http://www.w3.org/2000/svg" height="35px" viewBox="0 0 640 640">
                                <path fill="#4f345ea1" d="M264.5 64C251.2 64 240.5 74.7 240.5 88C240.5 101.3 251.2 112 264.5 112L296.5 112L296.5 137.3C188.5 149.2 104.5 240.8 104.5 352C104.5 471.3 201.2 568 320.5 568C439.8 568 536.5 471.3 536.5 352C536.5 312.2 525.7 274.9 506.9 242.8L535.1 214.6C547.6 202.1 547.6 181.8 535.1 169.3C522.6 156.8 502.3 156.8 489.8 169.3L466.4 192.7C433.5 162.5 391.2 142.4 344.4 137.2L344.4 111.9L376.4 111.9C389.7 111.9 400.4 101.2 400.4 87.9C400.4 74.6 389.7 63.9 376.4 63.9L264.4 63.9zM344.5 248L344.5 352C344.5 365.3 333.8 376 320.5 376C307.2 376 296.5 365.3 296.5 352L296.5 248C296.5 234.7 307.2 224 320.5 224C333.8 224 344.5 234.7 344.5 248z"/>
                        </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Tiempo de Respuesta</h2>
                            <h1 class="fs-3">{{tiempoRespuesta}} s </h1>
                        </div>
                    </div>   
                </div>
            </div>

           
            
            <div class="d-flex w-100 justify-center flex-column">
                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;"> Proporción del definitivo frente al Recaudo Total  </h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart4 :resumen="arrDatosGraficas.resumen"></line-chart4>
                                    <p style="text-align: center; font-size: 12px; margin-top: 10px;">Nota: Los valores están expresados en millones ($)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Proporción del Recaudo Total frente al Saldo por Recaudar</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart5 :resumen="arrDatosGraficas.resumen"></line-chart5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>   


                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Acumulada Definitivo vs Recaudo</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart2 :datos-mensuales="arrDatosGraficas.datosMensuales"></line-chart2>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Recaudo(con info de la consulta para la tabla)</h2>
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
                        <h2 style="text-align: center;">Comparación Mensual de Definitivo vs Recaudo</h2>
                    <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart3 :datos-mensuales="arrDatosGraficas.datosMensuales"></line-chart3>
                                </div>
                            </div>
                        </div>
                    </div>

                    


                    <div class="w-30 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Recaudo</h2>
                    <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart8 :datos-mensuales="arrDatosGraficas.datosMensuales"></line-chart8>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="w-25 justify-center m-4">
                        <h2 style="text-align: center;">Gráfico de barras horizontal</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart6 :resumen="arrDatosGraficas.resumen"></line-chart6>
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