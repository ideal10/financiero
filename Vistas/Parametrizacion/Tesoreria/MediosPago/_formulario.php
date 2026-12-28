<?php
/**
 * El formulario de Crear y Editar, con el resumen de lo que falta para guardar.
 * Datos y métodos: assets/js/Parametrizacion/Tesoreria/medios_pago.js.
 */
use Modules\Tesoreria\MedioPago\MedioPagoForm;

$strBloqueada = 'false';
$strGuardar = 'Guardar medio de pago';
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del medio de pago</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>¿Dónde se va a usar?<b class="text-danger">*</b></p>
                    <div class="opciones-tarjeta" role="group" aria-label="¿Dónde se va a usar?">
                        <button v-for="[valor, titulo, texto] in [['T', 'Tesorería', 'Recaudos y egresos sin situación de fondos: FONPET, ADRES, ministerios.'], ['N', 'Nómina', 'Descuentos a los empleados que se quedan en la entidad.']]" :key="valor" type="button" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': objForm.uso === valor }" :aria-pressed="String(objForm.uso === valor)" :disabled="strCodigo !== '' && objForm.uso !== valor" @click="objForm.uso = valor"><strong>{{ titulo }}</strong><span>{{ texto }}</span></button>
                    </div>
                    <p class="panel-formulario__paso"><span>2</span>Cómo se llama y con qué se contabiliza</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="<?= MedioPagoForm::NAME_LENGTH ?>" placeholder="Por ejemplo: FONPET" autocomplete="off">
                        </div>
<?php require dirname(__DIR__).'/_cuenta_contable.php'; ?>
                        <selector-tercero v-if="objForm.uso === 'T'" class="campo-ancho" requerido :documento="objTercero.code" :nombre="objTercero.name" :bloqueado="objGuardado.third_party_is_used" :url="urlTerceros" @elegir="elegirTercero"></selector-tercero>
                    </div>
                    <p v-if="objGuardado.third_party_is_used" class="celda-secundaria">Ya hay recaudos con este tercero como medio de pago: si cambia, no lo encontrarían.</p>
                    <p v-else-if="objForm.uso === 'N'" class="celda-secundaria">No lleva tercero: el descuento queda a nombre de la entidad.</p>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objForm.nombre || '—' }}</dd></div>
                        <div><dt>Uso</dt><dd>{{ { T: 'Tesorería', N: 'Nómina' }[objForm.uso] || '—' }}</dd></div>
                        <div><dt>Código</dt><dd>{{ strCodigo ? objGuardado.number : objSiguientes[objForm.uso] || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Cuenta contable</dt><dd>{{ conNombre(objCuenta) || '—' }}</dd></div>
                        <div v-if="objForm.uso === 'T'" class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objTercero) || '—' }}</dd></div>
                    </dl>
<?php require dirname(__DIR__).'/_guardar.php'; ?>
                </section>
            </div>
