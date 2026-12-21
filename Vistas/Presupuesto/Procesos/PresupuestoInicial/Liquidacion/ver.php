<?php
/**
 * Presupuesto > Captura de presupuesto inicial > Liquidación del presupuesto
 * inicial: el resumen de la vigencia, la finalización con el acto
 * administrativo que lo liquida, lo de cada dependencia y el detalle por
 * dependencia (ingresos, funcionamiento y deuda, inversión). Estilos:
 * "Pantallas en paneles" y "Liquidación del presupuesto inicial" de
 * css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_liquidacion.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        El presupuesto inicial de la vigencia por dependencia: los ingresos y los gastos de funcionamiento, deuda e inversión de todas las bases de la red.
        Cuando ingresos y gastos son iguales y cada fuente cuadra, se finaliza con el acto administrativo que lo liquida; desde entonces las capturas
        de la vigencia no se pueden cambiar.
    </p>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">
        No se pudo leer la base de {{ arrSinLeer.join(', ') }}: sus gastos no están incluidos y no se puede finalizar.
    </p>
    <p v-if="!blnHayTablaCierre && !blnCargando" class="nota-ayuda nota-ayuda--alerta">
        Falta la tabla del cierre del presupuesto inicial en la base: ejecute las migraciones para poder finalizar.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen de la vigencia</h2>
            <span class="d-flex align-items-center gap-2">
                <label class="form-label m-0" for="liquidacion-vigencia">Vigencia</label>
                <select id="liquidacion-vigencia" v-model="strVigencia" class="pasos-proceso__vigencia" @change="cargar()" :disabled="blnCargando">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Ingresos</span>
                <strong>${{ formato(objTotales.ingresos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Gastos</span>
                <strong>${{ formato(objTotales.gastos) }}</strong>
                <span class="celda-secundaria">Funcionamiento y deuda ${{ formato(objTotales.funcionamiento) }} · Inversión ${{ formato(objTotales.inversion) }}</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="objTotales.diferencia != 0 ? 'resumen-modificacion__cifra--error' : 'resumen-modificacion__cifra--completa'">
                <span>Diferencia (ingresos − gastos)</span>
                <strong>${{ formato(objTotales.diferencia) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra" :class="objCierre ? 'resumen-modificacion__cifra--completa' : ''">
                <span>Estado</span>
                <strong>{{ objCierre ? 'Finalizado' : 'Sin finalizar' }}</strong>
                <span v-if="objCierre" class="celda-secundaria">Acto {{ objCierre.acto }}</span>
            </div>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>{{ objCierre ? 'Presupuesto finalizado' : 'Finalizar el presupuesto' }}</h2>
        </header>
        <template v-if="objCierre">
            <div class="finalizar-acto finalizar-acto--lista">
                <div>
                    <strong>Finalizado con el acto administrativo {{ objCierre.acto }}</strong>
                    <span class="celda-secundaria">El {{ fechaHora(objCierre.fecha) }}, con ingresos y gastos de ${{ formato(objCierre.ingresos) }}. Las capturas de {{ strVigencia }} no se pueden cambiar.</span>
                </div>
                <button v-if="blnPuedeFinalizar" type="button" class="btn btn-white ms-auto" :disabled="blnGuardando" @click="quitarFinalizado()">Quitar el finalizado</button>
            </div>
        </template>
        <template v-else>
            <ul class="liquidacion__requisitos">
                <li v-for="requisito in requisitos" :key="requisito.clave" :class="requisito.cumple ? 'liquidacion__requisito--cumple' : 'liquidacion__requisito--falta'">
                    <span class="liquidacion__marca" aria-hidden="true">{{ requisito.cumple ? '✓' : '✕' }}</span>
                    <span>{{ requisito.texto }}</span>
                    <a v-if="requisito.enlace && !requisito.cumple" :href="requisito.enlace" class="ms-auto">{{ requisito.textoEnlace }}</a>
                </li>
            </ul>
            <div class="panel-formulario__rejilla">
                <div class="form-control campo-doble">
                    <label class="form-label" for="liquidacion-acto">Acto administrativo que liquida el presupuesto<span class="text-danger">*</span></label>
                    <select id="liquidacion-acto" v-model="intActo" :disabled="!arrActosActivos.length || !blnPuedeFinalizar">
                        <option :value="0">{{ arrActosActivos.length ? 'Seleccione' : 'No hay actos de presupuesto inicial de ' + (Number(strVigencia) - 1) + ' o ' + strVigencia }}</option>
                        <option v-for="acto in arrActosActivos" :key="acto.id" :value="acto.id">N° {{ acto.consecutivo }} del {{ fecha(acto.fecha) }} · ${{ formato(acto.valor) }} · {{ recortar(acto.descripcion) }}</option>
                    </select>
                    <span v-if="objActo && !actoCuadra" class="text-danger celda-secundaria">
                        El valor inicial del acto (${{ formato(objActo.valor) }}) no es el total del presupuesto (${{ formato(objTotales.ingresos) }}): corrija el acto.
                    </span>
                </div>
                <div class="form-control liquidacion__acciones-acto">
                    <span class="form-label">¿No está el acto?</span>
                    <div class="d-flex gap-2">
                        <a class="btn btn-white" :href="urlCrearActo" target="_blank" rel="noopener" title="Crear el acto de presupuesto inicial en otra pestaña">Crear acto administrativo</a>
                        <button type="button" class="btn btn-white" :disabled="blnCargando" @click="cargar()" title="Volver a leer los actos">Actualizar</button>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-end">
                <button v-if="blnPuedeFinalizar" type="button" class="btn btn-success" :disabled="!puedeFinalizar || blnGuardando" :title="puedeFinalizar ? '' : 'Cumpla los requisitos y elija el acto'" @click="finalizar()">
                    Finalizar el presupuesto inicial
                </button>
                <span v-else class="celda-secundaria">Necesita permiso de escritura en Captura de presupuesto inicial para finalizar.</span>
            </div>
        </template>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Por dependencia</h2>
            <span class="panel-formulario__etiqueta">{{ arrDependencias.length }}</span>
        </header>
        <div class="overflow-auto">
            <table class="table table-hover fw-normal liquidacion__tabla">
                <thead>
                    <tr>
                        <th>Dependencia</th>
                        <th class="text-right">Ingresos</th>
                        <th class="text-right">Funcionamiento y deuda</th>
                        <th class="text-right">Inversión</th>
                        <th class="text-right">Gastos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="dependencia in arrDependencias" :key="dependencia.base + dependencia.codigo" class="cursor-pointer" @click="strDependencia = llave(dependencia)" title="Ver su detalle">
                        <td>
                            <strong>{{ dependencia.codigo }}</strong> {{ dependencia.nombre }}
                            <span v-if="blnRed" class="celda-secundaria d-block">{{ dependencia.base }}</span>
                        </td>
                        <td class="text-right text-nowrap">${{ formato(dependencia.ingresos) }}</td>
                        <td class="text-right text-nowrap">${{ formato(dependencia.funcionamiento) }}</td>
                        <td class="text-right text-nowrap">${{ formato(dependencia.inversion) }}</td>
                        <td class="text-right text-nowrap">${{ formato(dependencia.gastos) }}</td>
                    </tr>
                </tbody>
                <tfoot v-if="arrDependencias.length">
                    <tr>
                        <th>Total de la vigencia</th>
                        <th class="text-right text-nowrap">${{ formato(objTotales.ingresos) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objTotales.funcionamiento) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objTotales.inversion) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objTotales.gastos) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!arrDependencias.length" class="panel-formulario__vacio">
                <strong>Sin presupuesto inicial en {{ strVigencia }}</strong>
                <span>Capture los ingresos y los gastos desde la captura de presupuesto inicial.</span>
            </div>
        </div>
    </section>

    <section v-if="arrDependencias.length" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Detalle</h2>
            <span class="panel-formulario__etiqueta">{{ filasVisibles.length }} filas</span>
        </header>
        <div class="captura-ingresos__herramientas liquidacion__herramientas">
            <div class="form-control">
                <label class="form-label" for="liquidacion-buscar">Buscar</label>
                <input id="liquidacion-buscar" type="search" v-model="strBuscar" placeholder="Rubro, cuenta, proyecto o fuente">
            </div>
            <div class="form-control">
                <label class="form-label" for="liquidacion-dependencia">Dependencia</label>
                <select id="liquidacion-dependencia" v-model="strDependencia">
                    <option value="">Todas</option>
                    <option v-for="dependencia in arrDependencias" :key="llave(dependencia)" :value="llave(dependencia)">{{ dependencia.codigo }} - {{ dependencia.nombre }}{{ blnRed ? ' (' + dependencia.base + ')' : '' }}</option>
                </select>
            </div>
            <div class="form-control">
                <span class="form-label">Mostrar</span>
                <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                    <button v-for="(nombre, codigo) in grupos" :key="codigo" type="button" role="radio" :aria-checked="strGrupo == codigo"
                        :class="{ 'segmentado--activo': strGrupo == codigo }" @click="strGrupo = codigo">{{ nombre }}</button>
                </div>
            </div>
        </div>
        <div class="overflow-auto">
            <table class="table fw-normal liquidacion__tabla liquidacion__detalle">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Nombre</th>
                        <th class="text-right">Ingresos</th>
                        <th class="text-right">Gastos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice" :class="'liquidacion__fila--' + fila.tipo">
                        <template v-if="fila.tipo == 'base'">
                            <td colspan="4">{{ fila.rubro }} {{ fila.nombre }}</td>
                        </template>
                        <template v-else>
                            <td class="text-nowrap">{{ fila.rubro }}</td>
                            <td :style="{ paddingLeft: (0.5 + (fila.profundidad ?? 0) * 0.9) + 'rem' }">{{ fila.nombre }}</td>
                            <td class="text-right text-nowrap">{{ fila.ingresos === null ? '' : '$' + formato(fila.ingresos) }}</td>
                            <td class="text-right text-nowrap">{{ fila.gastos === null ? '' : '$' + formato(fila.gastos) }}</td>
                        </template>
                    </tr>
                </tbody>
            </table>
            <div v-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fila coincide</strong>
                <span>Cambie la búsqueda, la dependencia o lo que se muestra.</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
