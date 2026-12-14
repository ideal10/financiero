<?php

declare(strict_types=1);

namespace Tools\Rector\LegacyInterface;

use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Swaps the legacy page header for the layout of the new interface.
 *
 * Legacy pages print the blue title bar (barra_imagenes() in JS plus
 * cuadro_titulos()) and the horizontal dropdown menu (menu_desplegable()) as
 * rows of a table; the new interface (Vistas/Templates/headerAdmin.php) has a
 * collapsible module sidebar and a white header around the page content. The
 * header table goes away and the page gets that layout written into its own
 * markup, with the sidebar and header included from shared templates:
 *
 *   <body>
 *       <table>
 *           <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos(); ?></tr>
 *           <tr><?php menu_desplegable("teso"); ?></tr>
 *       </table>
 *       ...
 *   </body>
 *   →
 *   <body>
 *       <div class="d-flex" style="height:100vh">
 *       <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
 *       <div class="w-100 content-display">
 *       <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
 *       ...
 *       </div>
 *       </div>
 *   </body>
 *
 * The layout opens at <body> and closes before every </body> (pages ending in
 * several branches close it in each), not where the header was: many pages
 * nest the header in a <div id="myapp"> or a wrapper that closes after the
 * toolbar, which would close the layout early. The <title>, which
 * barra_imagenes() used to overwrite from JS, is written the same way.
 *
 * Handles the header and menu in one table, the header in a <header> with the
 * menu later in a <nav> (Vue pages), the menu as a bare call or in a table of
 * its own, and tables that keep more rows after the menu. Pages with any
 * other shape, or without a single <body> before the header, are left alone.
 */
final class ReplaceLegacyHeaderRector extends AbstractInlineHtmlRector
{
    /**
     * Module names barra_imagenes() (css/programas.js) put in the title.
     */
    private const MODULE_TITLES = [
        'plan' => 'Planeacion estrategica', 'acti' => 'Activos fijos', 'adm' => 'Administración',
        'cont' => 'Contabilidad', 'contra' => 'Contratación', 'hum' => 'Gestion humana',
        'presu' => 'Presupuesto', 'inve' => 'Almacen', 'meci' => 'Herramientas MIPG',
        'serv' => 'Servicios publicos', 'teso' => 'Tesoreria', 'ccpet' => 'Presupuesto',
        'info' => 'Informes', 'para' => 'Parametrización', 'trans' => 'Area de movilidad',
        'ayuda' => 'Ayuda',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Replace the legacy header and dropdown menu with the new interface layout', [
            new CodeSample(
                <<<'CODE_SAMPLE'
<body>
    <table>
        <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos(); ?></tr>
        <tr><?php menu_desplegable("teso"); ?></tr>
    </table>
    <form name="form2" method="post"></form>
</body>
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
    <form name="form2" method="post"></form>
    </div>
    </div>
</body>
CODE_SAMPLE,
            ),
        ]);
    }

    protected function refactorTemplate(InlineHtmlTemplate $template): void
    {
        $html = $template->html();
        $cuadro = $template->blockPattern('cuadro_titulos\s*\(\s*\)');
        $menuBlocks = $template->blocksMatching('menu_desplegable\s*\(\s*([\'"])([\w-]*)\1\s*\)');
        $menu = $template->blockPattern('menu_desplegable\s*\(\s*([\'"])[\w-]*\1\s*\)');

        $headerPattern = '~(?<indent>^[ \t]*)?(?<header><header\b[^>]*>\s*)?(?<table><table\b[^>]*>)\s*'
            .'<tr\b[^>]*>\s*<script\b[^>]*>\s*barra_imagenes\(\s*([\'"])(?<module>[\w-]*)\4\s*\)\s*;?\s*</script>\s*'
            .$cuadro.'\s*</tr>~m';
        if (preg_match_all($headerPattern, $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) !== 1) {
            return;
        }
        // One menu call at most: more would mean a shape these patterns do not know.
        if (count($menuBlocks) > 1) {
            return;
        }

        $match = $matches[0];
        $start = $match[0][1];
        $end = $start + strlen($match[0][0]);
        if (preg_match_all('~<body\b[^>]*>~i', $html, $bodies, PREG_OFFSET_CAPTURE) !== 1 || $bodies[0][0][1] > $start) {
            return;
        }

        $bodyEnd = $bodies[0][0][1] + strlen($bodies[0][0][0]);
        // The layout is indented like the first line inside <body>.
        preg_match('~\G[^\n]*\n(?:[ \t]*\n)*([ \t]*)~', $html, $firstLine, 0, $bodyEnd);
        $bodyIndent = $firstLine[1] ?? '';

        $indent = $match['indent'][0] ?? '';
        $inHeaderTag = ($match['header'][0] ?? '') !== '';
        $titleModule = $match['module'][0];
        $module = $menuBlocks === [] ? $titleModule : array_values($menuBlocks)[0][2];

        $rest = substr($html, $end);
        $closeHeader = $inHeaderTag ? '\s*</header>' : '';
        $menuRow = '(?:<tr\b[^>]*>\s*)?'.$menu.'\s*(?:</tr>)?';
        $menuDone = false;
        if (preg_match('~^\s*'.$menuRow.'\s*</table>'.$closeHeader.'~', $rest, $tail) === 1) {
            // Header and menu rows are the whole table.
            $replacement = '';
            $menuDone = true;
        } elseif (preg_match('~^\s*</table>'.$closeHeader.'~', $rest, $tail) === 1) {
            // The header has a table of its own; the menu comes later.
            $replacement = '';
        } elseif ($inHeaderTag) {
            return;
        } elseif (preg_match('~^\s*'.$menuRow.'~', $rest, $tail) === 1) {
            // More rows follow the menu: keep the table open for them.
            $replacement = $indent.$match['table'][0];
            $menuDone = true;
        } else {
            $tail = [''];
            $replacement = $indent.$match['table'][0];
        }

        $after = substr($rest, strlen($tail[0]));
        if ($replacement === '') {
            // Nothing left of the header: drop its line too.
            $after = preg_replace('~^[ \t]*\R~', '', $after);
        }
        $html = substr($html, 0, $start).$replacement.$after;

        $templateData = "['modulo' => '".$module."']";
        $opening = "\n".$bodyIndent.'<div class="d-flex" style="height:100vh">'
            ."\n".$bodyIndent."<?php getTemplateLegacy('legacySidebar', ".$templateData.'); ?>'
            ."\n".$bodyIndent.'<div class="w-100 content-display">'
            ."\n".$bodyIndent."<?php getTemplateLegacy('legacyHeader', ".$templateData.'); ?>';
        $html = substr($html, 0, $bodyEnd).$opening.substr($html, $bodyEnd);

        if (! $menuDone && $menuBlocks !== []) {
            $menuElement = '(?:<table\b[^>]*>\s*<tr\b[^>]*>\s*'.$menu.'\s*</tr>\s*</table>|<tr\b[^>]*>\s*'.$menu.'\s*</tr>|'.$menu.'\s*</tr>|'.$menu.')';
            // Drop the whole line when the menu is alone on it, else just the menu.
            $html = preg_replace('~^[ \t]*'.$menuElement.'[ \t]*\R?~m', '', $html, 1, $removed);
            if ($removed === 0) {
                $html = preg_replace('~'.$menuElement.'~', '', $html, 1);
            }
        }

        $html = preg_replace_callback(
            '~^(?<indent>[ \t]*)</body>|</body>~mi',
            static fn (array $body): string => isset($body['indent'])
                ? $bodyIndent."</div>\n".$bodyIndent."</div>\n".$body[0]
                : '</div></div>'.$body[0],
            $html,
            flags: PREG_UNMATCHED_AS_NULL,
        );

        $template->setHtml($this->withModuleTitle($html, $titleModule));
    }

    /**
     * The title barra_imagenes() set from JS, when the page has a single
     * plain <title> (no PHP in it).
     */
    private function withModuleTitle(string $html, string $module): string
    {
        if (preg_match_all('~<title\b[^>]*>[^<\x1A]*</title>~i', $html) !== 1 || preg_match_all('~<title\b~i', $html) !== 1) {
            return $html;
        }
        $title = mb_strtoupper('IDEAL 10'.(isset(self::MODULE_TITLES[$module]) ? ' - '.self::MODULE_TITLES[$module] : ''), 'UTF-8');

        return preg_replace('~(<title\b[^>]*>)[^<]*(</title>)~i', '${1}'.$title.'${2}', $html, 1);
    }
}
