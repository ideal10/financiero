<?php

declare(strict_types=1);

/**
 * Files still allowed to reference the legacy `usuarios` table, with how
 * many statements each. Generated; do not edit by hand:
 *
 *     php tools/identity/user-table-inventory.php --allowlist
 *
 * See tests/Unit/Identity/UserTableGuardTest.php.
 *
 * @return array<string, int>
 */
return [
    'Database/Migraciones/2026_05_12_000018_update_usuario_ideal.php' => 1,
    'Librerias/core/Paginacion.php' => 2,
    'Modelos/Administracion/Reportes/AuditoriaModel.php' => 7,
    'Modelos/Administracion/Sistema/PerfilesModel.php' => 1,
    'Modelos/Administracion/Sistema/UsuariosModel.php' => 13,
    'Modelos/Auth/LoginModel.php' => 6,
    'adm-addusuario.php' => 1,
    'adm-alertascopia.php' => 1,
    'adm-bloqueos.php' => 1,
    'adm-cambiacontra.php' => 2,
    'adm-usuarios.php' => 4,
    'adm-verusuario.php' => 2,
    'ccp-adicioning.php' => 1,
    'ccp-cdp.php' => 1,
    'ccp-cdpnomina.php' => 1,
    'ccp-rp.php' => 1,
    'comun.inc' => 1,
    'modules/Tesoreria/CambioBanco/CambioBancoIngresoInternoRepository.php' => 2,
    'modules/Tesoreria/CambioBanco/CambioBancoRecaudoTransferenciaRepository.php' => 2,
    'modules/Tesoreria/CambioBanco/CambioBancoReciboRepository.php' => 2,
    'nuevo_index2.php' => 1,
    'presu-cdp.php' => 1,
    'presu-cdpnomina.php' => 1,
    'presu-principal.php' => 1,
    'presu-rp.php' => 1,
    'principal.php' => 1,
    'teso-egreso-ccpet.php' => 1,
    'teso-egreso.php' => 1,
    'teso-egresos-multicuenta-ccpet.php' => 1,
    'tools/identity/user-table-inventory.php' => 1,
    'trans-principal.php' => 1,
    'usuarios.php' => 1,
    'verusuario.php' => 2,
    'vue/herramientas_mipg/ventanilla_unica/crear/mipg-ventanillaUnicaCrear.php' => 1,
    'vue/herramientas_mipg/ventanilla_unica/editar/mipg-ventanillaUnicaEditar.php' => 2,
    'vue/herramientas_mipg/ventanilla_unica/visualizar/mipg-ventanillaUnicaVisualizar.php' => 1,
];
