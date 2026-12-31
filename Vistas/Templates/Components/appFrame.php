<?php
/**
 * The top bar and the menu of a page of the old style: the ones of the
 * stylebook, drawn by its stylebook.frame.js inside <ui-frame>. They live in a
 * shadow root with their own Vue and styles, so neither the page nor they
 * reach the other. It goes first in the layout row (div.d-flex) and never
 * inside #myapp, which Vue draws again.
 *
 * Everything runs while the page is parsed, so the first paint has them. The
 * class menu-sidebar is what the layout of css/style.css looks for beside the
 * content; a page with only the bar does not have it. The link inside is seen
 * only if the script fails, to leave the page with a way out.
 *
 * @var App\Stylebook\Frame $appFrame
 * @var string $appFrameUrl the app root
 * @var bool $appFrameHasMenu
 */
use App\Html;

$appFrameAsset = static fn (string $file): string => Html::escape($appFrameUrl.'/'.$file.'?v='.Html::assetVersion(dirname(__DIR__, 3).'/'.$file));
$appFrameLibrary = 'node_modules/@ideal10/stylebook/dist';
require __DIR__.'/appearance.php';
?>
<?php /* Without ?v=: the library asks for the font by this same address. */ ?>
<link rel="preload" href="<?= Html::escape("{$appFrameUrl}/{$appFrameLibrary}/fonts/noto-sans-condensed.woff2") ?>" as="font" type="font/woff2" crossorigin>
<script src="<?= $appFrameAsset("{$appFrameLibrary}/stylebook.frame.js") ?>"></script>
<script src="<?= $appFrameAsset('assets/js/stylebook/frame_state.js') ?>"></script>
<ui-frame<?= $appFrameHasMenu ? ' class="menu-sidebar"' : '' ?>><a href="<?= Html::escape($appFrameUrl) ?>/principal/inicio">Inicio</a></ui-frame>
<script type="application/json"><?= $appFrame->toJson() ?></script>
<script>
    (function () {
        const data = document.currentScript.previousElementSibling;
        const { frame, folded } = FrameState.prepare(JSON.parse(data.textContent));
        const { menu, setBadge } = StylebookFrame.mount(data.previousElementSibling, { frame, folded, onFold: FrameState.fold, onCloseNotice: FrameState.closeNotice, readHelp: FrameState.readHelp });
        FrameState.attach(menu, setBadge);
    })();
</script>
