<?php
/**
 * El campo de la cuenta contable, en Medios de Pago y Cuentas Bancarias. Se
 * escoge en _ventana_cuentas.php (catalogo_comun.js).
 *
 * @var string $strBloqueada  la expresión de Vue que dice cuándo no se puede cambiar
 */
?>
                        <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objCuenta.code, 'selector-catalogo--bloqueado': <?= $strBloqueada ?> }" role="button" tabindex="0" :aria-disabled="String(<?= $strBloqueada ?>)" @click="<?= $strBloqueada ?> || abrirCuentas()" @keydown.enter.prevent="<?= $strBloqueada ?> || abrirCuentas()" @keydown.space.prevent="<?= $strBloqueada ?> || abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta contable<span class="text-danger">*</span></span>
                            <span v-if="objCuenta.code" class="selector-catalogo__valor" :title="objCuenta.code + ' ' + objCuenta.name"><strong>{{ objCuenta.code }}</strong>{{ objCuenta.name || 'No está en el plan de cuentas' }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta contable</span>
                        </div>
