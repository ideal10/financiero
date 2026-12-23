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

    <div ref="tabla" class="nav-tabs p-1"  style="overflow-x: auto;" >
        <div class="nav-item active" @click="showTab(1)">Tabla</div>
        <div class="nav-item"  @click="showTab(2)">Graficas</div>
        <div class="nav-item"  @click="showTab(3)">Graficas Inversion </div>
        <div class="nav-item" @click="showTab(4)"> Graficas Predictivas</div>
        <div class="nav-item" v-for="(sector, index) in arrSectoresGraficas" :key="sector.codigo" @click="seleccionarSector(sector, index + 5)"> {{ sector.nombre }}</div>
    </div>

    <div ref="rTabsContent" class="nav-tabs-content">
        <div class="nav-content active ">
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
                            <th>Compromisos por ejecutar</th>
                            <th>Cuentas por pagar</th>
                        </tr>
                    </thead>
                </table>
            </div> 
        </div>
    
        <div class="nav-content">
        
            <div class="d-flex w-100 justify-center">
                
                <div class="w-22 cursor-pointer cards " style="--card-color: #4a90c2;">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                                <path fill="#4a90c2" d="M64 32C28.7 32 0 60.7 0 96L0 416c0 35.3 28.7 64 64 64l384 0c35.3 0 64-28.7 64-64l0-224c0-35.3-28.7-64-64-64L80 128c-8.8 0-16-7.2-16-16s7.2-16 16-16l368 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L64 32zM416 272a32 32 0 1 1 0 64 32 32 0 1 1 0-64z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Definitivo </h2>
                            <h1 class="fs-3" v-if="arrGastos">{{formatonumero(arrGastos.definitivo)}}</h1>
                            <p>Total programado para el período.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards " style="--card-color: #d6b866;">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="30px" viewBox="0 0 640 640">
                                <path fill="#d6b866" d="M128 128C128 92.7 156.7 64 192 64L341.5 64C358.5 64 374.8 70.7 386.8 82.7L493.3 189.3C505.3 201.3 512 217.6 512 234.6L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 128zM336 122.5L336 216C336 229.3 346.7 240 360 240L453.5 240L336 122.5zM216 128C202.7 128 192 138.7 192 152C192 165.3 202.7 176 216 176L264 176C277.3 176 288 165.3 288 152C288 138.7 277.3 128 264 128L216 128zM216 224C202.7 224 192 234.7 192 248C192 261.3 202.7 272 216 272L264 272C277.3 272 288 261.3 288 248C288 234.7 277.3 224 264 224L216 224zM286.3 384C275 384 264.4 389.1 257.4 397.9L197.3 473C189 483.3 190.7 498.5 201 506.7C211.3 514.9 226.5 513.3 234.7 502.9L281.8 444.1L297 494.8C300 505 309.4 511.9 320 511.9L424 511.9C437.3 511.9 448 501.2 448 487.9C448 474.6 437.3 463.9 424 463.9L337.9 463.9L321.8 410.3C317.1 394.6 302.7 383.9 286.3 383.9z"/>
                            </svg>

                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Compromisos</h2>
                            <h1 class="fs-3" v-if="arrGastos">{{formatonumero(arrGastos.compromisos_actual)}}</h1>
                            <p>Total Compromisos para el periodo.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards " style="--card-color: #419278;">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-2">

                            <svg xmlns="http://www.w3.org/2000/svg"  height="30px" viewBox="0 0 640 640">
                                <path fill="#419278" d="M424 64C437.3 64 448 74.7 448 88L448 128L480 128C515.3 128 544 156.7 544 192L544 480C544 515.3 515.3 544 480 544L160 544C124.7 544 96 515.3 96 480L96 192C96 156.7 124.7 128 160 128L192 128L192 88C192 74.7 202.7 64 216 64C229.3 64 240 74.7 240 88L240 128L400 128L400 88C400 74.7 410.7 64 424 64zM160 176C151.2 176 144 183.2 144 192L144 480C144 488.8 151.2 496 160 496L480 496C488.8 496 496 488.8 496 480L496 192C496 183.2 488.8 176 480 176L160 176zM390.7 241.9C398.5 231.2 413.5 228.8 424.2 236.6C434.9 244.4 437.3 259.4 429.5 270.1L307.4 438.1C303.3 443.8 296.9 447.4 289.9 447.9C282.9 448.4 276 445.9 271.1 441L215.2 385.1C205.8 375.7 205.8 360.5 215.2 351.2C224.6 341.9 239.8 341.8 249.1 351.2L285.1 387.2L390.7 242z"/>
                            </svg>
                            
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Obligaciones</h2>
                            <h1 class="fs-3" v-if="arrGastos">{{formatonumero(arrGastos.obligacion)}}</h1>
                            <p>Total Obligaciones para el periodo.</p>
                        </div>
                    </div>   
                </div>

                <div class="w-22 cursor-pointer cards " style="--card-color: #A24401;">
                    <div class="d-flex align-items-center">
                        <div class="me-2 p-1">
                            <svg xmlns="http://www.w3.org/2000/svg"  height="35px" viewBox="0 0 640 640">
                                <path fill="#A24401" d="M128 128C128 92.7 156.7 64 192 64L341.5 64C358.5 64 374.8 70.7 386.8 82.7L493.3 189.3C505.3 201.3 512 217.6 512 234.6L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 128zM336 122.5L336 216C336 229.3 346.7 240 360 240L453.5 240L336 122.5zM192 152C192 165.3 202.7 176 216 176L264 176C277.3 176 288 165.3 288 152C288 138.7 277.3 128 264 128L216 128C202.7 128 192 138.7 192 152zM192 248C192 261.3 202.7 272 216 272L264 272C277.3 272 288 261.3 288 248C288 234.7 277.3 224 264 224L216 224C202.7 224 192 234.7 192 248zM304 324L304 328C275.2 328.3 252 351.7 252 380.5C252 406.2 270.5 428.1 295.9 432.3L337.6 439.3C343.6 440.3 348 445.5 348 451.6C348 458.5 342.4 464.1 335.5 464.1L280 464C269 464 260 473 260 484C260 495 269 504 280 504L304 504L304 508C304 519 313 528 324 528C335 528 344 519 344 508L344 503.3C369 499.2 388 477.6 388 451.5C388 425.8 369.5 403.9 344.1 399.7L302.4 392.7C296.4 391.7 292 386.5 292 380.4C292 373.5 297.6 367.9 304.5 367.9L352 367.9C363 367.9 372 358.9 372 347.9C372 336.9 363 327.9 352 327.9L344 327.9L344 323.9C344 312.9 335 303.9 324 303.9C313 303.9 304 312.9 304 323.9z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Pagos</h2>
                            <h1 class="fs-3" v-if="arrGastos">{{formatonumero(arrGastos.pagos)}}</h1>
                            <p>Total Pagos para el periodo.</p>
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

                
            <div class="w-100 justify-center m-4">
                <h2 style="text-align: center;">Comparación Acumulada Definitivo vs Compromisos vs Obligaciones vs Pagos</h2>
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart2 :gastos="arrGastos"></line-chart2>
                        </div>
                    </div>
                </div>
            </div>
            <div class="w-100 justify-center m-4">
                <h2 style="text-align: center;">Comparación Mensual Compromisos vs Obligaciones vs Pagos</h2>
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart3 :datos-mensuales="arrDatosMensuales"></line-chart3>
                        </div>
                    </div>
                </div>
            </div>
                <div class="d-flex w-100 justify-center">

                </div>   

                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;" v-if="arrGastos"> Definitivo: {{formatonumero(arrGastos.definitivo)}} </h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="d-flex w-100 justify-center">
                                    <line-chart8 :gastos="arrGastos"></line-chart8>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;" v-if="arrGastos" >Definitivo: {{formatonumero(arrGastos.definitivo)}} </h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="d-flex w-100 justify-center">
                                    <line-chart9 :gastos="arrGastos"></line-chart9>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> 

                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Acumulada Definitivo vs Compromisos vs Obligaciones vs Pagos</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart4 :datos-mensuales="arrDatosMensuales"></line-chart4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Compromisos</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart5 :datos-mensuales="arrDatosMensuales"></line-chart5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>  

                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Obligaciones</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart6 :datos-mensuales="arrDatosMensuales"></line-chart6>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia Mensual Pagos</h2>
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
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Evolución Mensual Acumulada Pagos - Velocidad del Gasto (Burn Rate)</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart12 :datos-mensuales="arrDatosMensuales"></line-chart12>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Porcentaje de Reserva Presupuestal </h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="d-flex w-100 justify-center">
                                    <line-chart13 :gastos="arrGastos"></line-chart13>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>  
                <div class="d-flex w-100 justify-center">
                    <div class="w-50 justify-center m-4">
                        <h2 style="text-align: center;">Modificaciones Presupuestales</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100">
                                    <line-chart14 :datos-mensuales="arrDatosMensuales"></line-chart14>
                                    
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>  
             
                     

        </div>

        <div class="nav-content" >

            <div class="d-flex w-100 justify-center flex-column">
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 justify-center m-4">
                        <h2 style="text-align: center;">Comparación por Sectores Definitivo vs Compromisos vs Obligaciones vs Pagos </h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="d-flex w-100 justify-center" style="margin-bottom: 90px;">
                                <div style="position: relative; width: 100%; height: 550px;">
                                    <line-chart10 :sectores="arrSectoresGraficas"></line-chart10>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex w-100 justify-center">
                    <div class="w-100 justify-center m-4">
                        <h2 style="text-align: center;">Tendencia por Sectores Definitivo vs Compromisos vs Obligaciones vs Pagos</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div style="position: relative; width: 100%; height: 550px;">
                                    <line-chart11 :sectores="arrSectoresGraficas"></line-chart11>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                                    
                  
            </div>

            
                         
        </div>

        <div class="nav-content" >

            <div class="w-100 justify-center m-4">
                <h2 style="text-align: center;">Tendencia Predictiva de la Ejecución del Gasto</h2>
                <p class="text-center"> Comportamiento mensual de compromisos, obligaciones y pagos, con proyección para los meses restantes de la vigencia.</p>
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart20  :datos="arrMesesCriticos"></line-chart20> 
                        </div>
                    </div>

                </div>
            </div>

            <div>
                <h2 style="text-align: center;" >Riesgo de Subejecución Fiscal Presupuestada</h2>
                <p style="text-align: center;" >Alerta predictiva que evalúa si una fuente específica corre el riesgo de no gastar sus recursos asignados antes del cierre de vigencia</p>
                <table class="table table-bordered table-hover mt-4" >
                    <thead>
                        <tr>
                            <th>Fuente</th>
                            <th>Presupuesto definitivo</th>
                            <th>Comprometido actual</th>
                            <th>Compromiso proyectado</th>
                            <th>Saldo proyectado</th>
                            <th>% de riesgo</th>
                            <th>Nivel de alerta</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="fuente in arrGraficasPredictivas.filter(item => item.disponible)":key="fuente.codigo">
                            <td><strong>{{ fuente.codigo }}</strong><br>{{ fuente.nombre }}</td>
                            <td>{{ formatonumero(fuente.definitivo) }}</td>
                            <td>{{ formatonumero(fuente.compromisos_actuales) }}</td>
                            <td>{{ fuente.disponible ? formatonumero(fuente.compromiso_proyectado) : 'No disponible' }}  </td>
                            <td>{{fuente.disponible ? formatonumero(fuente.saldo_proyectado): 'No disponible' }}</td>    
                            <td>{{fuente.disponible ? (100 - fuente.porcentaje_proyectado).toFixed(2) + '%' : 'No disponible'}}</td> 
                            <td>
                                <span v-if="fuente.riesgo === 'Alto'"class="badge bg-danger">Alto </span>
                                <span v-else-if="fuente.riesgo === 'Medio'"class="badge bg-warning">Medio </span>
                                <span v-else-if="fuente.riesgo === 'Bajo'"class="badge bg-success">Bajo </span>
                                <span v-else class="badge bg-secondary">No disponible </span>

                            </td> 
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex w-100 justify-center">
                <div class="w-100 justify-center m-4">
                    <h2 style="text-align: center;">Predicción de Agotamiento de Fuente</h2>
                    <div class="d-flex w-100 justify-center">
                        <div class="w-100 h-100">
                            <div class="w-100">
                                <line-chart15 :datos-agotamiento="arrDatosAgotamiento"></line-chart15>
                                <p class="text-center mt-2">Nota: Las fuentes que no aparecen en la gráfica no presentan una fecha estimada de agotamiento dentro de la vigencia {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>
                                
                            </div>
                        </div>
                    </div>
                </div>
                <div class="w-100 justify-center m-4">
                    <h2 style="text-align: center;">Alerta Predictiva de Desequilibrio entre Recaudo y Compromisos por Fuente</h2>
                     <p style="text-align: center;">Identificación de fuentes en las que los compromisos estimados podrían superar los recursos recaudados al cierre de la vigencia {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>
                    <div class="d-flex w-100 justify-center">
                        <div class="w-100 h-100">
                            <div class="w-100">
                                <line-chart16 :datos="arrDatosPredictivos"></line-chart16>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <div>
                <h2 class="text-center">Pronóstico de Necesidad de Traslado Presupuestal</h2>
                <p class="text-center"> Identificación de cuentas que podrían requerir un traslado presupuestal según la proyección de compromisos y el agotamiento estimado para la vigencia {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>

                <div class="d-flex justify-content-center flex-wrap mt-4">
                    <div v-for="cuenta in arrIndicadorTraslado" :key="cuenta.codigo" class="cards" :style="{'--card-color': cuenta.necesidad === 'Necesita traslado' ? '#dc3545' : '#caa74a'}">
                        <div class="d-flex align-items-center">
                            <div class="me-2 p-2">
                                <svg xmlns="http://www.w3.org/2000/svg" height="30px" viewBox="0 0 640 640">
                                    <path :fill="cuenta.necesidad === 'Necesita traslado' ? '#dc3545' : '#d6b866'"d="M320 576C178.6 576 64 461.4 64 320C64 178.6 178.6 64 320 64C461.4 64 576 178.6 576 320C576 461.4 461.4 576 320 576zM320 384C302.3 384 288 398.3 288 416C288 433.7 302.3 448 320 448C337.7 448 352 433.7 352 416C352 398.3 337.7 384 320 384zM320 192C301.8 192 287.3 207.5 288.6 225.7L296 329.7C296.9 342.3 307.4 352 319.9 352C332.5 352 342.9 342.3 343.8 329.7L351.2 225.7C352.5 207.5 338.1 192 319.8 192z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="fs-3 fw-bold m-0"> {{ cuenta.codigo }} - {{ cuenta.nombre}} </h2>
                                <h1 class="fs-3":class="cuenta.necesidad === 'Necesita traslado' ? 'text-danger' : 'text-warning'"> {{ cuenta.necesidad }}</h1>  
                                <p>Déficit Estimado al Cierre:{{formatonumero(cuenta.saldo_proyectado)}}</p>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <div>
                <h2 class="text-center">Predicción de Retrasos en la Ejecución de Pagos</h2>
                <p class="text-center"> Proyección de posibles disminuciones o retrasos en el ritmo de pagos.</p>
                <div class="d-flex justify-content-center flex-wrap mt-4">
                    <div v-for="fuente in arrPrediccionRetrasosPagos.filter(item => item.necesidad === 'Posible retraso')" :key="fuente.codigo" class="cards" style="--card-color: #dc3545;">
                        <div class="d-flex align-items-center">
                            <div class="me-2 p-2">
                                <svg xmlns="http://www.w3.org/2000/svg" height="30px" viewBox="0 0 640 640">
                                    <path fill="#dc3545" d="M320 576C178.6 576 64 461.4 64 320C64 178.6 178.6 64 320 64C461.4 64 576 178.6 576 320C576 461.4 461.4 576 320 576zM320 384C302.3 384 288 398.3 288 416C288 433.7 302.3 448 320 448C337.7 448 352 433.7 352 416C352 398.3 337.7 384 320 384zM320 192C301.8 192 287.3 207.5 288.6 225.7L296 329.7C296.9 342.3 307.4 352 319.9 352C332.5 352 342.9 342.3 343.8 329.7L351.2 225.7C352.5 207.5 338.1 192 319.8 192z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="fs-3 fw-bold m-0">{{ fuente.codigo }} - {{ fuente.nombre }}</h2>
                                <h1 class="fs-3 text-danger">Posible retraso</h1>
                                <p> Brecha proyectada:{{ formatonumero(fuente.brecha_proyectada) }}</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="d-flex w-100 justify-center">
                <div class="w-100 justify-center m-4">
                    <h2 style="text-align: center;">Simulador de Escenarios de Reducción del Recaudo</h2>
                    <p class="text-center">Compara si el recaudo disponible alcanza para cubrir los compromisos ante posibles reducciones del 5 %, 10 % y 15 %</p>
                    <div class="d-flex w-100 justify-center">
                        <div class="w-100 h-100">
                            <div class="w-100">
                                <line-chart17  :datos-escenarios="arrEscenariosReduccionRecaudo"></line-chart17> 
                            </div>
                        </div>

                    </div>
                    <p class="text-center mt-2">Balance positivo (Por encima de 0):El recaudo todavía alcanza para cubrir los compromisos y queda un saldo.</p>
                    <p class="text-center">Balance negativo (Por debajo de 0):El recaudo no alcanza para cubrir los compromisos; habría un déficit frente a lo comprometido.</p>
                </div>
                <div class="w-100 justify-center m-4">
                    <h2 style="text-align: center;">Análisis del impacto del recaudo en la disponibilidad presupuestal</h2>
                    <p class="text-center">Simula cómo un aumento en el recaudo podría incrementar los recursos disponibles después de cubrir los compromisos presupuestales.</p>
                    <div class="d-flex w-100 justify-center">
                        <div class="w-100 h-100">
                            <div class="w-100">
                                <line-chart18  :datos-escenarios="arrEscenariosAumentoRecaudo"></line-chart18> 
                            </div>
                        </div>

                    </div>
                </div>
            </div> 

            <div class="w-100 justify-center m-4">
                <h2 style="text-align: center;">Detección de Anomalías en la Ejecución Presupuestal</h2>
                <p class="text-center"> Identifica variaciones inusuales en los compromisos, obligaciones y pagos frente al comportamiento mensual de cada fuente.</p>
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart19  :datos-anomalias="arrIndicadorAnomalias"></line-chart19> 
                        </div>
                    </div>

                </div>
            </div>
            
            
            <div class="col-md-12">

                <div style="display: flex; justify-content: center;  gap: 150px; flex-wrap: wrap; margin: 20px auto;">
                    <div style="width: 500px; max-width: 100%;">
                        <h2 class="text-center" style="min-height: 55px;">Proyección de Compromisos Pendientes de Pago al Cierre de Vigencia</h2>
                        <p class="text-center">Estima el valor de las obligaciones que podrían permanecer pendientes de pago al finalizar la vigencia {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>
                        <div class="cards" style="width: 500px; max-width: 100%; padding: 25px; text-align: center; --card-color: #dc3545;">
                            <div class="me-2 p-2">
                                <svg xmlns="http://www.w3.org/2000/svg" height="30px" viewBox="0 0 640 640">
                                    <path fill="#dc3545" d="M142 66.2C150.5 62.3 160.5 63.7 167.6 69.8L208 104.4L248.4 69.8C257.4 62.1 270.7 62.1 279.6 69.8L320 104.4L360.4 69.8C369.4 62.1 382.6 62.1 391.6 69.8L432 104.4L472.4 69.8C479.5 63.7 489.5 62.3 498 66.2C506.5 70.1 512 78.6 512 88L512 552C512 561.4 506.5 569.9 498 573.8C489.5 577.7 479.5 576.3 472.4 570.2L432 535.6L391.6 570.2C382.6 577.9 369.4 577.9 360.4 570.2L320 535.6L279.6 570.2C270.6 577.9 257.3 577.9 248.4 570.2L208 535.6L167.6 570.2C160.5 576.3 150.5 577.7 142 573.8C133.5 569.9 128 561.4 128 552L128 88C128 78.6 133.5 70.1 142 66.2zM232 200C218.7 200 208 210.7 208 224C208 237.3 218.7 248 232 248L408 248C421.3 248 432 237.3 432 224C432 210.7 421.3 200 408 200L232 200zM208 416C208 429.3 218.7 440 232 440L408 440C421.3 440 432 429.3 432 416C432 429.3 421.3 440 408 440L232 440C218.7 440 208 429.3 208 416zM232 296C218.7 296 208 306.7 208 320C208 333.3 218.7 344 232 344L408 344C421.3 344 432 333.3 432 320C432 306.7 421.3 296 408 296L232 296z"/>
                                </svg>
                            </div>
                            <h2 class="fs-3 fw-bold m-0">Valor Estimado Pendiente de Pago</h2>
                            <h1 v-if="arrGastos">{{formatonumero(arrPagosPendientes.pagos_pendientes)}}</h1>
                            <p>Proyección al 31 de diciembre de {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>

                            <hr>

                            <div style="display: flex; justify-content: center; margin-top: 25px;">

                                <div style="width: 50%; text-align: center;">
                                    <h2 class="fs-3 fw-bold m-0">Obligaciones Proyectadas</h2>
                                    <h1 class="fs-3" v-if="arrGastos">{{formatonumero(arrPagosPendientes.total_obligaciones_proyectadas)}}</h1>
                                </div>
                                <div style="width: 50%; text-align: center;">
                                    <h2 class="fs-3 fw-bold m-0">Pagos Proyectados</h2>
                                    <h1 class="fs-3" v-if="arrGastos">{{formatonumero(arrPagosPendientes.total_pagos_proyectados)}}</h1>
                                </div>

                            </div>
                        </div>
                    </div>


                    <div style="width: 500px; max-width: 100%;">

                        <h2 class="text-center" style="min-height: 55px;">Proyección del Saldo por Apropiar al Cierre de Vigencia</h2>
                        <p class="text-center">Estima el saldo presupuestal que estaría disponible por apropiar al finalizar la vigencia {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>
                        <div class="cards" style="width: 500px; max-width: 100%; padding: 25px; text-align: center; --card-color: #556B2F;">

                            <div class="me-2 p-2">
                                <svg xmlns="http://www.w3.org/2000/svg" height="30px" viewBox="0 0 640 640">
                                    <path fill="#556B2F" d="M142 66.2C150.5 62.3 160.5 63.7 167.6 69.8L208 104.4L248.4 69.8C257.4 62.1 270.7 62.1 279.6 69.8L320 104.4L360.4 69.8C369.4 62.1 382.6 62.1 391.6 69.8L432 104.4L472.4 69.8C479.5 63.7 489.5 62.3 498 66.2C506.5 70.1 512 78.6 512 88L512 552C512 561.4 506.5 569.9 498 573.8C489.5 577.7 479.5 576.3 472.4 570.2L432 535.6L391.6 570.2C382.6 577.9 369.4 577.9 360.4 570.2L320 535.6L279.6 570.2C270.6 577.9 257.3 577.9 248.4 570.2L208 535.6L167.6 570.2C160.5 576.3 150.5 577.7 142 573.8C133.5 569.9 128 561.4 128 552L128 88C128 78.6 133.5 70.1 142 66.2zM232 200C218.7 200 208 210.7 208 224C208 237.3 218.7 248 232 248L408 248C421.3 248 432 237.3 432 224C432 210.7 421.3 200 408 200L232 200zM208 416C208 429.3 218.7 440 232 440L408 440C421.3 440 432 429.3 432 416C432 429.3 421.3 440 408 440L232 440C218.7 440 208 429.3 208 416zM232 296C218.7 296 208 306.7 208 320C208 333.3 218.7 344 232 344L408 344C421.3 344 432 333.3 432 320C432 306.7 421.3 296 408 296L232 296z"/>
                                </svg>
                            </div>

                            <h2 class="fs-3 fw-bold m-0">Saldo por Apropiar Proyectado</h2>
                            <h1 v-if="arrGastos">{{formatonumero(arrDisponibilidadProyectada.saldo_por_apropiar_proyectado)}} </h1>
                            <p>Proyección al 31 de diciembre de {{ strFechaFinal ? strFechaFinal.split('-')[0] : '' }}.</p>

                            <hr>

                            <div style="display: flex; justify-content: center; margin-top: 25px;">
                                <div style="width: 50%; text-align: center;">
                                    <h2 class="fs-3 fw-bold m-0">Saldo Actual</h2>
                                    <h1 class="fs-3"  v-if="arrGastos">{{formatonumero(arrDisponibilidadProyectada.saldo_por_apropiar_actual)}}</h1>
                                </div>
                                <div style="width: 50%; text-align: center;">
                                    <h2 class="fs-3 fw-bold m-0">Disponibilidad Proyectada</h2>
                                    <h1 class="fs-3"  v-if="arrGastos">{{formatonumero(arrDisponibilidadProyectada.disponibilidad_proyectada)}} </h1>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>

            
        </div>


        <div class="nav-content" v-for="sector in arrSectoresGraficas" :key="sector.codigo">

            <div v-if="sectorSeleccionado && sectorSeleccionado.codigo === sector.codigo" class="d-flex w-100 justify-center flex-column">

                <div class="d-flex w-100 justify-center">
                    <div class="w-100 justify-center m-4">
                        <h2 style="text-align: center;">Comparación de Definitivo vs Compromisos vs Obligaciones vs Pagos</h2>
                        <div class="d-flex w-100 justify-center">
                            <div class="w-100 h-100">
                                <div class="w-100" >
                                    <line-chart-sector :key="sector.codigo" :sector="sector"> </line-chart-sector>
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