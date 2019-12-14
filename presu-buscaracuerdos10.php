<?php //IDEAL10 13/12/19 DD
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	header("Cache-control: private");
	date_default_timezone_set("America/Bogota");

	$scrtop=$_GET['scrtop'];
		if($scrtop=="") $scrtop=0;
		echo"<script>
			window.onload=function(){
				$('#divdet').scrollTop(".$scrtop.")
			}
		</script>";
		$gidcta=$_GET['idcta'];

	if($_GET[numpag]!=""){
		$oculto=$_POST[oculto];
		if($oculto!=2){
			$_POST[numres]=$_GET[limreg];
			$_POST[numpos]=$_GET[limreg]*($_GET[numpag]-1);
			$_POST[nummul]=$_GET[numpag]-1;
		}
	}
	else{
		if($_POST[nummul]==""){
			$_POST[numres]=10;
			$_POST[numpos]=0;
			$_POST[nummul]=0;
		}
	}
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>:: IDEAL10 - Presupuesto</title>

    <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
    <link rel="stylesheet" href="css/sweetalert.css">

    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script type="text/javascript" src="ajax/funcionesPresupuesto.js"></script>

    <script type="text/javascript" src="bootstrap/js/bootstrap.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <?php titlepag();?>
</head>

<body>
    <div class="container-fluid">
        <table>
            <tr>
                <script>
                barra_imagenes("presu");
                </script><?php cuadro_titulos();?>
            </tr>
            <tr><?php menu_desplegable("presu");?></tr>
            <tr>
                <td colspan="3" class="cinta">
                    <a href="presu-acuerdos10.php" class="mgbt">
                        <img src="imagenes/add.png" title="Nuevo" />
                    </a>
                    <a href="#" class="mgbt">
                        <img src="imagenes/guardad.png" title="Guardar" />
                    </a>
                    <a href="presu-buscaracuerdos10.php" class="mgbt">
                        <img src="imagenes/busca.png" title="Buscar" />
                    </a>
                    <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img
                            src="imagenes/agenda1.png" title="Agenda" />
                    </a>
                    <a href="#" class="mgbt"
                        onClick="mypop=window.open('presu-principal.php','','');mypop.focus();"><img
                            src="imagenes/nv.png" title="Nueva Ventana">
                    </a>
                </td>
            </tr>
        </table>
        <section class="section-header-gb mb-1">
            <div class="card">
                <div class="row my-1 mx-1 titulo-gb">
                    <div class="col-md-10 col-sm-10 col-10 pt-1">
                        <span class="pl-1 text-white">:: Buscar .: Actos Administraticos</span>
                    </div>
                    <div class="col-md-2 col-sm-2 col-2 text-right p-0">
                        <a href="presu-principal.php">
                            <button type="button" class="btn btn-sm btn-outline-light font-weight-bolder">
                                <i class="fas fa-times-circle"></i>
                                <span class="ml-1">Cerrar</span>
                            </button>
                        </a>
                    </div>
                </div>
                <form class="mb-1" method="post" action="presu-buscaracuerdos10.php">
                    <div class="form-inline mb-1">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Número:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <input class="form-control" type="text" id="numero" value="<?php echo $_POST['numero']?>">
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Fecha inicial:</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-0">
                            <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>"
                                class="form-control imput--fecha" aria-describedby="basic-addon1"
                                onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                                id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"
                                placeholder="DD/MM/YYYY">
                            <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img
                                    src="imagenes/calendario04.png" style="width:20px;" /></a>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Fecha final:</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-0">
                            <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>"
                                class="form-control imput--fecha" aria-describedby="basic-addon1"
                                onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                                id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"
                                placeholder="DD/MM/YYYY">
                            <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img
                                    src="imagenes/calendario04.png" style="width:20px;" /></a>
                        </div>
                    </div>
                    <div class="form-inline">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Tipo acto:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-1">
                            <select class="form-control" id="tipo_acto_adm">
                                <option value="1" <?php if($_POST['tipo_acto_adm']=="1"){echo "selected"; }?>>Por
                                    acuerdo</option>
                                <option value="2" <?php if($_POST['tipo_acto_adm']=="2"){echo "selected"; }?>>Por
                                    resolución</option>
                            </select>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Tipo acuerdo:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <select class="form-control" id="tipo_acuerdo">
                                <option value="I" <?php if($_POST['tipo_acuerdo']=="I"){echo "selected"; }?>>Inicial
                                </option>
                                <option value="M" <?php if($_POST['tipo_acuerdo']=="M"){echo "selected"; }?>>
                                    Modificación</option>
                            </select>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1 offset-1">
                            <label class="etiqueta-gb py-1">Acto Adtvo:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <input class="form-control w-100" type="text" id="acuerdo"
                                value="<?php echo $_POST['acuerdo']?>">
                        </div>
                        <div class="col-md-2 col-xs-2 col-2">
                            <button class="btn btn-primary w-100" onClick="guardarAcuerdos()">
                                <i class="fas fa-search"></i>
                                Filtrar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
        <section class="section-header-gb">
            <div class="card">
                <div class="row my-1 mx-1 titulo-gb">
                    <div class="col-md-12 col-sm-12 col-12 d-inline-flex px-0 text-white font-weight-bolder">
                        <div class="col-md-6 col-sm-6 col-6">
                            <span>.: Resultadoes de busqueda</span>
                        </div>
                        <div class="col-md-6 col-sm-6 col-6 text-right">
                            <span class="">Acuerdos Administrativos Encontrados:</span>
                            <span id="total_acuerdos">999999</span>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1">
                            <select name='renumres' id='renumres' onChange='cambionum()' style='width:100%'>
                                <option value="10" <?php if($_POST['renumres']=="1"){echo "selected"; }?>>10</option>
                                <option value="25" <?php if($_POST['renumres']=="1"){echo "selected"; }?>>25</option>
                                <option value="50" <?php if($_POST['renumres']=="1"){echo "selected"; }?>>50</option>
                                <option value="100" <?php if($_POST['renumres']=="1"){echo "selected"; }?>>100</option>
                                <option value="-1" <?php if($_POST['renumres']=="1"){echo "selected"; }?>>Todos</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="subpantalla" style="height:65%; width:99.6%; overflow-x:hidden;">
                    <table class="table table-sm table-primary table-hover table-responsive">
                        <thead>
                            <tr>
                                <td scope="col">Vigencia</td>
                                <td scope="col">Numero</td>
                                <td scope="col">Acto Administrativo</td>
                                <td scope="col">Valor Inicial</td>
                                <td scope="col">Adicion</td>
                                <td scope="col">Reduccion</td>
                                <td scope="col">Traslado</td>
                                <td scope="col">Fecha</td>
                                <td scope="col">Anular</td>
                                <td scope="col">Editar</td>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
        </section>
    </div>
</body>

<script>
function verUltimaPos(idcta, filas) {
    var scrtop = $('#divdet').scrollTop();
    var altura = $('#divdet').height();
    var numpag = $('#nummul').val();
    var limreg = $('#numres').val();
    if ((numpag <= 0) || (numpag == ""))
        numpag = 0;
    if ((limreg == 0) || (limreg == ""))
        limreg = 10;
    numpag++;
    location.href = "presu-editaacuerdos.php?idacuerdo=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas +
        "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg;
}
</script>


</html>