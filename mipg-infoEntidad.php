<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
    require 'comun.inc';
    require 'funciones.inc';

    if(!checkPermisoLegacy("r","mipg-infoEntidad")){
		header("location: index2");
		die();
	}
    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");
    cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
    date_default_timezone_set("America/Bogota");
    if (!checkPermisoLegacy("r", "mipg-infoEntidad.php")) {
        header("location: index2");
        die();
    }
?>
<!DOCTYPE >
<html lang=es>
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="user-scalable=no">
        <title>IDEAL 10 SAS - Parametrización</title>
        <link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
        <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
        <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    </head>
    <body>
        <div class="d-flex" style="height:100vh">
        <?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
        <div class="w-100 content-display">
        <?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>
        <section id="myapp" v-cloak>
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <div class="main-container">
                <nav>
                    <?php 
                        $data['botones'] = [
                            "guardar" => ["mostrar"=>checkPermisoLegacy("w","mipg-infoEntidad"),"evento"=>"@click","funcion"=>"confirmSave"],
                            "duplicar_ventana" => ["mostrar"=>true,"url"=>URL_LEGACY."/mipg-infoEntidad"],
                        ];
                        getTemplateLegacy('navButtons',$data);
                    ?>
                </nav>
                <article>
                    <!--TABS-->
                    <div ref="rTabs" class="nav-tabs bg-white p-1">
                        <div class="nav-item active" @click="showTab(1)">&nbsp&nbspInformación Entidad&nbsp&nbsp</div>
                        <div class="nav-item"  @click="showTab(2)">&nbsp&nbspEmpresas de Parafiscales&nbsp&nbsp</div>
                        <div class="nav-item"  @click="showTab(3)">&nbsp&nbspCorreos por módulo&nbsp&nbsp</div>
                    </div>
                    <!--CONTENIDO TABS-->
                    <div ref="rTabsContent" class="nav-tabs-content bg-white">
                        <div class="nav-content active">
                            <h2 class="titulos m-0">Configuración Entidad</h2>
                            <div class="bg-white">
                                <p class="m-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label" for="">Razón Social<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" class="text-center" v-model="txtRazon">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">NIT<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="txtNit">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Sigla<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="txtSigla">
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control w-75">
                                        <label class="form-label" for="">Dirección<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" class="text-center" v-model="txtDireccion">
                                    </div>
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Tipo de Entidad<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectTEntidad">
                                            <option value="">:::: Seleccione Tipo de Entidad :::</option>
                                            <option value="EG">ENTIDAD DE GOBIERNO</option>
                                            <option value="EO">EMPRESAS Y OTROS</option>
                                            <option value="RG">REGALIAS</option>
                                            <option value="RS">RESGUARDOS</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label" for="">Departamento<span class="text-danger fw-bolder">*</span>: </label>
                                        <select id="labelSelectName2" v-model="selectDpto" @Change="iniMunicipio">
                                            <option value="0">:::: Seleccione Departamento :::</option>
                                            <option v-for="(data,index) in arrDpto" :key="index" :value="data.danedpto">
                                            {{ data.nombredpto}} ({{ data.danedpto}})
                                            </option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Municipio<span class="text-danger fw-bolder">*</span>: </label>
                                        <select id="labelSelectName2" v-model="selectMpio">
                                            <option value="0">:::: Seleccione Municipio :::</option>
                                            <option v-for="(data,index) in arrMpio" :key="index" :value="data.danemnpio">
                                            {{ data.nom_mnpio}} ({{ data.danemnpio}})
                                            </option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Telefono<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="txtTelefono">
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label" for="">Email<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" class="text-center" v-model="txtEmail">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Web<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" class="text-center" v-model="txtWeb">
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label" for="">IGAC<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" class="text-center" v-model="txtIgac">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Cod CGR<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="txtCcgr">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Orden<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectOrden">
                                            <option value="">:::: Seleccione Orden :::</option>
                                            <option value="Nacional">NACIONAL</option>
                                            <option value="Dptal">DEPARTAMENTAL</option>
                                            <option value="Mnpal">MUNICIPAL</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Versión Ideal<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectVersion">
                                            <option value="1">Version 1</option>
                                            <option value="2">Version 2</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Liquidación<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectLiquidacion">
                                            <option value="">:::: Seleccione Liquidación :::</option>
                                            <option value="S">SI</option>
                                            <option value="N">NO</option>
                                        </select>
                                    </div>
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Doc. Rep. Legal<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=1; isModal=true" @change="search('documento', 'objTercero')" v-model="objTercero.documento">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Nombre Representante Legal<span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="objTercero.nombre" disabled readonly>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Ppto. Por Areas<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectArea">
                                            <option value="S">S</option>
                                            <option value="N">N</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Redondeo a miles<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectRedondeo">
                                            <option value="S">Si</option>
                                            <option value="N">No</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">Restricción de Fechas<span class="text-danger fw-bolder">*</span>:</label>
                                        <select id="labelSelectName2" v-model="selectRestriccion">
                                            <option value="S">Si</option>
                                            <option value="N">No</option>
                                        </select>
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="nav-content">
                            <h2 class="titulos m-0">Empresas prestadoras de servicios</h2>
                            <div class="bg-white">
                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">ARL:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=2; isModal=true" @change="search('documento', 'objArl')" v-model="objArl.documento">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">&nbsp</label>
                                        <input type="text" v-model="objArl.nombre" disabled readonly>
                                    </div>
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">ICBF:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=3; isModal=true" @change="search('documento', 'objIcbf')" v-model="objIcbf.documento">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">&nbsp</label>
                                        <input type="text" v-model="objIcbf.nombre" disabled readonly>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">SENA:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=4; isModal=true" @change="search('documento', 'objSena')" v-model="objSena.documento">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">&nbsp</label>
                                        <input type="text" v-model="objSena.nombre" disabled readonly>
                                    </div>
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Institutos Técnicos:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=5; isModal=true" @change="search('documento', 'objInstec')" v-model="objInstec.documento">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">&nbsp</label>
                                        <input type="text" v-model="objInstec.nombre" disabled readonly>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Caja Compensación:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=6; isModal=true" @change="search('documento', 'objCcf')" v-model="objCcf.documento">
                                    </div>
                                    <div class="form-control">
                                    <label class="form-label" for="">&nbsp</label>
                                        <input type="text" v-model="objCcf.nombre" disabled readonly>
                                    </div>
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">ESAP:</label>
                                        <input type="text"  class="colordobleclik" @dblclick="auxTercero=7; isModal=true" @change="search('documento', 'objEsap')" v-model="objEsap.documento">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" for="">&nbsp</label>
                                        <input type="text" v-model="objEsap.nombre" disabled readonly>
                                    </div>
                                </div>

                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Operador Planilla:</label>
                                        <select v-model="operadorPlanilla">
                                            <option v-for="operador in operadorPlanillas">{{ operador }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="nav-content">
                            <div class="overflow-auto" style="height:70vh">
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th>ID</th>
                                            <th>Módulo</th>
                                            <th>Correos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in arrModulos" :key="index"> 
                                            <td class="text-center">{{data.id}}</td>
                                            <td>{{data.nombre}}</td>
                                            <td>
                                                <div class="form-control">
                                                    <input type="text" v-model="data.correo">
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </article>
                <!-- MODALES -->
                <div v-show="isModal" class="modal">
                    <div class="modal-dialog modal-lg" >
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar terceros</h5>
                                <button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" placeholder="Buscar" v-model="txtBuscar" @keyup="search()" id="labelInputName">
                                    </div>
                                    <div class="form-control m-0 mb-3">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                    <table class="table table-hover fw-normal">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Nombre</th>
                                                <th>Documento</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrTercerosCopy" @dblclick="selectItem(data)" :key="index">
                                                <td>{{index+1}}</td>
                                                <td>{{data.nombre}}</td>
                                                <td>{{data.documento}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <script src="node_modules/vue/dist/vue.min.js"></script>
        <script src="node_modules/axios/dist/axios.min.js"></script>
        <script src="vue/herramientas_mipg/entidad/mipg-infoEntidad.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        </div>
        </div>
    </body>
</html>
