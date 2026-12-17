<?php
/**
 * RETIRED: Tesorería > Herramientas > Cambio de banco (the menu of the bank
 * change screens) now lives at tesoreria/cambio-banco/menu
 * (app/Http/Controllers/Tesoreria/Herramientas/CambioBancoMenuController.php). This page only
 * forwards the menu option, old links and bookmarks there. The option keeps
 * the route teso-modificabancos, which carries the permissions of every bank
 * change screen.
 */
header('Location: tesoreria/cambio-banco/menu');
exit;
