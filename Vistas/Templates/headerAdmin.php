<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
$strNombrePagina = $data['nombre_tipo_pagina'] ?? '';
$strTituloPagina = !empty($strNombrePagina) ? " - " . ($data['titulo_pagina'] ?? '') : ($data['titulo_pagina'] ?? '');
$strTitulo = ucfirst($strNombrePagina . $strTituloPagina);
$isHeader = true;
$isNav = true;
$isMenu = true;

$titulo = "IDEAL 10 SAS";
$arrModulo = [];

require_once dirname(__DIR__, 2).'/ams/MenuModule.php';
$arrModulo = \AMS\MenuModule::resolve(
    $_SESSION['navegacion'] ?? [],
    $_SESSION['opciones_permisos'] ?? [],
    $_SESSION['url_permisos'] ?? [],
    $_SESSION['permisos'] ?? null,
    $_SERVER['SCRIPT_NAME'],
    request_scheme() . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']
)['module'] ?? [];

if (!isset($data['titulo'])) {
    if (!empty($arrModulo['nombre'])) {
        $titulo .= " - " . $arrModulo['nombre'];
    }
} else {
    $titulo .= " - " . $data['titulo'];
}


if(isset($data['menu']) && !$data['menu']){ $isMenu = false; }
if(isset($data['nav']) && !$data['nav']){ $isNav = false; }
if(isset($data['header']) && !$data['header']){ $isHeader = false; }
?>
<!DOCTYPE html>
<html lang=es>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta name="description" content="">
        <meta name="author" content="">
        <meta http-equiv="content-type" content="text/plain; charset=UTF-8"/>
		<title><?= $titulo ?></title>
        <link rel="stylesheet" href="<?=URL?>/node_modules/sweetalert2/dist/sweetalert2.min.css">
        <link rel="stylesheet" href="<?=media()?>/plugins/owlcarousel/owl.carousel.min.css">
		<link rel="stylesheet" href="<?=media()?>/plugins/owlcarousel/owl.theme.default.min.css">
        <script src="<?= media();?>/plugins/tinymce/tinymce.min.js"></script>
		<link href="<?=URL?>/favicon.ico" rel="shortcut icon"/>
        <link href="<?=URL?>/css/normalize.css?v=<?php echo filemtime('css/normalize.css');?>" rel="stylesheet" />
        <link href="<?=URL?>/css/style.css?v=<?php echo filemtime('css/style.css');?>" rel="stylesheet" type="text/css"/>
        <script> const base_url = '<?=URL?>'; </script>
        <?= App\Storage::urlScript() ?>
		<script src="<?=URL?>/css/programas.js?v=<?php filemtime('css/programas.js');?>"></script>
        <style> [v-cloak]{display : none;} </style>
        <link rel="stylesheet" href="<?=media()?>/plugins/multiselect-vue/vue-multiselect.min.css">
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
                    <tr><?php menuOpciones($arrModulo);?></tr>
                </table>
                <?php }?>
                <?php getTemplate('navButtons',$data);?>
            </nav>
            <?php }?>
            <div>
                <input type="hidden" value = "<?=$data['tipo_pagina']?>" ref="pageType">
                <?php if($data['tipo_pagina'] == 2){ ?> <input type="hidden" value = "<?=$data['consecutivo']?>" ref="intConsecutivo"> <?php } ?>
                <?php if($strNombrePagina != "" || $strTitulo != ""){?>
                <h2 class="titulos m-0"><?=$strTitulo?></h2>
                <?php }?>

