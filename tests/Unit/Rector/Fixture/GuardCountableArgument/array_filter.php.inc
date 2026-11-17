<?php

$capturas = array_filter($arrCuentasUsadas, function ($e) use ($cuenta) {
    return $e['cuenta'] == $cuenta;
});
$debito = current(array_filter($cuentas, fn ($c) => $c['debito'] === 'S'))['cuenta'];
$otros = array_filter(obtenerCuentas());

?>
-----
<?php

$capturas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas, function ($e) use ($cuenta) {
    return $e['cuenta'] == $cuenta;
}) : [];
$debito = current(is_array($cuentas) ? array_filter($cuentas, fn ($c) => $c['debito'] === 'S') : [])['cuenta'];
$otros = is_array($legacyCountable = obtenerCuentas()) ? array_filter($legacyCountable) : [];

?>
