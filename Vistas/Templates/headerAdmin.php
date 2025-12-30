<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
$strNombrePagina = $data['nombre_tipo_pagina'];
$strTituloPagina = $data['nombre_tipo_pagina'] != "" ? " - " .$data['titulo_pagina']: $data['titulo_pagina'];
$strTitulo = ucfirst($strNombrePagina.$strTituloPagina);
$isHeader = true;
$isNav = true;
$isMenu = true;

$titulo ="IDEAL 10 SAS";



if(!isset($_SESSION['modulo'])){
    $url =  (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $arrModulo = [];
    if($_SESSION['url_permisos'][$url]){
        $arrModulo = $_SESSION['url_permisos'][$url];
        if(!isset($arrModulo['niveles'])){
            $idModulo = $arrModulo['modulo'];
            $arrModulo = array_values(array_filter($_SESSION['navegacion'],function($e) use($idModulo){
                return $e['id'] == $idModulo;
            }))[0];
        }
    }else{
        $arrOpcionesPermisos = $_SESSION['opciones_permisos'];
        foreach ($arrOpcionesPermisos as $permiso) {
            $rutaCoincidencia = explode("/",$permiso['url'])[4];
            $urlCoincidencia = explode("/",$url)[4];
            
            if($rutaCoincidencia == $urlCoincidencia){
                $idModulo = $permiso['modulo'];
                $arrModulo = array_values(array_filter($_SESSION['navegacion'],function($e) use($idModulo){
                    return $e['id'] == $idModulo;
                }))[0];
                break;
            }
        }
    }
    $titulo.=" - ".$arrModulo['nombre'];
}else{
    $titulo.=" - ".$_SESSION['modulo']['nombre'];
}

if(isset($data['menu']) && !$data['menu']){ $isMenu = false; }
if(isset($data['nav']) && !$data['nav']){ $isNav = false; }
if(isset($data['header']) && !$data['header']){ $isHeader = false; }
?>
<!DOCTYPE >
<html lang=en>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta name="description" content="">
        <meta name="author" content="">
        <meta http-equiv="content-type" content="text/plain; charset=UTF-8"/>
		<title><?= $titulo ?></title>
        <link rel="stylesheet" href="<?=URL?>/sweetalert2/dist/sweetalert2.min.css">
        <link rel="stylesheet" href="<?=media()?>/plugins/owlcarousel/owl.carousel.min.css">
		<link rel="stylesheet" href="<?=media()?>/plugins/owlcarousel/owl.theme.default.min.css">
		<link href="<?=URL?>/favicon.ico" rel="shortcut icon"/>
        <link href="<?=URL?>/css/normalize.css?v=<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="<?=URL?>/css/style.css?v=<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <script> const base_url = "<?=URL?>"; </script>
		<script src="<?=URL?>/css/programas.js?v=<?php echo date('d_m_Y_h_i_s');?>"></script>
        <style> [v-cloak]{display : none;} </style>
	</head>
    <body>
        <?php if($isHeader){?>
		<header>
			<table class="w-100">
				<tr>
                    <td class="header-content">
                        <div class="d-flex align-items-center me-3 ms-3 pt-1 pb-1">
                            <img  class="border-rounded p-2 me-3 header-logo" src="<?= media()?>/img/logo_ideal.jpeg" alt="" height="50">
                            <div>
                                <h2 class="text-white fw-bold m-0"><?= $titulo ?></h2>
                                <p class="text-white m-0 fw-normal">Informacion Digital Estrategica Administrativa en Linea</p>
                            </div>
                        </div>
                    </td>
                    <?php infoPerfil()?>
                </tr>
			</table>
		</header>
        <?php }?>
        <div id="myapp" v-cloak>
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <?php if($isNav){?>
            <nav>
                 <?php if($isMenu){?>
                <table class="w-100">
                    <tr><?php menuOpciones($data['modulo']);?></tr>
                </table>
                <?php }?>
                <?php getTemplate('navButtons',$data);?>
            </nav>
            <?php }?>
            <div>
                <input type="hidden" value = "<?=$data['tipo_pagina']?>" ref="pageType">
                <?php if($data['tipo_pagina'] == 2){ ?> <input type="hidden" value = "<?=$data['consecutivo']?>" ref="intConsecutivo"> <?php } ?>
                <?php if($strNombrePagina != ""){?>
                <h2 class="titulos m-0"><?=$strTitulo?></h2>
                <?php }?>

