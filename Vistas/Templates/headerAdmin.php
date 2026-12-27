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
<html lang=es<?= empty($data['stylebook']) ? '' : ' data-ui-density="compact"' ?>>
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
        <?php /* stylebook: la pantalla usa la librería de estilos de Ideal 10. css/stylebook.css pasa sus valores a las clases compartidas de style.css. */ ?>
        <?php if(!empty($data['stylebook'])){ ?>
        <link rel="stylesheet" href="<?=URL?>/node_modules/@ideal10/stylebook/dist/stylebook.min.css?v=<?= App\Html::assetVersion(BASE_URL.'/node_modules/@ideal10/stylebook/dist/stylebook.min.css') ?>">
        <link rel="stylesheet" href="<?=URL?>/css/stylebook.css?v=<?= App\Html::assetVersion(BASE_URL.'/css/stylebook.css') ?>">
        <?php } ?>
        <script> const base_url = '<?=URL?>'; </script>
        <?= App\Storage::urlScript() ?>
		<script src="<?=URL?>/css/programas.js?v=<?= App\Html::assetVersion(BASE_URL.'/css/programas.js') ?>"></script>
        <?php /* Antes que el script de la pantalla: envuelve fetch para mostrar el loading en cada consulta. */ ?>
        <?php if($cargandoAutomatico){ ?><script src="<?=media()?>/js/utils/cargando.js?v=<?= App\Html::assetVersion(BASE_URL.'/assets/js/utils/cargando.js') ?>"></script><?php } ?>
        <?php /* !important: layout rules such as .page-content:has(> .home) set display and would show the raw template before Vue mounts. */ ?>
        <style> [v-cloak]{display : none !important;} </style>
        <link rel="stylesheet" href="<?=media()?>/plugins/multiselect-vue/vue-multiselect.min.css">
        <?php /* The first paint waits for the top bar, which comes after the sidebar, so it never shows without it. */ ?>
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
            <?php  if($isMenu){ ?>
            <?php /* data-option: the menu option (its ruta) a page that is not itself in the menu belongs to, see Components/sidebarState.php. */ ?>
            <div class = "bg-white shadow menu-sidebar p-2 text-left" data-module="<?= htmlspecialchars((string) ($arrModulo['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-option="<?= !empty($data['menu_option']) ? htmlspecialchars(URL.'/'.$data['menu_option'], ENT_QUOTES, 'UTF-8') : '' ?>">
                <?php menuOpciones($arrModulo); ?>
            </div>
            <?php require __DIR__.'/Components/sidebarState.php'; ?>
            <?php } ?>

            <?php /* Only the parts Vue renders wait for it (v-cloak); the header is static and paints with the sidebar. */ ?>
            <?php /* data-calendario: the date fields open the shared date picker (css/calendario.js) instead of the browser's. */ ?>
            <div id="myapp" class ="w-100 content-display" data-calendario>
                <?php if($isHeader){?>
                <?php
                $topBarUrl = URL;
                $topBarModule = (string) ($data['titulo'] ?? $arrModulo['nombre'] ?? '');
                $topBarModuleId = isset($arrModulo['id']) ? (int) $arrModulo['id'] : null;
                $topBarEntity = (string) $ttentidad;
                $topBarNit = (string) $nit;
                $topBarLogo = getRutaLogo();
                $topBarFoto = (string) ($_SESSION['info']['foto'] ?? '');
                $topBarPhoto = App\Storage::uploads()->urlIfExists("assets/img/".$topBarFoto) ?? media()."/img/".$topBarFoto;
                $topBarMenuToggle = $isMenu;
                require __DIR__.'/Components/topBar.php';
                ?>
                <?php }?>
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
        

