<?php
/**
 * La ventana de cuentas bancarias (modal_cuentas.php) sola en una página, para el
 * recuadro de las páginas antiguas. Datos y métodos: assets/js/Tesoreria/ventana_cuentas.js.
 *
 * @var array{cuentas: list<array<string, mixed>>, campos: array<string, string>, saldo: bool, enviar: bool} $data
 */
use App\Html;

header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');
$saldoMinimo = $data['saldo'] ? '0' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cuentas bancarias</title>
    <link rel="stylesheet" href="<?= URL ?>/css/normalize.css">
    <link rel="stylesheet" href="<?= URL ?>/css/style.css?v=<?= Html::assetVersion(BASE_URL.'/css/style.css') ?>">
</head>
<body>
    <div id="ventanaCuentas" class="ventana-marco">
<?php require __DIR__.'/modal_cuentas.php'; ?>
    </div>
    <script type="application/json" id="datosCuentas"><?= json_encode(['cuentas' => $data['cuentas'], 'campos' => (object) $data['campos'], 'enviar' => $data['enviar']], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <script src="<?= URL ?>/node_modules/vue3/dist/vue.global.js"></script>
    <script type="module" src="<?= media() ?>/js/Tesoreria/ventana_cuentas.js?v=<?= Html::assetVersion(BASE_URL.'/assets/js/Tesoreria/ventana_cuentas.js') ?>"></script>
</body>
</html>
