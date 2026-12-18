<?php
/**
 * White header of the new interface for legacy pages, like the one in
 * headerAdmin.php: menu toggle, module title, entity and user profile.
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
$res = mysqli_query($linkbd, "SELECT razonsocial,nit FROM configbasica");
$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

$titulo = "IDEAL 10" . (!empty($arrModulo['nombre']) ? " - " . $arrModulo['nombre'] : "");
$foto = $_SESSION['info']['foto'] ?? '';
?>
<?= App\Storage::urlScript() ?>
<header class="header-content" id="app-top-bar">
    <div class="d-flex justify-between shadow bg-white">
        <div class="d-flex align-items-center me-3 ms-3 pt-1 pb-1">
            <button type="button" onclick="toggleMenu()" class="btn btn-primary btn-primary-hover d-flex justify-between align-items-center">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M96 160C96 142.3 110.3 128 128 128L512 128C529.7 128 544 142.3 544 160C544 177.7 529.7 192 512 192L128 192C110.3 192 96 177.7 96 160zM96 320C96 302.3 110.3 288 128 288L512 288C529.7 288 544 302.3 544 320C544 337.7 529.7 352 512 352L128 352C110.3 352 96 337.7 96 320zM544 480C544 497.7 529.7 512 512 512L128 512C110.3 512 96 497.7 96 480C96 462.3 110.3 448 128 448L512 448C529.7 448 544 462.3 544 480z"/></svg>
            </button>
            <a class="header-home" href="<?= $url ?>/principal/inicio" title="Inicio"><img class="border-rounded p-2 me-3 header-logo" src="<?= $url ?>/assets/img/logo_ideal.jpeg" alt="IDEAL 10" height="50"></a>
            <div>
                <h2 class="fw-bold m-0 text-black-light"><?= htmlspecialchars($titulo) ?></h2>
                <p class="m-0 fw-normal text-black-light">Informacion Digital Estrategica Administrativa en Linea</p>
            </div>
        </div>
        <div class="d-flex justify-center align-items-center bg-white">
            <img class="header-log" src="<?= htmlspecialchars(\App\Storage\Branding::logoUrl()) ?>" height="50">
            <div class="d-flex flex-column ms-3 gap-2">
                <h3 class="fs-3 fw-bold text-black-light m-0"><?= strtoupper($row[0] ?? '') ?></h3>
                <p class="text-black-light m-0">NIT <?= $row[1] ?? '' ?></p>
            </div>
        </div>
        <div class="me-3 ms-3">
            <div class="d-flex align-items-center justify-end pt-2 pb-2 w-100">
                <?php if (empty($_SESSION)) { ?>
                <div class="d-flex flex-column justify-between text-right me-3">
                    <p class="text-danger m-0 fw-normal">Se ha cerrado la sesion</p>
                </div>
                <div class="dropdown-container">
                    <button type="button" onclick="window.location.href='<?= $url ?>/auth/login'" class="btn btn-white d-flex justify-between align-items-center">
                        <span class="group-hover:text-white">Iniciar sesion</span>
                    </button>
                </div>
                <?php } else { ?>
                <div class="d-flex flex-column justify-between text-right me-3">
                    <h3 class="fs-3 fw-bold text-black-light m-0"><?= ucwords(strtolower($_SESSION['usuario'] ?? '')) ?></h3>
                    <p class="text-black-light m-0">Perfil <?= ucwords(strtolower($_SESSION['perfil'] ?? '')) ?></p>
                </div>
                <div class="dropdown-container">
                    <div onclick="showDropdown(this)" class="me-3 cursor-pointer">
                        <img class="img-contain border-rounded" src="<?= htmlspecialchars(App\Storage::uploads()->urlIfExists("assets/img/" . $foto) ?? $url . "/assets/img/" . $foto) ?>" height="40">
                    </div>
                    <div class="d-none dropdown-content border border-radius bg-white">
                        <?php $userMenuUrl = $url; require __DIR__.'/Components/userMenu.php'; ?>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>
</header>
