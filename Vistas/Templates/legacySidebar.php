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
$badges = \App\Navigation\OptionBadges::forModule($arrModulo, (string) ($_SESSION['cedulausu'] ?? ''));
?>
<div class="bg-white shadow menu-sidebar p-2 text-left" data-module="<?= htmlspecialchars((string) ($arrModulo['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex flex-column gap-3 h-100">
        <button type="button" onClick="location.href='<?= $url ?>/principal/inicio'" class="btn btn-dropdown">Inicio</button>
        <?php foreach ($arrModulo['niveles']['data'] ?? [] as $nivel) { if (!$nivel['r']) { continue; } ?>
        <?php
        // A menu whose only option has its own name is a plain link (e.g. "Predial"), not a dropdown.
        $directOption = \App\Navigation\SidebarLevel::directOption($nivel);
        if ($directOption !== null) {
            $singleUrl = $url.'/'.($directOption['ruta'] != "" ? $directOption['ruta'] : "inicio");
        ?>
        <?php /* Wrapped like the dropdowns, so the separator above it stays outside the button's hover background. */ ?>
        <div>
            <button type="button" data-url="<?= htmlspecialchars($singleUrl, ENT_QUOTES, 'UTF-8') ?>" onClick="location.href='<?= htmlspecialchars($singleUrl, ENT_QUOTES, 'UTF-8') ?>'" class="btn btn-dropdown d-flex align-items-center">
                <span class="text-nowrap"><?= htmlspecialchars($nivel['nombre']) ?></span><?= $badges->level($nivel) ?>
            </button>
        </div>
        <?php continue; } ?>
        <div class="dropdown-container">
            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                <span class="text-nowrap"><?= htmlspecialchars($nivel['nombre']) ?></span><?= $badges->level($nivel) ?>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
            </button>
            <div class="dropdown-content-submenu d-none top-0">
                <ul class="p-0 ps-1 text-black-light no-column">
                    <?php foreach (\App\Navigation\SidebarLevel::entries($nivel) as $entry) { ?>
                    <?php if (!$entry['isSection']) { $opcion = $entry['item']; ?>
                    <?php $optionUrl = $url.'/'.($opcion['ruta'] != "" ? $opcion['ruta'] : "inicio"); ?>
                    <li class="dropdown-item exclude hover-primary d-flex justify-between gap-2" data-url="<?= htmlspecialchars($optionUrl, ENT_QUOTES, 'UTF-8') ?>" onclick="location.href='<?= $optionUrl ?>'"><span><?= $opcion['nombre'] ?></span><?= $badges->option($opcion) ?></li>
                    <?php continue; } $seccion = $entry['item']; ?>
                    <div class="dropdown-container">
                        <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown hover-primary d-flex align-items-center justify-between w-100">
                            <span><?= htmlspecialchars($seccion['nombre']) ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                        </button>
                        <div class="dropdown-content-submenu d-none w-100">
                            <ul class="border-none p-0 ps-2 text-black-light no-column">
                                <?php foreach ($seccion['opciones']['data'] ?? [] as $opcion) { if (!$opcion['r']) { continue; } ?>
                                <?php $optionUrl = $url.'/'.($opcion['ruta'] != "" ? $opcion['ruta'] : "inicio"); ?>
                                <li class="dropdown-item d-flex justify-between gap-2 hover-primary" data-url="<?= htmlspecialchars($optionUrl, ENT_QUOTES, 'UTF-8') ?>" onclick="location.href='<?= $optionUrl ?>'"><span><?= $opcion['nombre'] ?></span><?= $badges->option($opcion) ?></li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <?php } ?>
        <div><button type="button" onClick="window.open('<?= $url ?>/principal/ayuda', '_blank')" class="btn btn-dropdown">Ayuda</button></div>
    </div>
</div>
<?php require __DIR__.'/Components/sidebarState.php'; ?>
