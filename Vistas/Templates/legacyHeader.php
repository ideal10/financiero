<?php
/**
 * Top bar of the new interface for legacy pages, the same one headerAdmin.php
 * prints (Components/topBar.php): menu toggle, module title, entity and user.
 * Pages include it at the top of the content column:
 * getTemplateLegacy('legacyHeader', ['modulo' => 'teso']).
 *
 * @var array{modulo?: string} $data
 */
$url = rtrim(request_scheme() . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']), '/');

require_once dirname(__DIR__, 2).'/ams/MenuModule.php';
$arrModulo = \AMS\MenuModule::resolve(
    $_SESSION['navegacion'] ?? [],
    $_SESSION['opciones_permisos'] ?? [],
    $_SESSION['url_permisos'] ?? [],
    $_SESSION['permisos'] ?? null,
    $_SERVER['SCRIPT_NAME'],
    request_scheme() . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'],
    (string) ($data['modulo'] ?? '')
)['module'] ?? [];

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
$res = mysqli_query($linkbd, "SELECT razonsocial,nit,sigla FROM configbasica");
$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

$foto = (string) ($_SESSION['info']['foto'] ?? '');
?>
<?= App\Storage::urlScript() ?>
<?php
$topBarUrl = $url;
$topBarModule = (string) ($arrModulo['nombre'] ?? '');
$topBarModuleId = isset($arrModulo['id']) ? (int) $arrModulo['id'] : null;
$topBarEntity = (string) ($row[0] ?? '');
$topBarNit = (string) ($row[1] ?? '');
$topBarAcronym = (string) ($row[2] ?? '');
$topBarLogo = \App\Storage\Branding::logoUrl();
$topBarPhoto = App\Storage::uploads()->urlIfExists("assets/img/" . $foto) ?? $url . "/assets/img/" . $foto;
$topBarMenuToggle = true;
require __DIR__.'/Components/topBar.php';
