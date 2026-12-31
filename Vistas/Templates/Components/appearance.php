<?php
/**
 * Puts on <html> what the user chose in Apariencia (the user menu), which the
 * library keeps in this browser. It goes before anything of the library is
 * painted, so the page does not change after it. The names are the ones of
 * the library's UiAppearance.
 */
?>
<script>try { ['uiFont', 'uiColors', 'uiText', 'uiDensity'].forEach(function (key) { var value = localStorage.getItem(key); if (value) { document.documentElement.dataset[key] = value; } }); } catch (e) {}</script>
