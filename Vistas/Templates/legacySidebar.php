<?php
/**
 * Module sidebar of the new interface for legacy pages, like menuOpciones()
 * in Librerias/core/Helpers.php. Pages include it right inside the layout
 * wrapper: getTemplateLegacy('legacySidebar', ['modulo' => 'teso']).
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
?>
<div class="bg-white shadow menu-sidebar p-2 text-left" data-module="<?= htmlspecialchars((string) ($arrModulo['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex flex-column gap-3 h-100">
        <button type="button" onClick="location.href='<?= $url ?>/principal/inicio'" class="btn btn-dropdown">Inicio</button>
        <?php foreach ($arrModulo['niveles']['data'] ?? [] as $nivel) { if (!$nivel['r']) { continue; } ?>
        <?php
        // A menu whose only visible entry is one option is a plain link (e.g. "Predial"), not a dropdown.
        $visibleOptions = array_values(array_filter($nivel['opciones']['data'] ?? [], fn ($opcion) => $opcion['r']));
        $visibleSections = array_filter($nivel['secciones']['data'] ?? [], fn ($seccion) => $seccion['r']);
        if (count($visibleOptions) === 1 && $visibleSections === []) {
            $singleUrl = $url.'/'.($visibleOptions[0]['ruta'] != "" ? $visibleOptions[0]['ruta'] : "inicio");
        ?>
        <button type="button" onClick="location.href='<?= htmlspecialchars($singleUrl, ENT_QUOTES, 'UTF-8') ?>'" class="btn btn-dropdown d-flex align-items-center">
            <span class="text-nowrap"><?= htmlspecialchars($nivel['nombre']) ?></span>
        </button>
        <?php continue; } ?>
        <div class="dropdown-container">
            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                <span class="text-nowrap"><?= htmlspecialchars($nivel['nombre']) ?></span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
            </button>
            <div class="dropdown-content-submenu d-none top-0">
                <ul class="p-0 ps-1 text-black-light no-column">
                    <?php foreach ($nivel['opciones']['data'] ?? [] as $opcion) { if (!$opcion['r']) { continue; } ?>
                    <?php $optionUrl = $url.'/'.($opcion['ruta'] != "" ? $opcion['ruta'] : "inicio"); ?>
                    <li class="dropdown-item exclude hover-primary d-flex justify-between gap-2" data-url="<?= htmlspecialchars($optionUrl, ENT_QUOTES, 'UTF-8') ?>" onclick="location.href='<?= $optionUrl ?>'"><span><?= $opcion['nombre'] ?></span></li>
                    <?php } ?>
                    <?php foreach ($nivel['secciones']['data'] ?? [] as $seccion) { if (!$seccion['r']) { continue; } ?>
                    <div class="dropdown-container">
                        <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown hover-primary d-flex align-items-center justify-between w-100">
                            <span><?= htmlspecialchars($seccion['nombre']) ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                        </button>
                        <div class="dropdown-content-submenu d-none w-100">
                            <ul class="border-none p-0 ps-2 text-black-light no-column">
                                <?php foreach ($seccion['opciones']['data'] ?? [] as $opcion) { if (!$opcion['r']) { continue; } ?>
                                <?php $optionUrl = $url.'/'.($opcion['ruta'] != "" ? $opcion['ruta'] : "inicio"); ?>
                                <li class="dropdown-item d-flex justify-between gap-2 hover-primary" data-url="<?= htmlspecialchars($optionUrl, ENT_QUOTES, 'UTF-8') ?>" onclick="location.href='<?= $optionUrl ?>'"><span><?= $opcion['nombre'] ?></span></li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <?php } ?>
        <button type="button" onClick="window.open('<?= $url ?>/principal/publicaciones', '_blank')" class="btn btn-dropdown">Publicaciones</button>
        <button type="button" onClick="window.open('<?= $url ?>/principal/ayuda', '_blank')" class="btn btn-dropdown">Ayuda</button>
    </div>
</div>
<?php require __DIR__.'/Components/sidebarState.php'; ?>
