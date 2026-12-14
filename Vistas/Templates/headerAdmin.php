<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

$entidad = getConexion()->select("SELECT razonsocial,nit FROM configbasica");
$ttentidad = $entidad['razonsocial'] ?? '';
$nit = $entidad['nit'] ?? '';

$strNombrePagina = $data['nombre_tipo_pagina'] ?? '';
$strTituloPagina = !empty($strNombrePagina) ? " - " . ($data['titulo_pagina'] ?? '') : ($data['titulo_pagina'] ?? '');
$strTitulo = ucfirst($strNombrePagina . $strTituloPagina);
$isHeader = true;
$isNav = true;
$isMenu = true;

$titulo = "IDEAL 10";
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
$tituloDocumento = mb_strtoupper($titulo, 'UTF-8');

if(isset($data['menu']) && !$data['menu']){ $isMenu = false; }
if(isset($data['nav']) && !$data['nav']){ $isNav = false; }
if(isset($data['header']) && !$data['header']){ $isHeader = false; }
/* Pages whose toolbar and content box are plain PHP (the home page) set
   'cloak' => false so they paint with the header instead of waiting for
   Vue; whatever they render with Vue carries its own v-cloak. */
$cloak = (!isset($data['cloak']) || $data['cloak']) ? ' v-cloak' : '';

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
		<title><?= $tituloDocumento ?></title>
        <link rel="stylesheet" href="<?=URL?>/node_modules/sweetalert2/dist/sweetalert2.min.css">
        <link rel="stylesheet" href="<?=media()?>/plugins/owlcarousel/owl.carousel.min.css">
		<link rel="stylesheet" href="<?=media()?>/plugins/owlcarousel/owl.theme.default.min.css">
        <script src="<?= media();?>/plugins/tinymce/tinymce.min.js"></script>
		<link href="<?=URL?>/favicon.ico" rel="shortcut icon"/>
        <link href="<?=URL?>/css/normalize.css?v=<?php echo filemtime('css/normalize.css');?>" rel="stylesheet" />
        <link href="<?=URL?>/css/style.css?v=<?php echo filemtime('css/style.css');?>" rel="stylesheet" type="text/css"/>
        <script> const base_url = '<?=URL?>'; </script>
        <?= App\Storage::urlScript() ?>
		<script src="<?=URL?>/css/programas.js?v=<?= App\Html::assetVersion(BASE_URL.'/css/programas.js') ?>"></script>
        <?php /* !important: layout rules such as .page-content:has(> .home) set display and would show the raw template before Vue mounts. */ ?>
        <style> [v-cloak]{display : none !important;} </style>
        <link rel="stylesheet" href="<?=media()?>/plugins/multiselect-vue/vue-multiselect.min.css">
        <?php /* The first paint waits for the top bar, which comes after the sidebar, so it never shows without it. */ ?>
        <?php if($isHeader){ ?><link rel="expect" href="#app-top-bar" blocking="render"><?php } ?>
        <?php /* Pages without the sidebar (the home page...) skip the view transition: it would keep the previous page's sidebar over them until they paint. */ ?>
        <?php if(!$isMenu){ ?><script> window.addEventListener('pagereveal', function (event) { if (event.viewTransition) { event.viewTransition.skipTransition(); } }); </script><?php } ?>
	</head>
    <body>
        <div class="d-flex" style="height:100vh">
            <?php  if($isMenu){ ?>
            <div class = "bg-white shadow menu-sidebar p-2 text-left" data-module="<?= htmlspecialchars((string) ($arrModulo['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <?php menuOpciones($arrModulo); ?>
            </div>
            <?php require __DIR__.'/Components/sidebarState.php'; ?>
            <?php } ?>

            <?php /* Only the parts Vue renders wait for it (v-cloak); the header is static and paints with the sidebar. */ ?>
            <?php /* data-calendario: the date fields open the shared date picker (css/calendario.js) instead of the browser's. */ ?>
            <div id="myapp" class ="w-100 content-display" data-calendario>
                <?php if($isHeader){?>
                <header class="header-content" id="app-top-bar">
                    <div class = "d-flex justify-between shadow bg-white">
                        <div class="d-flex align-items-center me-3 ms-3 pt-1 pb-1">
                            <?php  if($isMenu){ ?>
                            <button type="button" onclick="toggleMenu()" class="btn btn-primary btn-primary-hover d-flex justify-between align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.3.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M96 160C96 142.3 110.3 128 128 128L512 128C529.7 128 544 142.3 544 160C544 177.7 529.7 192 512 192L128 192C110.3 192 96 177.7 96 160zM96 320C96 302.3 110.3 288 128 288L512 288C529.7 288 544 302.3 544 320C544 337.7 529.7 352 512 352L128 352C110.3 352 96 337.7 96 320zM544 480C544 497.7 529.7 512 512 512L128 512C110.3 512 96 497.7 96 480C96 462.3 110.3 448 128 448L512 448C529.7 448 544 462.3 544 480z"/></svg>
                            </button>
                            <?php } ?>
                            <a class="header-home" href="<?= URL ?>/principal/inicio" title="Inicio"><img class="border-rounded p-2 me-3 header-logo" src="<?= media()?>/img/logo_ideal.jpeg" alt="IDEAL 10" height="50"></a>
                            <div>
                                <h2 class="fw-bold m-0 text-black-light"><?= $titulo ?></h2>
                                <p class="m-0 fw-normal text-black-light">Informacion Digital Estrategica Administrativa en Linea</p>
                            </div>
                        </div>
                        <div class="d-flex justify-center align-items-center bg-white" >
                            <img class="header-log" src="<?=getRutaLogo()?>" height="50">
                            <div class="d-flex flex-column ms-3 gap-2">
                                <h3 class="fs-3 fw-bold text-black-light m-0 "><?= strtoupper($ttentidad) ?></h3>
                                <p class="text-black-light m-0 ">NIT <?= $nit ?></p>
                            </div>
                        </div>
                        <?php infoPerfil()?>
                    </div>
                    
                    
                </header>
                <?php }?>
                <?php if($isNav){ ?>
                <div<?= $cloak ?>><?php getTemplate('navButtons',$data); ?></div>
                <?php } ?>
                <div class="loading-container" v-show="isLoading" v-cloak>
                    <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
                </div>
                
                <div class="page-content m-2 p-2 shadow border-radius bg-white"<?= $cloak ?>>
                    <input type="hidden" value = "<?=$data['tipo_pagina']?>" ref="pageType">
                    <?php if($data['tipo_pagina'] == 2){ ?> <input type="hidden" value = "<?=$data['consecutivo']?>" ref="intConsecutivo"> <?php } ?>
                    <?php if($strNombrePagina != "" || $strTitulo != ""){?>
                    <h2 class="titulos m-0"><?=$strTitulo?></h2>
                    <?php }?>
        

