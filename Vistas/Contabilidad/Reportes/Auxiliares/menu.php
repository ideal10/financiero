<?php headerAdmin($data); ?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/auxiliar-cuenta'">Auxiliar por cuenta</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/auxiliar-tercero'">Auxiliar por tercero</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/auxiliar-cuenta-tercero'">Auxiliar por cuenta y tercero</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/auxiliar-tercero-cuenta'">Auxiliar por tercero y cuenta</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/movimientos-periodo'">Movimientos por periodos</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/auxiliar-cuentas'">Auxiliar de varias cuentas</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/balance-prueba-terceros'">Balance de prueba por terceros</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
