    <?php

    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
    require 'comun.inc';
    require 'funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION)) {
        header("location: index.php");
    }
    $linkbd = conectar_v7();
    $linkbd->set_charset("utf8");
    cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
    date_default_timezone_set("America/Bogota");
    if (!checkPermisoLegacy("w", "acti-buscaterceros.php")) {
    header("location: index2");
    die();
}
    ?>
    <!DOCTYPE>
    <html lang=es>

    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
        <meta name="viewport" content="user-scalable=no">
        <title>IDEAL 10 SAS - Activos fijos</title>
        <link href="favicon.ico" rel="shortcut icon" />
        <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
        <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
        <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
        <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
        <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
        <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
        <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
        <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>

        <style>
            .w-96 {
                width: 96% !important;
            }
        </style>
    </head>

    <body>
        <div class="d-flex" style="height:100vh">
        <?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
        <div class="w-100 content-display">
        <?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

        <section id="myapp" v-cloak>
            <input type="hidden" value="1" ref="pageType">

            <div class="loading-container" v-show="isLoading">
                <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.reload()">
                        <span>Nuevo</span>
                        <svg viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="saveCreate()">
                        <span>Guardar</span>
                        <svg viewBox="0 -960 960 960">
                            <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='acti-buscaterceros'">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                            <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('acti-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                        </svg>
                    </button>
                </div>
                	<?php getTemplateLegacy('legacyMenuSearch'); ?>
                </div>
            </nav>
            <article>
                <div ref="rTabs" class="nav-tabs bg-white p-1">
                    <div class="nav-item" :class="infoTercero == true ? 'active' : ''" @click="infoTercero=true;infoBancario=false;">Información tercero</div>
                    <div class="nav-item" :class="infoTercero == false ? 'active' : ''" @click="infoTercero=false;infoBancario=true;">Información bancaria</div>
                </div>

                <div class="bg-white" v-show="infoTercero">
                    <div>
                        <h2 class="titulos m-0">Creación de tercero</h2>
                        <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>

                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Tipo persona<span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="persona">
                                    <option value="">Seleccione</option>
                                    <option v-for="persona in personas" :key="persona" :value="persona">{{ persona.nombre }}</option>
                                </select>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Regimen<span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="regimen">
                                    <option value="">Seleccione</option>
                                    <option v-for="regimen in regimenes" :key="regimen" :value="regimen">{{ regimen.nombre }}</option>
                                </select>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Tipo documento<span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="tipoDocumento">
                                    <option value="">Seleccione</option>
                                    <option v-for="documento in documentos" :key="documento" :value="documento" v-if="documento.personaId == persona.personaId">{{ documento.nombre }}</option>
                                </select>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Documento<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="number" v-model="documento" @change="validateDocument(documento)" placeholder="digitar sin puntos ni digito de verificación">
                            </div>

                            <div class="form-control justify-between w-15">
                                <label for=""></label>
                                <input type="text" v-model="digitoVerificacion" readonly>
                            </div>
                        </div>

                        <div class="d-flex w-96">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Primer nombre<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="datos.primerNombre" :disabled="persona.personaId == 1">
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Segundo nombre:</label>
                                <input type="text" v-model="datos.segundoNombre" :disabled="persona.personaId == 1">
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Primer apellido<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="datos.primerApellido" :disabled="persona.personaId == 1">
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Segundo apellido:</label>
                                <input type="text" v-model="datos.segundoApellido" :disabled="persona.personaId == 1">
                            </div>
                        </div>

                        <div class="d-flex w-96">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Razón social<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="datos.razonsocial" :disabled="persona.personaId == 2">
                            </div>
                        </div>

                        <div class="d-flex w-96">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Dirección<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="datos.direccion">
                            </div>

                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Telefono:</label>
                                <input type="number" v-model="datos.telefono">
                            </div>

                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Celular:</label>
                                <input type="number" v-model="datos.celular">
                            </div>
                        </div>

                        <div class="d-flex w-96">
                            <div class="form-control">
                                <label class="form-label m-0" for="">E-mail:</label>
                                <input type="email" v-model="datos.email" placeholder="usuario@gmail.com">
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Pagina web:</label>
                                <input type="text" v-model="datos.paginaWeb">
                            </div>
                        </div>

                        <div class="d-flex w-96">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Departamento:<span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="departamento">
                                    <option value="">Seleccione</option>
                                    <option v-for="departamento in departamentos" :key="departamento" :value="departamento">{{ departamento.nombre }}</option>
                                </select>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Municipio<span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="municipio">
                                    <option value="">Seleccione</option>
                                    <option v-for="municipio in municipios" :key="municipio" :value="municipio" v-if="municipio.departamentoId == departamento.departamentoId">{{ municipio.nombre }}</option>
                                </select>
                            </div>

                            <div class="form-control flex-row align-items-center w-50">
                                <label for=""></label>
                                <label class="form-label m-0" for="">Tipo tercero<span class="text-danger fw-bolder">*</span>:</label>
                            </div>

                            <div class="form-control flex-row align-items-center">
                                <label class="form-label m-0" for="">Contribuyente:</label>
                                <input type="checkbox" v-model="datos.contribuyente">
                            </div>

                            <div class="form-control flex-row align-items-center">
                                <label class="form-label m-0" for="">Proveedor:</label>
                                <input type="checkbox" v-model="datos.proveedor">
                            </div>

                            <div class="form-control flex-row align-items-center">
                                <label class="form-label m-0" for="">Empleado:</label>
                                <input type="checkbox" v-model="datos.empleado">
                            </div>

                        </div>

                    </div>

                </div>

                <div class="bg-white" v-show="infoBancario">
                    <div>
                        <h2 class="titulos m-0">Creación de bancos</h2>
                        <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>

                        <div class="d-flex">
                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Tipo de cuenta:<span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="tipoCuenta">
                                    <option value="">Seleccione</option>
                                    <option value="Ahorros">Ahorros</option>
                                    <option value="Corriente">Corriente</option>
                                </select>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Banco<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="banco.nombre" @dblclick="modalBanco = true;" class="colordobleclik" readonly>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Número de cuenta<span class="text-danger fw-bolder">*</span>:</label>
                                <input type="number" v-model="numeroCuenta" placeholder="Número de cuenta sin puntos ni guiones">
                            </div>

                            <div class="form-control justify-between w-25">
                                <label for=""></label>
                                <button type="button" class="btn btn-primary" @click="agregarBanco()">Agregar cuenta</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Tipo cuenta</th>
                                        <th>Banco</th>
                                        <th>Número de cuenta</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(banco,index) in listaBancos" :key="index">
                                        <td class="text-center">{{banco.tipoCuenta}}</td>
                                        <td>{{banco.nombreBanco}}</td>
                                        <td class="text-center">{{banco.numeroCuenta}}</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm m-1" @click="deleteBanco(index)">
                                                Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </article>

            <!-- modales -->
            <div v-show="modalBanco" class="modal">
                <div class="modal-dialog modal-lm">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Listado de bancos</h5>
                            <button type="button" @click="modalBanco=false;" class="btn btn-close">
                                <div></div>
                                <div></div>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" v-model="txtSearchBanco" @keyup="searchDataBancos()" placeholder="Busca por codigo o nombre de banco">
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden">
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Nombre</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(banco,index) in bancos_copy" :key="index" @click="selectBanco(banco)">
                                            <td class="text-center">{{banco.codigo}}</td>
                                            <td>{{banco.nombre}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
        <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="node_modules/vue/dist/vue.min.js"></script>
        <script src="node_modules/axios/dist/axios.min.js"></script>
        <script type="module" src="vue/terceros/js/terceros.js"></script>

        </div>
        </div>
    </body>

    </html>