<?php
/**
 * Parametrización > Tesorería > Medios de Pago > Ver: el medio y los documentos
 * en los que está. Datos y métodos:
 * assets/js/Parametrizacion/Tesoreria/medios_pago.js.
 *
 * @var array{codigo: string, editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_encabezado.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objGuardado.use === 'N' ? 'Se escoge en los descuentos de nómina sin situación de fondos.' : 'Se escoge en los recaudos y egresos sin situación de fondos, en lugar de una cuenta bancaria.' }}</p>
<?php if ($data['editable']) { ?>
            <span class="d-flex gap-1">
                <button type="button" class="btn btn-white text-nowrap" :disabled="isLoading" @click="cambiarEstado(objGuardado)">{{ objGuardado.active ? 'Desactivar' : 'Activar' }}</button>
                <button type="button" class="btn btn-primary text-nowrap" @click="abrirEditar(strCodigo)">Editar</button>
            </span>
<?php } ?>
        </div>
<?php require dirname(__DIR__).'/_advertencias.php'; ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Documentos en los que está <span class="panel-formulario__contador">{{ totalDocumentos }}</span></h2>
                            <span class="panel-formulario__etiqueta">Activos</span>
                        </header>
                        <p v-if="!arrUsos.length" class="panel-formulario__vacio">Todavía no se ha usado.</p>
                        <div v-else class="overflow-auto">
                            <table class="table fw-normal">
                                <thead><tr class="text-center"><th>Documento</th><th>Cuántos</th><th>Último</th><th>Valor</th></tr></thead>
                                <tbody>
                                    <tr v-for="uso in arrUsos" :key="uso.label">
                                        <td>{{ uso.label }}</td>
                                        <td class="text-center">{{ uso.documents }}</td>
                                        <td class="text-center text-nowrap">{{ fechaCorta(uso.last) }}</td>
                                        <td class="text-right text-nowrap">{{ pesos(uso.value) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Cuenta contable</dt><dd>{{ objGuardado.account.code || 'Sin cuenta' }} - {{ objGuardado.account.name || 'No está en el plan de cuentas' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ objGuardado.use === 'N' ? 'No lleva: queda a nombre de la entidad' : conNombre(objGuardado.third_party) || 'Sin tercero' }}</dd></div>
                        </dl>
                    </section>
                </div>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
