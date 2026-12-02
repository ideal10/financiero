<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha inicial:</label>
        <input type="date" v-model="txtFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha final:</label>
        <input type="date" v-model="txtFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Dependencias:</label>
        <select v-model="selectDependencia">
            <option value="">Todas</option>
            <option v-for="(data,index) in arrDependencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Vigencia del gasto:</label>
        <select v-model="selectVigencia">
            <option v-for="(data,index) in arrVigencias" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Tipo:</label>
        <select v-model="selectTipo">
            <option value="">Todas</option>
            <option v-for="(data,index) in arrTipos" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control justify-between">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="genData()">Generar</button>
    </div>
</div>

<div ref="tabla" class="nav-tabs p-1"  style="overflow-x: auto;" >
    <div class="nav-item active" @click="showTab(1)">Tabla</div>
    <div class="nav-item"  @click="showTab(2)">Graficas</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active ">
        <div class="workstation-display" ref="tablaDatos">
            <div class="overflow-auto">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>CDP</th>
                            <th>Rubro</th>
                            <th>Descripción</th>
                            <th class="text-center">Fecha expedicion</th>
                            <th>Solicitante</th>
                            <th>Objeto</th>
                            <th>Disponibilidad</th>
                            <th>Comprometido</th>
                            <th>Saldo disponible</th>
                            <th>Obligaciones</th>
                            <th>Pagos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(data,index) in arrInfo" :key="index">
                            <td class="text-center">{{data.cdp}}</td>
                            <td class="text-nowrap">{{data.rubro}}</td>
                            <td>{{data.nombre_rubro}}</td>
                            <td class="text-center">{{data.fecha}}</td>
                            <td class="text-center">{{data.solicita}}</td>
                            <td>{{data.objeto}}</td>
                            <td class="text-right">{{data.format_cdp}}</td>
                            <td class="text-right">{{data.format_rp}}</td>
                            <td class="text-right">{{data.format_saldo}}</td>
                            <td class="text-right">{{data.format_obligacion}}</td>
                            <td class="text-right">{{data.format_egreso}}</td>
                        </tr>
                        <tr class="fw-bold text-right">
                            <td colspan="6">Total:</td>
                            <td>{{arrTotal.format_cdp}}</td>
                            <td>{{arrTotal.format_rp}}</td>
                            <td>{{arrTotal.format_saldo}}</td>
                            <td>{{arrTotal.format_egreso}}</td>
                            <td>{{arrTotal.format_obligacion}}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div> 
    </div>


    <div class="nav-content"> 
        <div class="d-flex w-100 justify-center">
            <div class="w-25 cursor-pointer cards" style="--card-color: #4a90c2;">
                <div class="d-flex align-items-center">
                    <div class="me-2 p-2">
                        <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                            <path fill="#4a90c2" d="M512 80c0 18-14.3 34.6-38.4 48c-29.1 16.1-72.5 27.5-122.3 30.9c-3.7-1.8-7.4-3.5-11.3-5C300.6 137.4 248.2 128 192 128c-8.3 0-16.4 .2-24.5 .6l-1.1-.6C142.3 114.6 128 98 128 80c0-44.2 86-80 192-80S512 35.8 512 80zM160.7 161.1c10.2-.7 20.7-1.1 31.3-1.1c62.2 0 117.4 12.3 152.5 31.4C369.3 204.9 384 221.7 384 240c0 4-.7 7.9-2.1 11.7c-4.6 13.2-17 25.3-35 35.5c0 0 0 0 0 0c-.1 .1-.3 .1-.4 .2c0 0 0 0 0 0s0 0 0 0c-.3 .2-.6 .3-.9 .5c-35 19.4-90.8 32-153.6 32c-59.6 0-112.9-11.3-148.2-29.1c-1.9-.9-3.7-1.9-5.5-2.9C14.3 274.6 0 258 0 240c0-34.8 53.4-64.5 128-75.4c10.5-1.5 21.4-2.7 32.7-3.5zM416 240c0-21.9-10.6-39.9-24.1-53.4c28.3-4.4 54.2-11.4 76.2-20.5c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 19.3-16.5 37.1-43.8 50.9c-14.6 7.4-32.4 13.7-52.4 18.5c.1-1.8 .2-3.5 .2-5.3zm-32 96c0 18-14.3 34.6-38.4 48c-1.8 1-3.6 1.9-5.5 2.9C304.9 404.7 251.6 416 192 416c-62.8 0-118.6-12.6-153.6-32C14.3 370.6 0 354 0 336l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 342.6 135.8 352 192 352s108.6-9.4 148.1-25.9c7.8-3.2 15.3-6.9 22.4-10.9c6.1-3.4 11.8-7.2 17.2-11.2c1.5-1.1 2.9-2.3 4.3-3.4l0 3.4 0 5.7 0 26.3zm32 0l0-32 0-25.9c19-4.2 36.5-9.5 52.1-16c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 10.5-5 21-14.9 30.9c-16.3 16.3-45 29.7-81.3 38.4c.1-1.7 .2-3.5 .2-5.3zM192 448c56.2 0 108.6-9.4 148.1-25.9c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 44.2-86 80-192 80S0 476.2 0 432l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 438.6 135.8 448 192 448z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="fs-3 fw-bold m-0">Total CDPS Emitidos </h2>
                        <h1 class="fs-3">{{totalCDP}}</h1>
                        <p>Cantidad CDPS emitidos en el periodo.</p>
                    </div>
                </div>   
            </div>

            <div class="w-25 cursor-pointer cards" style="--card-color: #4a90c2;">
                <div class="d-flex align-items-center">
                    <div class="me-2 p-2">
                        <svg xmlns="http://www.w3.org/2000/svg"  height="35px" viewBox="0 0 640 640">
                            <path fill="#4a90c2" d="M128 128C128 92.7 156.7 64 192 64L341.5 64C358.5 64 374.8 70.7 386.8 82.7L493.3 189.3C505.3 201.3 512 217.6 512 234.6L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 128zM336 122.5L336 216C336 229.3 346.7 240 360 240L453.5 240L336 122.5zM192 152C192 165.3 202.7 176 216 176L264 176C277.3 176 288 165.3 288 152C288 138.7 277.3 128 264 128L216 128C202.7 128 192 138.7 192 152zM192 248C192 261.3 202.7 272 216 272L264 272C277.3 272 288 261.3 288 248C288 234.7 277.3 224 264 224L216 224C202.7 224 192 234.7 192 248zM304 324L304 328C275.2 328.3 252 351.7 252 380.5C252 406.2 270.5 428.1 295.9 432.3L337.6 439.3C343.6 440.3 348 445.5 348 451.6C348 458.5 342.4 464.1 335.5 464.1L280 464C269 464 260 473 260 484C260 495 269 504 280 504L304 504L304 508C304 519 313 528 324 528C335 528 344 519 344 508L344 503.3C369 499.2 388 477.6 388 451.5C388 425.8 369.5 403.9 344.1 399.7L302.4 392.7C296.4 391.7 292 386.5 292 380.4C292 373.5 297.6 367.9 304.5 367.9L352 367.9C363 367.9 372 358.9 372 347.9C372 336.9 363 327.9 352 327.9L344 327.9L344 323.9C344 312.9 335 303.9 324 303.9C313 303.9 304 312.9 304 323.9z"/>
                        </svg>

                    </div>
                    <div>
                        <h2 class="fs-3 fw-bold m-0">Monto Total CPDS Emitidos</h2>
                        <h1 class="fs-3">{{$formatNumber(valorTotalCDP)}}</h1>
                        <p>Monto total de los CDPS emitidos en el periodo.</p>
                    </div>
                </div>   
            </div>
            <div class="w-12 cursor-pointer cards " style="--card-color: #4f345ea1;">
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
        <div class="d-flex w-100 justify-center">
            <div class="w-100 justify-center m-4">
                <h2 style="text-align: center;">Cantidad de CDPS emitidos</h2>  
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart2 :datos-mensuales="arrDatosGraficas"></line-chart2>
                        </div>
                    </div>
                </div>
            </div>

            <div class="w-100 justify-center m-4">
                <h2 style="text-align: center;">Valor de CDPS emitidos</h2>  
                <div class="d-flex w-100 justify-center">
                    <div class="w-100 h-100">
                        <div class="w-100">
                            <line-chart3 :datos-mensuales="arrDatosGraficas"></line-chart3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>    
        

</div>    

<script src="<?=URL?>/node_modules/chart.js/dist/Chart.min.js"></script>
<script src="<?=URL?>/node_modules/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js"></script>


<?php footerAdmin($data); ?>