<?php
/**
 * The page of a screen made with the Ideal 10 stylebook (docs/stylebook.md).
 * It replaces headerAdmin() and footerAdmin() and shares no style or script
 * with them: it only prints what the page needs to know, and
 * assets/js/stylebook/ draws the frame and the screen.
 *
 * @var array{
 *     titulo_pagina: string,
 *     js: string,
 *     acciones: list<array<string, mixed>>,
 *     pantalla?: array<string, mixed>,
 *     menu_option?: string,
 * } $data  titulo_pagina: the tab; js: the script of the screen, under
 *     assets/js; acciones: the toolbar, as <ui-toolbar> takes it; pantalla: what
 *     only this screen needs; menu_option: the option of the menu a page hangs
 *     from, when its address does not tell
 */
use App\Database;
use App\Html;
use App\Stylebook\FrameFactory;
use App\Stylebook\ModuleGraph;

header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');

$frame = (new FrameFactory(Database::connection(), URL))->make(
    $_SESSION,
    $_SERVER['SCRIPT_NAME'],
    isset($data['menu_option']) ? URL.'/'.$data['menu_option'] : request_scheme().'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'],
    getRutaLogo(),
);
$page = ['url' => URL, 'actions' => $data['acciones'], 'frame' => $frame->toArray(), 'screen' => $data['pantalla'] ?? []];
$versioned = static fn (string $file): string => URL.'/'.$file.'?v='.Html::assetVersion(BASE_URL.'/'.$file);
$asset = static fn (string $file): string => Html::escape($versioned($file));
$library = 'node_modules/@ideal10/stylebook/dist';
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= Html::escape($data['titulo_pagina']) ?> · IDEAL 10</title>
        <link href="<?= Html::escape(URL) ?>/favicon.ico" rel="shortcut icon">
        <link rel="stylesheet" href="<?= $asset("{$library}/stylebook.min.css") ?>">
        <link rel="stylesheet" href="<?= $asset('css/stylebook.css') ?>">
        <?php /* Before the first paint, so the page does not change after it. The names are the ones of assets/js/stylebook/appearance.js. */ ?>
        <script>try { ['uiFont', 'uiColors', 'uiText', 'uiDensity'].forEach(function (key) { var value = localStorage.getItem(key); if (value) { document.documentElement.dataset[key] = value; } }); } catch (e) {}</script>
    </head>
    <body>
        <div id="app"></div>
        <script type="application/json" id="page"><?= json_encode($page, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
        <script src="<?= $asset('node_modules/vue3/dist/vue.global.prod.js') ?>"></script>
        <script src="<?= $asset("{$library}/stylebook.global.js") ?>"></script>
        <?php
        /* The imports have no version: the map gives each one its own, so the browser keeps them too. It goes before any module. */
        $imports = [];
        foreach ((new ModuleGraph(BASE_URL))->importsOf("assets/js/{$data['js']}") as $file) {
            $imports[URL.'/'.$file] = $versioned($file);
        }
        ?>
        <script type="importmap"><?= json_encode(['imports' => (object) $imports], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?></script>
        <?php foreach ($imports as $address) { ?>
        <link rel="modulepreload" href="<?= Html::escape($address) ?>">
        <?php } ?>
        <script type="module" src="<?= $asset("assets/js/{$data['js']}") ?>"></script>
        <?php /* data-user tells apart who shares the browser, without naming them. */ ?>
        <script defer src="<?= $asset('assets/js/utils/avisos_agenda.js') ?>" data-url="<?= Html::escape(URL) ?>/mipg/procesos/agenda/avisos" data-user="<?= substr(hash('sha256', (string) ($_SESSION['cedulausu'] ?? '')), 0, 12) ?>"></script>
    </body>
</html>
