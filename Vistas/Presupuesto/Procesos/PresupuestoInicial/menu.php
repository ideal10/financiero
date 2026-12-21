<?php
/**
 * Presupuesto > Captura de presupuesto inicial: el resumen de la vigencia y
 * los pasos para armar el presupuesto inicial, en orden, cada uno con lo
 * capturado y su acceso. Estilos: "Pantallas en paneles" y "Captura de
 * presupuesto inicial" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_menu.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        El presupuesto inicial se arma en este orden: primero se marcan en los catálogos las cuentas con las que trabaja la entidad,
        luego se capturan los ingresos y los gastos (funcionamiento, deuda e inversión) y al final se revisa que cada fuente cuadre.
        Cada paso se abre en su propia pantalla.
    </p>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">
        No se pudo leer la base de {{ arrSinLeer.join(', ') }}: sus gastos no están en el resumen.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen de la vigencia</h2>
            <span class="d-flex align-items-center gap-2">
                <label class="form-label m-0" for="vigencia-inicial">Vigencia</label>
                <select id="vigencia-inicial" v-model="strVigencia" class="pasos-proceso__vigencia" @change="cargar()" :disabled="blnCargando">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Ingresos</span>
                <strong>${{ formato(objResumen.ingresos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Gastos</span>
                <strong>${{ formato(objResumen.gastos) }}</strong>
                <span class="celda-secundaria">Funcionamiento y deuda ${{ formato(objResumen.funcionamiento) }} · Inversión ${{ formato(objResumen.inversion) }}</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="objResumen.diferencia != 0 ? 'resumen-modificacion__cifra--error' : 'resumen-modificacion__cifra--completa'">
                <span>Diferencia (ingresos − gastos)</span>
                <strong>${{ formato(objResumen.diferencia) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra" :class="objResumen.fuentes_descuadradas ? 'resumen-modificacion__cifra--error' : (objResumen.fuentes.length ? 'resumen-modificacion__cifra--completa' : '')">
                <span>Fuentes</span>
                <strong>{{ objResumen.fuentes.length ? (objResumen.fuentes_descuadradas ? objResumen.fuentes_descuadradas + ' descuadrada' + (objResumen.fuentes_descuadradas == 1 ? '' : 's') : 'Todas cuadran') : 'Sin captura' }}</strong>
                <span class="celda-secundaria">{{ objResumen.fuentes.length }} con valor</span>
            </div>
        </div>
        <template v-if="arrDescuadradas.length">
            <p class="panel-formulario__paso panel-formulario__paso--simple">Fuentes descuadradas</p>
            <ul class="fuentes-control">
                <li v-for="fuente in arrDescuadradas" :key="fuente.codigo" class="fuentes-control__item--descuadrada">
                    <span class="fuentes-control__nombre" :title="fuente.nombre"><strong>{{ fuente.codigo }}</strong> {{ fuente.nombre }}</span>
                    <span class="fuentes-control__valores">
                        <span>Ingresos ${{ formato(fuente.ingresos) }}</span>
                        <span>Gastos ${{ formato(fuente.gastos) }}</span>
                        <strong>Diferencia ${{ formato(fuente.diferencia) }}</strong>
                    </span>
                </li>
            </ul>
        </template>
    </section>

    <section v-for="grupo in grupos" :key="grupo.titulo" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>{{ grupo.titulo }}</h2>
            <span class="celda-secundaria">{{ grupo.descripcion }}</span>
        </header>
        <ol class="pasos-proceso">
            <li v-for="paso in grupo.pasos" :key="paso.url" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': valorPaso(paso) > 0 }">
                <span class="pasos-proceso__numero">{{ paso.numero }}</span>
                <div class="pasos-proceso__texto">
                    <strong>{{ paso.nombre }}</strong>
                    <span>{{ paso.descripcion }}</span>
                    <span v-if="paso.cifra" class="pasos-proceso__estado">{{ valorPaso(paso) > 0 ? 'Capturado: $' + formato(valorPaso(paso)) : 'Sin captura en ' + strVigencia }}</span>
                    <span v-if="paso.cierre" class="pasos-proceso__estado">{{ objResumen.cierre ? 'Finalizado con el acto ' + objResumen.cierre.acto : 'Sin finalizar en ' + strVigencia }}</span>
                </div>
                <a class="btn btn-primary pasos-proceso__acceso" :href="paso.url">{{ paso.boton }}</a>
            </li>
        </ol>
    </section>
</div>
<?php footerAdmin($data); ?>
