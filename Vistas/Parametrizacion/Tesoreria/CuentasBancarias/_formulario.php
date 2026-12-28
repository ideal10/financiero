<?php
/**
 * El formulario de Crear y Editar, con el resumen de lo que falta para guardar.
 * Datos y métodos: assets/js/Parametrizacion/Tesoreria/cuentas_bancarias.js.
 */
$strBloqueada = 'objGuardada.has_movements';
$strGuardar = 'Guardar cuenta';
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la cuenta</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>En qué banco está</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="campo-ancho" etiqueta="Banco" requerido :documento="objBanco.code" :nombre="objBanco.name" :bloqueado="objGuardada.checkbooks > 0" :url="urlBancos" @elegir="elegirBanco"></selector-tercero>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="numero">Número de la cuenta<span class="text-danger">*</span></label>
                            <input type="text" id="numero" v-model="objForm.numero" inputmode="numeric" maxlength="40" autocomplete="off" placeholder="Como aparece en el extracto" :disabled="isNumeroBloqueado">
                        </div>
                        <div class="form-control">
                            <span class="form-label">Tipo<span class="text-danger">*</span></span>
                            <div class="segmentado" role="group" aria-label="Tipo de cuenta">
                                <button v-for="tipo in ['Ahorros', 'Corriente']" :key="tipo" type="button" :class="{ 'segmentado--activo': objForm.tipo === tipo }" :aria-pressed="String(objForm.tipo === tipo)" :disabled="objGuardada.checkbooks > 0" @click="objForm.tipo = tipo">{{ tipo }}</button>
                            </div>
                        </div>
                    </div>
                    <p v-if="objGuardada.checkbooks > 0" class="celda-secundaria">Tiene chequeras: no se puede cambiar el banco, el número ni el tipo.</p>
                    <p v-else-if="objGuardada.number_is_used" class="celda-secundaria">El número ya está en documentos: si cambia, no la encontrarían.</p>

                    <p class="panel-formulario__paso"><span>2</span>Dónde se contabiliza</p>
                    <div class="panel-formulario__rejilla">
<?php require dirname(__DIR__).'/_cuenta_contable.php'; ?>
                    </div>
                    <p v-if="objGuardada.has_movements" class="celda-secundaria">Ya tiene movimientos: no se puede cambiar su cuenta contable.</p>
                    <p v-if="avisoTipo" class="nota-ayuda nota-ayuda--alerta">{{ avisoTipo }}</p>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Banco</dt><dd>{{ objBanco.name || objBanco.code || '—' }}</dd></div>
                        <div><dt>Número</dt><dd>{{ numeroLimpio || '—' }}</dd></div>
                        <div><dt>Tipo</dt><dd>{{ objForm.tipo || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Cuenta contable</dt><dd>{{ conNombre(objCuenta) || '—' }}</dd></div>
                    </dl>
<?php require dirname(__DIR__).'/_guardar.php'; ?>
                </section>
            </div>
