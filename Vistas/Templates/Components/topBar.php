<?php
/**
 * The top bar of the new interface, shared by the Vue screens
 * (headerAdmin.php) and the legacy pages (legacyHeader.php).
 *
 * Left, where the user is: the green menu toggle, the IDEAL 10 logo (a link home)
 * and the module as the title, with "IDEAL 10" small above it and, after
 * the module, the group, section and option of the page as the sidebar
 * found them (window.menuSidebarTrail, from sidebarState.php). Right, the
 * "?" that opens the help of the page's module (toggleTopBarHelp() in
 * css/programas.js, from /principal/ayuda-rapida), then who works and for whom: the entity (shield, name, NIT) and, after a divider,
 * the user with the photo that opens the user menu. The old tagline
 * ("Informacion Digital Estrategica...") is left to the login page.
 * The classes are the bar's own (top-bar-*, in css/style.css), so the old
 * css2/css3/css4 rules on h2, h3 or p of legacy pages do not reach it.
 *
 * @var string $topBarUrl the app root the links point at
 * @var string $topBarModule the module or screen title; empty shows only IDEAL 10
 * @var int|null $topBarModuleId the financiero module of the page, for the help panel
 * @var string $topBarEntity configbasica.razonsocial
 * @var string $topBarAcronym configbasica.sigla, shown instead of a name too long for the bar
 * @var string $topBarNit configbasica.nit
 * @var string $topBarLogo the entity's shield
 * @var string $topBarPhoto the user's photo
 * @var bool $topBarMenuToggle whether the page has the sidebar to fold
 */
use App\Html;
use App\Navigation\TopBar;

$topBarEntityName = TopBar::entityName($topBarEntity);
?>
<header class="header-content top-bar" id="app-top-bar">
    <div class="top-bar-inner">
        <div class="top-bar-start">
            <?php if ($topBarMenuToggle) { ?>
            <button type="button" onclick="toggleMenu()" class="btn btn-primary btn-primary-hover d-flex justify-between align-items-center" title="Menú" aria-label="Mostrar u ocultar el menú">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.3.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M96 160C96 142.3 110.3 128 128 128L512 128C529.7 128 544 142.3 544 160C544 177.7 529.7 192 512 192L128 192C110.3 192 96 177.7 96 160zM96 320C96 302.3 110.3 288 128 288L512 288C529.7 288 544 302.3 544 320C544 337.7 529.7 352 512 352L128 352C110.3 352 96 337.7 96 320zM544 480C544 497.7 529.7 512 512 512L128 512C110.3 512 96 497.7 96 480C96 462.3 110.3 448 128 448L512 448C529.7 448 544 462.3 544 480z"/></svg>
            </button>
            <?php } ?>
            <a class="header-home top-bar-home" href="<?= Html::escape($topBarUrl) ?>/principal/inicio" title="Inicio">
                <img class="top-bar-logo" src="<?= Html::escape($topBarUrl) ?>/assets/img/logo_ideal.jpeg" alt="IDEAL 10">
            </a>
            <div class="top-bar-title">
                <?php if ($topBarModule !== '') { ?>
                <span class="top-bar-product">IDEAL 10</span>
                <span class="top-bar-heading">
                    <span class="top-bar-module"><?= Html::escape($topBarModule) ?></span>
                    <span class="top-bar-trail" hidden></span>
                    <script>
                        (function () {
                            const trail = document.currentScript.previousElementSibling;
                            const names = Array.isArray(window.menuSidebarTrail) ? window.menuSidebarTrail : [];
                            names.forEach(function (name, index) {
                                const separator = document.createElement('span');
                                separator.className = 'top-bar-trail-separator';
                                separator.setAttribute('aria-hidden', 'true');
                                separator.textContent = '›';
                                const item = document.createElement('span');
                                item.className = index === names.length - 1 ? 'top-bar-trail-current' : 'top-bar-trail-item';
                                item.textContent = name;
                                trail.append(separator, item);
                            });
                            trail.hidden = names.length === 0;
                        })();
                    </script>
                </span>
                <?php } else { ?>
                <span class="top-bar-module">IDEAL 10</span>
                <?php } ?>
            </div>
        </div>
        <div class="top-bar-end">
            <?php if (!empty($_SESSION)) { ?>
            <div class="dropdown-container top-bar-help">
                <button type="button" class="top-bar-icon" onclick="toggleTopBarHelp(this)" data-url="<?= Html::escape($topBarUrl.'/principal/ayuda-rapida'.($topBarModuleId !== null ? '?modulo='.$topBarModuleId : '')) ?>" data-home-url="<?= Html::escape($topBarUrl) ?>/principal/ayuda" title="Ayuda" aria-label="Ayuda" aria-haspopup="true" aria-expanded="false">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M9.3 9.2a2.8 2.8 0 0 1 5.4 1c0 1.9-2.7 2.5-2.7 4"/><path d="M12 17.3h.01"/></svg>
                </button>
                <?php /* Its own classes, not .dropdown-content, which the legacy css2/css3 style as a big menu. */ ?>
                <div class="top-bar-panel d-none">
                    <div class="top-bar-panel-title">Ayuda</div>
                    <p class="top-bar-panel-note">Cargando…</p>
                </div>
            </div>
            <span class="top-bar-divider" aria-hidden="true"></span>
            <?php /* The agenda's notices over any page. data-user tells apart who shares the browser, without naming them. */ ?>
            <script defer src="<?= Html::escape($topBarUrl) ?>/assets/js/utils/avisos_agenda.js?v=<?= Html::assetVersion(dirname(__DIR__, 3).'/assets/js/utils/avisos_agenda.js') ?>" data-url="<?= Html::escape($topBarUrl) ?>/mipg/procesos/agenda/avisos" data-user="<?= substr(hash('sha256', (string) ($_SESSION['cedulausu'] ?? '')), 0, 12) ?>"></script>
            <?php } ?>
            <div class="top-bar-entity" title="<?= Html::escape($topBarEntityName.' · NIT '.$topBarNit) ?>">
                <img class="top-bar-shield" src="<?= Html::escape($topBarLogo) ?>" alt="">
                <div class="top-bar-text">
                    <span class="top-bar-name"><?= Html::escape(TopBar::shortEntityName($topBarEntity, $topBarAcronym)) ?></span>
                    <span class="top-bar-detail">NIT <?= Html::escape($topBarNit) ?></span>
                </div>
            </div>
            <span class="top-bar-divider" aria-hidden="true"></span>
            <?php if (empty($_SESSION)) { ?>
            <div class="top-bar-user">
                <span class="top-bar-closed">Sesión cerrada</span>
                <button type="button" onclick="window.location.href='<?= Html::escape($topBarUrl) ?>/auth/login'" class="btn btn-white">Iniciar sesión</button>
            </div>
            <?php } else { ?>
            <div class="top-bar-user">
                <div class="top-bar-text text-right">
                    <span class="top-bar-name"><?= Html::escape(TopBar::personName((string) ($_SESSION['usuario'] ?? ''))) ?></span>
                    <span class="top-bar-detail"><?= Html::escape(TopBar::personName((string) ($_SESSION['perfil'] ?? ''))) ?></span>
                </div>
                <div class="dropdown-container">
                    <div onclick="showDropdown(this)" class="top-bar-avatar" title="Mi cuenta">
                        <img class="img-contain" src="<?= Html::escape($topBarPhoto) ?>" alt="">
                    </div>
                    <div class="d-none dropdown-content border border-radius bg-white">
                        <?php $userMenuUrl = $topBarUrl; require __DIR__.'/userMenu.php'; ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</header>
