#!/usr/bin/env php
<?php
/**
 * Generador de scaffolding: Controlador, Modelo, Vistas, JS y bloque de rutas.
 *
 * Uso (desde la raíz del proyecto, p. ej. c:\xampp_7\htdocs\financiero):
 *
 *   php tools/scaffold/scaffold.php generate \
 *     --namespace="ServiciosPublicos/Procesos" \
 *     --class="EjemploProceso" \
 *     --title="Ejemplo de proceso" \
 *     --url-prefix="servicios-publicos/procesos/ejemplo-proceso" \
 *     --rutas="serviciospublicos" \
 *     --modulo="serv"
 *
 * Opcional:
 *   --pages="crear,buscar,ver"   (por defecto las tres; puede ser una lista cualquiera, p. ej. informe)
 *   --dry-run                    (solo muestra rutas de archivos y rutas HTTP)
 *
 * Revertir un scaffolding erróneo:
 *
 *   php tools/scaffold/scaffold.php destroy \
 *     --namespace="ServiciosPublicos/Procesos" \
 *     --class="EjemploProceso" \
 *     --rutas="serviciospublicos" \
 *     --yes
 *
 * destroy requiere --yes (obligatorio). Usa --dry-run para ver qué se borraría.
 * Las plantillas están en tools/scaffold/templates/ (puedes editarlas).
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "Ejecutar solo en CLI.\n");
    exit(1);
}

$baseDir = realpath(dirname(__DIR__, 2));
if ($baseDir === false) {
    fwrite(STDERR, "No se pudo resolver la raíz del proyecto.\n");
    exit(1);
}

$cmd = $argv[1] ?? '';
if ($cmd === '' || $cmd === '-h' || $cmd === '--help') {
    echo file_get_contents(__DIR__ . '/README.txt');
    exit($cmd === '' ? 1 : 0);
}

if ($cmd !== 'generate' && $cmd !== 'destroy') {
    fwrite(STDERR, "Comando desconocido. Usa: generate | destroy  (php tools/scaffold/scaffold.php --help)\n");
    exit(1);
}

$opts = parse_cli_opts(array_slice($argv, 2));

if ($cmd === 'destroy') {
    run_destroy($baseDir, $opts);
    exit(0);
}

$required = ['namespace', 'class', 'title', 'url-prefix', 'rutas', 'modulo'];
foreach ($required as $k) {
    if (empty($opts[$k])) {
        fwrite(STDERR, "Falta --{$k}\n");
        exit(1);
    }
}

$namespace = trim(str_replace('\\', '/', $opts['namespace']), '/');
$class = $opts['class'];
$title = $opts['title'];
$urlPrefix = trim($opts['url-prefix'], '/');
$rutasFile = preg_replace('/\.php$/i', '', $opts['rutas']);
$modulo = $opts['modulo'];
$pages = array_map('trim', explode(',', $opts['pages'] ?? 'crear,buscar,ver'));
$pages = array_values(array_filter($pages));
if ($pages === []) {
    $pages = ['crear', 'buscar', 'ver'];
}

$dry = !empty($opts['dry-run']);

if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $class)) {
    fwrite(STDERR, "--class debe ser un identificador PHP válido (PascalCase recomendado).\n");
    exit(1);
}

$kebab = pascal_to_kebab($class);
$snake = str_replace('-', '_', $kebab);
$relToJsRoot = relative_prefix_to_js_root($namespace);

$tplDir = __DIR__ . '/templates';

$paths = [
    'controller' => "{$baseDir}/Controladores/{$namespace}/{$class}.php",
    'model' => "{$baseDir}/Modelos/{$namespace}/{$class}Model.php",
    'js' => "{$baseDir}/assets/js/{$namespace}/{$snake}.js",
    'rutas' => "{$baseDir}/Rutas/{$rutasFile}.php",
];

$viewDir = "{$baseDir}/Vistas/{$namespace}/{$class}";
$viewFiles = [];
foreach ($pages as $action) {
    $viewFiles[$action] = "{$viewDir}/{$kebab}-{$action}.php";
}

if ($dry) {
    echo "[dry-run] Archivos a crear:\n";
    echo "  {$paths['controller']}\n";
    echo "  {$paths['model']}\n";
    echo "  {$paths['js']}\n";
    foreach ($viewFiles as $p) {
        echo "  {$p}\n";
    }
    echo "\nRutas ({$paths['rutas']}):\n";
    foreach ($pages as $action) {
        $trail = $action === 'ver' ? "{$urlPrefix}/ver/" : "{$urlPrefix}/{$action}/";
        echo "  \$router->setRoute(\"{$trail}\", \"{$namespace}/{$class}/{$action}\");\n";
    }
    exit(0);
}

foreach (['controller', 'model'] as $k) {
    if (file_exists($paths[$k])) {
        fwrite(STDERR, "Ya existe: {$paths[$k]}\n");
        exit(1);
    }
}
if (file_exists($paths['js'])) {
    fwrite(STDERR, "Ya existe: {$paths['js']}\n");
    exit(1);
}
foreach ($viewFiles as $p) {
    if (file_exists($p)) {
        fwrite(STDERR, "Ya existe: {$p}\n");
        exit(1);
    }
}
if (!is_file($paths['rutas'])) {
    fwrite(STDERR, "Archivo de rutas no encontrado: {$paths['rutas']}\n");
    exit(1);
}

mkdir(dirname($paths['controller']), 0777, true);
mkdir(dirname($paths['model']), 0777, true);
mkdir(dirname($paths['js']), 0777, true);
mkdir($viewDir, 0777, true);

file_put_contents($paths['model'], render_template("{$tplDir}/model.php.tpl", [
    'CLASS_NAME' => $class,
]));

file_put_contents($paths['controller'], build_controller_php(
    $class,
    $namespace,
    $title,
    $urlPrefix,
    $modulo,
    $kebab,
    $pages
));

$viewTpl = file_get_contents("{$tplDir}/view.php.tpl");
foreach ($pages as $action) {
    $meta = page_meta($action);
    $body = render_template_string($viewTpl, [
        'TITLE' => $title,
        'ACTION_LABEL' => $meta['label'],
        'PAGE_TYPE' => (string) $meta['tipo_pagina'],
        'JS_PATH_REL' => "{$namespace}/{$snake}.js",
    ]);
    file_put_contents($viewFiles[$action], $body);
}

$jsTpl = file_get_contents("{$tplDir}/app.js.tpl");
file_put_contents($paths['js'], render_template_string($jsTpl, [
    'REL_TO_JS_ROOT' => $relToJsRoot,
]));

$routesBlock = build_routes_block($class, $urlPrefix, $namespace, $pages, $title);
inject_routes($paths['rutas'], $class, $routesBlock);

echo "Scaffolding generado correctamente.\n";
echo "  Controlador: {$paths['controller']}\n";
echo "  Modelo:      {$paths['model']}\n";
echo "  JS:          {$paths['js']}\n";
echo "  Vistas:      {$viewDir}/\n";
echo "  Rutas:       {$paths['rutas']} (bloque marcado SCAFFOLD:{$class})\n";
exit(0);

// --- funciones (destroy / rutas) ---

/**
 * Elimina archivos generados por scaffolding y el bloque SCAFFOLD en rutas.
 */
function run_destroy(string $baseDir, array $opts): void
{
    $required = ['namespace', 'class', 'rutas'];
    foreach ($required as $k) {
        if (empty($opts[$k])) {
            fwrite(STDERR, "destroy: falta --{$k}\n");
            exit(1);
        }
    }

    $dry = !empty($opts['dry-run']);
    $yes = !empty($opts['yes']);

    if (!$dry && !$yes) {
        fwrite(STDERR, "destroy: añade --yes para confirmar el borrado, o --dry-run para simular.\n");
        exit(1);
    }

    $namespace = trim(str_replace('\\', '/', $opts['namespace']), '/');
    $class = $opts['class'];
    $rutasFile = preg_replace('/\.php$/i', '', $opts['rutas']);
    $pages = array_map('trim', explode(',', $opts['pages'] ?? 'crear,buscar,ver'));
    $pages = array_values(array_filter($pages));
    if ($pages === []) {
        $pages = ['crear', 'buscar', 'ver'];
    }

    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $class)) {
        fwrite(STDERR, "--class debe ser un identificador PHP válido.\n");
        exit(1);
    }

    $kebab = pascal_to_kebab($class);
    $snake = str_replace('-', '_', $kebab);

    $paths = [
        'controller' => "{$baseDir}/Controladores/{$namespace}/{$class}.php",
        'model' => "{$baseDir}/Modelos/{$namespace}/{$class}Model.php",
        'js' => "{$baseDir}/assets/js/{$namespace}/{$snake}.js",
        'rutas' => "{$baseDir}/Rutas/{$rutasFile}.php",
    ];
    $viewDir = "{$baseDir}/Vistas/{$namespace}/{$class}";
    $viewFiles = [];
    foreach ($pages as $action) {
        $viewFiles[$action] = "{$viewDir}/{$kebab}-{$action}.php";
    }

    if ($dry) {
        echo "[dry-run destroy] Se eliminarían (si existen):\n";
        foreach (['controller', 'model', 'js'] as $k) {
            echo "  {$paths[$k]}\n";
        }
        foreach ($viewFiles as $p) {
            echo "  {$p}\n";
        }
        echo "  (carpeta vacía) {$viewDir}/\n";
        echo "\nRutas: quitar bloque /* SCAFFOLD:{$class} */ ... /* /SCAFFOLD:{$class} */ en\n  {$paths['rutas']}\n";
        if (!is_file($paths['rutas'])) {
            fwrite(STDERR, "Advertencia: archivo de rutas no encontrado.\n");
        }
        return;
    }

    $deleted = [];
    $missing = [];

    foreach (['controller', 'model', 'js'] as $k) {
        $p = $paths[$k];
        if (is_file($p)) {
            if (@unlink($p)) {
                $deleted[] = $p;
            } else {
                fwrite(STDERR, "No se pudo borrar: {$p}\n");
                exit(1);
            }
        } else {
            $missing[] = $p;
        }
    }

    foreach ($viewFiles as $p) {
        if (is_file($p)) {
            if (@unlink($p)) {
                $deleted[] = $p;
            } else {
                fwrite(STDERR, "No se pudo borrar: {$p}\n");
                exit(1);
            }
        } else {
            $missing[] = $p;
        }
    }

    if (is_dir($viewDir)) {
        $left = glob($viewDir . DIRECTORY_SEPARATOR . '*');
        if ($left === false || $left === []) {
            @rmdir($viewDir);
        } else {
            fwrite(STDERR, "Aviso: no se eliminó la carpeta (contiene otros archivos): {$viewDir}\n");
        }
    }

    if (!is_file($paths['rutas'])) {
        fwrite(STDERR, "Aviso: archivo de rutas no encontrado: {$paths['rutas']}\n");
        $routesOk = false;
    } else {
        $routesOk = remove_scaffold_routes($paths['rutas'], $class);
        if (!$routesOk) {
            fwrite(STDERR, "Aviso: no se encontró el bloque SCAFFOLD:{$class} en rutas (¿ya estaba quitado?).\n");
        }
    }

    $hadFiles = count($deleted) > 0;
    if (!$hadFiles && !$routesOk) {
        fwrite(STDERR, "Nada que eliminar: no había archivos del scaffolding ni bloque SCAFFOLD en rutas.\n");
        exit(1);
    }

    echo "destroy completado.\n";
    foreach ($deleted as $p) {
        echo "  eliminado: {$p}\n";
    }
    foreach ($missing as $p) {
        echo "  (no existía) {$p}\n";
    }
    if ($routesOk) {
        echo "  rutas: bloque SCAFFOLD:{$class} eliminado de {$paths['rutas']}\n";
    }
}

/**
 * Quita el bloque marcado por el generador entre SCAFFOLD:class y /SCAFFOLD:class.
 */
function remove_scaffold_routes(string $rutasPath, string $class): bool
{
    $content = file_get_contents($rutasPath);
    if ($content === false) {
        return false;
    }

    $begin = "/* SCAFFOLD:{$class}";
    $end = "/* /SCAFFOLD:{$class} */";
    $p0 = strpos($content, $begin);
    if ($p0 === false) {
        return false;
    }
    $p1 = strpos($content, $end, $p0);
    if ($p1 === false) {
        return false;
    }
    $pAfter = $p1 + strlen($end);

    $removeStart = $p0;
    if ($p0 >= 2 && substr($content, $p0 - 2, 2) === "\r\n") {
        $removeStart = $p0 - 2;
    } elseif ($p0 >= 1 && $content[$p0 - 1] === "\n") {
        $removeStart = $p0 - 1;
    }

    $tail = substr($content, $pAfter);
    if (strncmp($tail, "\r\n", 2) === 0) {
        $pAfter += 2;
    } elseif ($tail !== '' && $tail[0] === "\n") {
        $pAfter += 1;
    }

    $new = substr($content, 0, $removeStart) . substr($content, $pAfter);
    return file_put_contents($rutasPath, $new) !== false;
}

function parse_cli_opts(array $argv): array
{
    $out = [];
    foreach ($argv as $i => $arg) {
        if (strpos($arg, '--') !== 0) {
            continue;
        }
        $eq = strpos($arg, '=');
        if ($eq !== false) {
            $k = substr($arg, 2, $eq - 2);
            $out[$k] = substr($arg, $eq + 1);
        } else {
            $k = substr($arg, 2);
            $out[$k] = $argv[$i + 1] ?? true;
        }
    }
    return $out;
}

function pascal_to_kebab(string $s): string
{
    $s = preg_replace('/([a-z])([A-Z])/', '$1-$2', $s);
    return strtolower((string) $s);
}

function relative_prefix_to_js_root(string $namespace): string
{
    $depth = substr_count($namespace, '/') + 1;
    return str_repeat('../', $depth);
}

function page_meta(string $action): array
{
    $map = [
        'crear' => ['tipo_pagina' => 1, 'label' => 'Crear', 'perm' => 'w'],
        'buscar' => ['tipo_pagina' => 3, 'label' => 'Buscar', 'perm' => 'r'],
        'ver' => ['tipo_pagina' => 2, 'label' => 'Ver', 'perm' => 'r'],
    ];
    if (isset($map[$action])) {
        return $map[$action];
    }
    return ['tipo_pagina' => 2, 'label' => ucfirst($action), 'perm' => 'r'];
}

function render_template(string $file, array $vars): string
{
    return render_template_string(file_get_contents($file), $vars);
}

function render_template_string(string $tpl, array $vars): string
{
    foreach ($vars as $k => $v) {
        $tpl = str_replace('{{' . $k . '}}', $v, $tpl);
    }
    return $tpl;
}

function build_controller_php(
    string $class,
    string $namespace,
    string $title,
    string $urlPrefix,
    string $modulo,
    string $kebab,
    array $pages
): string {
    $viewNs = $namespace . '/' . $class;
    $snake = str_replace('-', '_', $kebab);
    $jsPath = '/' . $namespace . '/' . $snake . '.js';

    $lines = [];
    $lines[] = '<?php';
    $lines[] = "class {$class} extends Controllers";
    $lines[] = '{';
    $lines[] = '    private $request;';
    $lines[] = '    public function __construct()';
    $lines[] = '    {';
    $lines[] = '        session_start();';
    $lines[] = '        parent::__construct();';
    $lines[] = '        if (empty($_SESSION)) {';
    $lines[] = '            header("location: " . URL);';
    $lines[] = '            die();';
    $lines[] = '        }';
    $lines[] = "        \$raw = file_get_contents('php://input');";
    $lines[] = '        $this->request = json_decode($raw, true);';
    $lines[] = '    }';
    $lines[] = '';
    $lines[] = '    /* --------------------------';
    $lines[] = '                VISTAS';
    $lines[] = '    --------------------------- */';

    foreach ($pages as $action) {
        $meta = page_meta($action);
        $permFn = $meta['perm'] === 'w' ? 'checkPermiso("w")' : 'checkPermiso("r")';
        $viewFile = "{$kebab}-{$action}";
        $dataVar = controller_data_block($action, $title, $meta['tipo_pagina'], $modulo, $jsPath, $urlPrefix, $pages);

        if ($action === 'ver') {
            $lines[] = '    public function ver(string $params)';
            $lines[] = '    {';
            $lines[] = "        if ({$permFn}) {";
            $lines = array_merge($lines, indent_lines(explode("\n", $dataVar), 12));
            $lines[] = "            \$data['consecutivo'] = \$params;";
            $lines[] = "            \$this->view->getView(\$this, \"{$viewNs}/{$viewFile}\", \$data, true);";
            $lines[] = '        } else {';
            $lines[] = '            header("location: " . URL);';
            $lines[] = '            die();';
            $lines[] = '        }';
            $lines[] = '    }';
            $lines[] = '';
            continue;
        }

        $lines[] = "    public function {$action}()";
        $lines[] = '    {';
        $lines[] = "        if ({$permFn}) {";
        $lines = array_merge($lines, indent_lines(explode("\n", $dataVar), 12));
        $lines[] = "            \$this->view->getView(\$this, \"{$viewNs}/{$viewFile}\", \$data, true);";
        $lines[] = '        } else {';
        $lines[] = '            header("location: " . URL);';
        $lines[] = '            die();';
        $lines[] = '        }';
        $lines[] = '    }';
        $lines[] = '';
    }

    $lines[] = '    /* Métodos API: añade aquí setData(), getData(), etc. */';
    $lines[] = '}';
    return implode("\n", $lines) . "\n";
}

function controller_data_block(
    string $action,
    string $title,
    int $tipoPagina,
    string $modulo,
    string $jsPath,
    string $urlPrefix,
    array $allPages
): string {
    $lines = [];
    $lines[] = '$data[\'botones\'] = ' . botones_array_source($action, $urlPrefix, $allPages) . ';';
    $lines[] = "\$data['titulo_pagina'] = " . var_export($title, true) . ';';
    $lines[] = "\$data['nombre_tipo_pagina'] = " . var_export(page_meta($action)['label'], true) . ';';
    $lines[] = "\$data['tipo_pagina'] = {$tipoPagina};";
    $lines[] = "\$data['modulo'] = " . var_export($modulo, true) . ';';
    $lines[] = "\$data['vue'] = true;";
    $lines[] = "\$data['js'] = " . var_export($jsPath, true) . ';';
    return implode("\n", $lines);
}

/** Expresión PHP: URL . '/prefijo/sufijo' (válida en el controlador en runtime). */
function url_concat_expr(string $urlPrefix, string $pathSuffix): string
{
    $path = '/' . trim($urlPrefix, '/') . '/' . trim($pathSuffix, '/');
    return 'URL . ' . var_export($path, true);
}

/**
 * Literal PHP array (source) para $data['botones'], estilo del proyecto.
 */
function botones_array_source(string $action, string $urlPrefix, array $allPages): string
{
    $has = array_flip($allPages);
    $u = static fn(string $suf): string => url_concat_expr($urlPrefix, $suf);

    $parts = [];

    if ($action === 'crear') {
        $parts[] = '"guardar" => ["mostrar" => true, "funcion" => "save()"]';
        if (isset($has['buscar'])) {
            $parts[] = '"buscar" => ["mostrar" => true, "url" => ' . $u('/buscar') . ']';
        }
        $parts[] = '"duplicar_ventana" => ["mostrar" => true, "url" => ' . $u('/crear') . ']';
    } elseif ($action === 'buscar') {
        if (isset($has['crear'])) {
            $parts[] = '"nuevo" => ["mostrar" => true, "url" => ' . $u('/crear') . ']';
        }
        $parts[] = '"duplicar_ventana" => ["mostrar" => true, "url" => ' . $u('/buscar') . ']';
        $parts[] = '"excel" => ["mostrar" => true, "funcion" => "exportData(\'excel\')"]';
    } elseif ($action === 'ver') {
        if (isset($has['crear'])) {
            $parts[] = '"nuevo" => ["mostrar" => true, "url" => ' . $u('/crear') . ']';
        }
        $parts[] = '"guardar" => ["mostrar" => false, "funcion" => "update()"]';
        if (isset($has['buscar'])) {
            $parts[] = '"buscar" => ["mostrar" => true, "url" => ' . $u('/buscar') . ']';
        }
        $parts[] = '"ventana" => ["mostrar" => true]';
        $parts[] = '"pdf" => ["mostrar" => true, "funcion" => "exportData(\'pdf\')"]';
    } else {
        $parts[] = '"duplicar_ventana" => ["mostrar" => true, "url" => ' . $u('/' . $action) . ']';
    }

    return "[\n    " . implode(",\n    ", $parts) . "\n]";
}

function indent_lines(array $lines, int $spaces): array
{
    $pad = str_repeat(' ', $spaces);
    $out = [];
    foreach ($lines as $line) {
        $out[] = $line === '' ? '' : $pad . $line;
    }
    return $out;
}

function build_routes_block(string $class, string $urlPrefix, string $namespace, array $pages, string $title): string
{
    $lines = [];
    $lines[] = '';
    $lines[] = "    /* SCAFFOLD:{$class} — {$title} */";
    foreach ($pages as $action) {
        $trail = $action === 'ver'
            ? "{$urlPrefix}/ver/"
            : "{$urlPrefix}/{$action}/";
        $lines[] = "    \$router->setRoute(\"{$trail}\", \"{$namespace}/{$class}/{$action}\");";
    }
    $lines[] = "    /* /SCAFFOLD:{$class} */";
    return implode("\n", $lines);
}

function inject_routes(string $rutasPath, string $class, string $block): void
{
    $content = file_get_contents($rutasPath);
    $begin = "/* SCAFFOLD:{$class}";
    if (strpos($content, $begin) !== false) {
        fwrite(STDERR, "El archivo de rutas ya contiene SCAFFOLD:{$class}. No se modificó.\n");
        return;
    }
    $pos = strrpos($content, '?>');
    if ($pos === false) {
        file_put_contents($rutasPath, $content . $block . "\n");
        return;
    }
    $new = substr($content, 0, $pos) . $block . "\n" . substr($content, $pos);
    file_put_contents($rutasPath, $new);
}
