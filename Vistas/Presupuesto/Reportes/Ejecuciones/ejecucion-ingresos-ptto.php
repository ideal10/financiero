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



    <div ref="tabla" class="opciones-tarjeta opciones-tarjeta--compacta p-1">
        <button type="button" class="opciones-tarjeta__opcion opciones-tarjeta__opcion--activa" @click="showTab(1)"><strong>Tabla</strong></button>
        <button type="button" class="opciones-tarjeta__opcion" @click="showTab(2)"><strong>Gráficas</strong></button>
        <button type="button" class="opciones-tarjeta__opcion" @click="showTab(3)"><strong>Gráficas predictivas</strong></button>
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
                
                <div class="w-22 cursor-pointer cards" style="--card-color: #4a90c2;">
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

                 <div class="w-22 cursor-pointer cards" style="--card-color: #419278;">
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

                <div class="w-22 cursor-pointer cards" style="--card-color: #d6b866;">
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

                <div class="w-22 cursor-pointer cards" style="--card-color: #3f6b8c;">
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

                <div class="w-12 cursor-pointer cards" style="--card-color: #4f345ea1;">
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
                                <div class="d-flex w-100 justify-center">
                                    <line-chart4 :resumen="arrDatosGraficas.resumen"></line-chart4>
                                </div>
                                <p style="text-align: center; font-size: 12px; margin-top: 10px;">Nota: Los valores están expresados en millones ($)</p>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Proporción del Recaudo Total frente al Saldo por Recaudar</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="d-flex w-100 justify-center">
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
                        <h2 style="text-align: center;">Tendencia Mensual Recaudo</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart7 :datos-mensuales="arrDatosGraficas.datosMensuales"></line-chart7>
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
        <div class="nav-content">
            <h2 style="text-align: center;">Pronóstico de Recaudo de Ingresos SGP a Fin de Año</h2>
        
            <div class="d-flex w-100 justify-center">
    
                <div class="w-22 cursor-pointer cards " style="--card-color: #419278;">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                                <path fill="#419278" d="M512 80c0 18-14.3 34.6-38.4 48c-29.1 16.1-72.5 27.5-122.3 30.9c-3.7-1.8-7.4-3.5-11.3-5C300.6 137.4 248.2 128 192 128c-8.3 0-16.4 .2-24.5 .6l-1.1-.6C142.3 114.6 128 98 128 80c0-44.2 86-80 192-80S512 35.8 512 80zM160.7 161.1c10.2-.7 20.7-1.1 31.3-1.1c62.2 0 117.4 12.3 152.5 31.4C369.3 204.9 384 221.7 384 240c0 4-.7 7.9-2.1 11.7c-4.6 13.2-17 25.3-35 35.5c0 0 0 0 0 0c-.1 .1-.3 .1-.4 .2c0 0 0 0 0 0s0 0 0 0c-.3 .2-.6 .3-.9 .5c-35 19.4-90.8 32-153.6 32c-59.6 0-112.9-11.3-148.2-29.1c-1.9-.9-3.7-1.9-5.5-2.9C14.3 274.6 0 258 0 240c0-34.8 53.4-64.5 128-75.4c10.5-1.5 21.4-2.7 32.7-3.5zM416 240c0-21.9-10.6-39.9-24.1-53.4c28.3-4.4 54.2-11.4 76.2-20.5c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 19.3-16.5 37.1-43.8 50.9c-14.6 7.4-32.4 13.7-52.4 18.5c.1-1.8 .2-3.5 .2-5.3zm-32 96c0 18-14.3 34.6-38.4 48c-1.8 1-3.6 1.9-5.5 2.9C304.9 404.7 251.6 416 192 416c-62.8 0-118.6-12.6-153.6-32C14.3 370.6 0 354 0 336l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 342.6 135.8 352 192 352s108.6-9.4 148.1-25.9c7.8-3.2 15.3-6.9 22.4-10.9c6.1-3.4 11.8-7.2 17.2-11.2c1.5-1.1 2.9-2.3 4.3-3.4l0 3.4 0 5.7 0 26.3zm32 0l0-32 0-25.9c19-4.2 36.5-9.5 52.1-16c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 10.5-5 21-14.9 30.9c-16.3 16.3-45 29.7-81.3 38.4c.1-1.7 .2-3.5 .2-5.3zM192 448c56.2 0 108.6-9.4 148.1-25.9c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 44.2-86 80-192 80S0 476.2 0 432l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 438.6 135.8 448 192 448z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0"> Recaudo Historico </h2>
                            <h1 class="fs-3" v-if="arrDatosPredictivos && arrDatosPredictivos.disponible">{{formatonumero(arrDatosPredictivos.totalHistorico)}}</h1>
                            <p>Total recaudado en la vigencia 2026.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards " style="--card-color: #d1a971;">
                    <div class="d-flex align-items-center" >
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 640 640">
                                <path fill="#d1a971" d="M392 176L248 176L210.7 101.5C208.9 97.9 208 93.9 208 89.9C208 75.6 219.6 64 233.9 64L406.1 64C420.4 64 432 75.6 432 89.9C432 93.9 431.1 97.9 429.3 101.5L392 176zM233.6 224L406.4 224L455.1 264.6C521.6 320 560 402 560 488.5C560 536.8 520.8 576 472.5 576L167.4 576C119.2 576 80 536.8 80 488.5C80 402 118.4 320 184.9 264.6L233.6 224zM324 288C313 288 304 297 304 308L304 312C275.2 312.3 252 335.7 252 364.5C252 390.2 270.5 412.1 295.9 416.3L337.6 423.3C343.6 424.3 348 429.5 348 435.6C348 442.5 342.4 448.1 335.5 448.1L280 448C269 448 260 457 260 468C260 479 269 488 280 488L304 488L304 492C304 503 313 512 324 512C335 512 344 503 344 492L344 487.3C369 483.2 388 461.6 388 435.5C388 409.8 369.5 387.9 344.1 383.7L302.4 376.7C296.4 375.7 292 370.5 292 364.4C292 357.5 297.6 351.9 304.5 351.9L352 351.9C363 351.9 372 342.9 372 331.9C372 320.9 363 311.9 352 311.9L344 311.9L344 307.9C344 296.9 335 287.9 324 287.9z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Recaudo Proyectado</h2>
                            <h1 class="fs-3" v-if="arrDatosPredictivos && arrDatosPredictivos.disponible">{{formatonumero(arrDatosPredictivos.totalProyectado)}}</h1>
                            <p>Total recaudo proyectado para el periodo restante de la vigencia 2026.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards " style="--card-color: #234789;">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                        <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 640 640">
                            <path fill="#234789" d="M128 128C92.7 128 64 156.7 64 192L64 448C64 483.3 92.7 512 128 512L512 512C547.3 512 576 483.3 576 448L576 192C576 156.7 547.3 128 512 128L128 128zM360 352L488 352C501.3 352 512 362.7 512 376C512 389.3 501.3 400 488 400L360 400C346.7 400 336 389.3 336 376C336 362.7 346.7 352 360 352zM336 264C336 250.7 346.7 240 360 240L488 240C501.3 240 512 250.7 512 264C512 277.3 501.3 288 488 288L360 288C346.7 288 336 277.3 336 264zM212 208C223 208 232 217 232 228L232 232L240 232C251 232 260 241 260 252C260 263 251 272 240 272L192.5 272C185.6 272 180 277.6 180 284.5C180 290.6 184.4 295.8 190.4 296.8L232.1 303.8C257.4 308 276 329.9 276 355.6C276 381.7 257 403.3 232 407.4L232 412.1C232 423.1 223 432.1 212 432.1C201 432.1 192 423.1 192 412.1L192 408.1L168 408.1C157 408.1 148 399.1 148 388.1C148 377.1 157 368.1 168 368.1L223.5 368.1C230.4 368.1 236 362.5 236 355.6C236 349.5 231.6 344.3 225.6 343.3L183.9 336.3C158.5 332 140 310.1 140 284.5C140 255.7 163.2 232.3 192 232L192 228C192 217 201 208 212 208z"/>
                        </svg>   
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Total Recaudo </h2>
                            <h1 class="fs-3" v-if="arrDatosPredictivos && arrDatosPredictivos.disponible">{{formatonumero(arrDatosPredictivos.totalRecaudo)}}</h1>
                            <p>Total estimado al finalizar la vigencia 2026.</p>
                        </div>
                    </div>   
                </div>

            </div>

            
            <div class="w-100 justify-center m-4" >
               
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart9 :datos="arrDatosPredictivos"></line-chart9>
                        </div>
                    </div>
                </div>
            </div>             

        </div>

    
    </div>

    
    
</div>

<script src="<?=URL?>/node_modules/vue/dist/vue.js"></script>

<script src="<?=URL?>/node_modules/chart.js/dist/Chart.min.js"></script>
<script src="<?=URL?>/node_modules/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js"></script>



<?php footerAdmin($data); ?>

<!--<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>-->