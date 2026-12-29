<?php
/**
 * Planeación > Reportes > Gráficos: el tablero de proyectos, en cuatro
 * pestañas (resumen, avance físico, ejecución y proyectos). Los filtros son los
 * de Seguimiento PDT; los estilos, los del tablero presupuestal. Datos y
 * métodos: assets/js/Planeacion/Reportes/Graficos/tablero.js.
 *
 * @var array<string, mixed> $data  planes: MetasPlanQuery::planes(); radiografia: URL base, vacía sin permiso
 */
headerAdmin(['seccion' => true] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$parciales = __DIR__.'/../SeguimientoPdt';
?>
<?php require $parciales.'/_datos.php'; ?>
    <div v-show="!isFiltrosOcultos">
        <p class="nota-ayuda">Las cifras son las de Seguimiento PDT con los mismos filtros. Lo ejecutado es lo obligado, y el desvío, lo que falta para completar el presupuesto. El avance físico es la cantidad certificada de la programada.</p>
        <div class="formulario-fila">
<?php require $parciales.'/_plan.php'; ?>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-white" title="Volver a los filtros iniciales" @click="limpiar()">Limpiar</button>
            </div>
        </div>
        <div class="formulario-fila">
<?php require $parciales.'/_busqueda.php'; ?>
        </div>
<?php require $parciales.'/_avisos.php'; ?>
<div class="page-scroll-body">
    <div class="pantalla-paneles">
        <section v-if="!objTablero || !objTablero.total.metas" class="panel-formulario">
            <div class="panel-formulario__vacio"><strong>{{ isLoading ? 'Cargando…' : 'Sin datos' }}</strong><span v-if="!isLoading">No hay metas con estos filtros.</span></div>
        </section>
        <section v-else class="panel-formulario">
            <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': isLoading }">
                <div v-for="cifra in cifras" :key="cifra.nombre" class="resumen-modificacion__cifra" :title="cifra.completo">
                    <span>{{ cifra.nombre }}</span>
                    <strong>{{ cifra.valor }}</strong>
                    <span class="celda-secundaria">{{ cifra.detalle }}</span>
                </div>
            </div>

            <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Parte del tablero">
                <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                    :class="{ 'opciones-tarjeta__opcion--activa': strPestana === clave }" :aria-checked="String(strPestana === clave)" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
            </div>
            <div v-if="strPestana === 'fisico' || strPestana === 'ejecucion'" class="form-control campo-md">
                <label class="form-label" for="tablero-grupo">Agrupar por</label>
                <select id="tablero-grupo" v-model="strGrupo">
                    <option v-for="(nombre, clave) in grupos" :key="clave" :value="clave">{{ nombre }}</option>
                </select>
            </div>

            <div v-if="strPestana === 'resumen'" class="ejecucion-dependencia__graficas">
                <ficha-grafica v-if="!isCuatrienio" :titulo="tituloAvance('Avance físico ' + objBuscado.vigencia, objTablero.total)" ayuda="El promedio de las metas programadas en la vigencia." :config="graficaAvanceVigencia"></ficha-grafica>
                <ficha-grafica :ancha="isCuatrienio" :titulo="tituloAvance('Avance físico del cuatrienio', objTablero.total.cuatrienio)" ayuda="Todo lo certificado frente a lo programado en el plan." :config="graficaAvanceCuatrienio"></ficha-grafica>
                <ficha-grafica titulo="Metas por rango de avance" :ayuda="'El porcentaje es de las ' + objTablero.total.programadas + ' metas programadas.'" :config="graficaRangos"></ficha-grafica>
                <ficha-grafica titulo="Del presupuesto al pago" ayuda="Cuánto del presupuesto llegó a cada paso. Lo certificado no es un paso obligado para todo el gasto y puede ser menos que lo comprometido." :config="graficaPasos"></ficha-grafica>
                <ficha-grafica v-if="!isCuatrienio && arrMeses.length" ancha titulo="Presupuesto y ejecución de cada mes" ayuda="Lo acumulado al final de cada mes; la distancia hasta la línea del presupuesto es el desvío." :config="graficaMeses"></ficha-grafica>
                <figure v-else-if="!isCuatrienio" class="ejecucion-dependencia__ancha">
                    <figcaption>Presupuesto y ejecución de cada mes</figcaption>
                    <div class="panel-formulario__vacio"><strong>{{ isLeyendoMeses ? 'Cargando…' : 'No se pudo leer' }}</strong></div>
                </figure>
            </div>

            <div v-else-if="strPestana === 'fisico'" class="ejecucion-dependencia__graficas">
                <ficha-grafica ancha :titulo="'Avance por ' + nombreGrupo" ayuda="El color de la barra es el rango de su avance; el gris es el cuatrienio." :config="graficaAvanceGrupos"></ficha-grafica>
                <ficha-grafica ancha :titulo="'Metas por rango en cada ' + nombreGrupo" ayuda="Cada barra es el 100 % de sus metas programadas; los números son metas." :config="graficaRangosGrupos"></ficha-grafica>
                <ficha-grafica ancha titulo="Avance de cada vigencia del plan" ayuda="Cada año frente a su propia programación." :config="graficaVigencias"></ficha-grafica>
            </div>

            <div v-else-if="strPestana === 'ejecucion'" class="ejecucion-dependencia__graficas">
                <ficha-grafica ancha :titulo="'Proyectado y ejecutado por ' + nombreGrupo" ayuda="Porcentaje de su presupuesto, que va debajo de cada nombre." :config="graficaEjecucion"></ficha-grafica>
                <ficha-grafica ancha :titulo="'Desvío por ' + nombreGrupo" ayuda="Lo obligado y lo que falta por obligar. Primero, donde más falta." :config="graficaDesvio"></ficha-grafica>
                <ficha-grafica ancha titulo="Presupuesto y obligado por tipo de fuente" ayuda="Los saldos y rendimientos del SGP cuentan como SGP." :config="graficaTipos"></ficha-grafica>
            </div>

            <div v-else class="ejecucion-dependencia__graficas">
                <ficha-grafica :ancha="!objTablero.cuadre" titulo="Tamaño y avance" ayuda="A la derecha, los de más presupuesto; abajo, los que menos han obligado. Pase el cursor para ver cuál es." :config="graficaProyectos"></ficha-grafica>
                <ficha-grafica v-if="objTablero.cuadre" titulo="Estado de los proyectos" ayuda="El de la Radiografía de proyectos: si lo que está en Planeación cuadra con Presupuesto. Mira toda la vigencia, no la fecha de corte." :config="graficaCuadre"></ficha-grafica>
                <ficha-grafica ancha titulo="Avance físico y financiero de cada proyecto" :ayuda="'Primero, donde más se alejan.' + (strRadiografia ? ' Clic en un proyecto abre su radiografía.' : '')" :config="graficaBrecha"></ficha-grafica>
                <ficha-tabla titulo="Proyectos" ayuda="El avance físico es el promedio de las metas programadas del proyecto. Una meta de varios proyectos cuenta con todo su avance en cada uno. La diferencia es físico menos financiero, en puntos porcentuales." buscar="BPIN, proyecto o dependencia" :columnas="columnas" :filas="objTablero.proyectos"></ficha-tabla>
            </div>
        </section>
    </div>
</div>
<?php footerAdmin($data); ?>
