<?php
/**
 * What legacy pages need at the top of the content column. The top bar is not
 * here: legacySidebar.php prints it with the menu, before this.
 * getTemplateLegacy('legacyHeader', ['modulo' => 'teso']).
 */
$topBarMarkUrl = App\Request::baseUrl();
?>
<?= App\Storage::urlScript() ?>
<?php require __DIR__.'/Components/topBarMark.php'; ?>
