<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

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

if(isset($data['menu']) && !$data['menu']){ $isMenu = false; }
if(isset($data['nav']) && !$data['nav']){ $isNav = false; }
if(isset($data['header']) && !$data['header']){ $isHeader = false; }
/* Pages whose toolbar and content box are plain PHP (the home page) set
   'cloak' => false so they paint with the header instead of waiting for
   Vue; whatever they render with Vue carries its own v-cloak. */
$cloak = (!isset($data['cloak']) || $data['cloak']) ? ' v-cloak' : '';
$cargandoAutomatico = App\Html::showsLoading(is_array($data) ? $data : []);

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
        <link href="<?=URL?>/css/calendario.css?v=<?php echo filemtime('css/calendario.css');?>" rel="stylesheet" type="text/css"/>
        <script> const base_url = '<?=URL?>'; </script>
        <?= App\Storage::urlScript() ?>
		<script src="<?=URL?>/css/programas.js?v=<?= App\Html::assetVersion(BASE_URL.'/css/programas.js') ?>"></script>
        <?php /* Antes que el script de la pantalla: envuelve fetch para mostrar el loading en cada consulta. */ ?>
        <?php if($cargandoAutomatico){ ?><script src="<?=media()?>/js/utils/cargando.js?v=<?= App\Html::assetVersion(BASE_URL.'/assets/js/utils/cargando.js') ?>"></script><?php } ?>
        <?php /* !important: layout rules such as .page-content:has(> .home) set display and would show the raw template before Vue mounts. */ ?>
        <style> [v-cloak]{display : none !important;} </style>
        <link rel="stylesheet" href="<?=media()?>/plugins/multiselect-vue/vue-multiselect.min.css">
        <?php /* The first paint waits for the mark after the menu and the top bar (Components/topBarMark.php), so it never shows without them. */ ?>
        <?php if($isHeader){ ?><link rel="expect" href="#app-top-bar" blocking="render"><?php } ?>
        <?php /* Pages without the sidebar (the home page...) skip the view transition: it would keep the previous page's sidebar over them until they paint. */ ?>
        <?php if(!$isMenu){ ?><script> window.addEventListener('pagereveal', function (event) { if (event.viewTransition) { event.viewTransition.skipTransition(); } }); </script><?php } ?>
	</head>
    <body>
        <?php if($cargandoAutomatico){ ?>
        <div id="cargando-ideal" class="loading-container" role="status" aria-label="Cargando" style="display:none">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <?php } ?>
        <div class="d-flex" style="height:100vh">
            <?php if($isHeader){
                /* menu_option: the menu option (its ruta) a page that is not itself in the menu belongs to. */
                $appFrameUrl = URL;
                $appFrameHasMenu = $isMenu;
                $appFrame = (new App\Stylebook\FrameFactory(static fn () => getConexion()->select(App\Stylebook\FrameFactory::ENTITY_QUERY), URL))->make(
                    $_SESSION ?? [],
                    $_SERVER['SCRIPT_NAME'],
                    request_scheme() . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'],
                    getRutaLogo(),
                    declared: (string) ($data['menu_option'] ?? ''),
                    hasMenu: $isMenu,
                    title: isset($data['titulo']) ? (string) $data['titulo'] : null,
                );
                require __DIR__.'/Components/appFrame.php';
            } ?>

            <?php /* Only the parts Vue renders wait for it (v-cloak). */ ?>
            <?php /* data-calendario: the date fields open the shared date picker (assets/js/Components/calendario/campo.js) instead of the browser's. */ ?>
            <div id="myapp" class ="w-100 content-display" data-calendario>
                <?php if($isHeader){ $topBarMarkUrl = URL; require __DIR__.'/Components/topBarMark.php'; } ?>
                <?php if($isNav){ ?>
                <div<?= $cloak ?>><?php getTemplate('navButtons',$data); ?></div>
                <?php } ?>
                <?php if(!$cargandoAutomatico){ ?>
                <div class="loading-container" v-show="isLoading" v-cloak>
                    <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
                </div>
                <?php } ?>
                
                <div class="page-content m-2 p-2 shadow border-radius bg-white"<?= $cloak ?>>
                    <input type="hidden" value = "<?=$data['tipo_pagina']?>" ref="pageType">
                    <?php if($data['tipo_pagina'] == 2){ ?> <input type="hidden" value = "<?=$data['consecutivo']?>" ref="intConsecutivo"> <?php } ?>
                    <?php /* seccion: las pantallas nuevas abren con la ficha en vez de la franja del título. */ ?>
                    <?php if(!empty($data['seccion'])){
                        $identidad = ['seccion' => $data['seccion'], 'accion' => $strNombrePagina];
                        require __DIR__.'/identidad.php';
                    } elseif($strNombrePagina != "" || $strTitulo != ""){?>
                    <h2 class="titulos m-0 text-center"><?=$strTitulo?></h2>
                    <?php }?>
        

