<?php
/**
 * Agenda (principal/agenda): el calendario por mes, semana o día, con las
 * invitaciones y los recordatorios al lado, y la lista con filtros. Los
 * eventos se ven, se crean y se cambian en ventanas (Vistas/General/Agenda).
 * Datos y métodos: assets/js/agenda.js.
 */
headerAdmin($data);
require __DIR__.'/Agenda/_evento.php';
require __DIR__.'/Agenda/_formulario.php';
require __DIR__.'/Agenda/_recordatorio.php';
?>
    <div class="tareas-barra">
        <div class="segmentado tareas-barra__vista" role="tablist" aria-label="Vista">
            <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="tab" :aria-selected="strVista === codigo" :class="{ 'segmentado--activo': strVista === codigo }" @click="cambiarVista(codigo)">{{ nombre }}</button>
        </div>
        <template v-if="strVista !== 'lista'">
            <button type="button" class="btn btn-sm btn-primary" title="Anterior" aria-label="Anterior" @click="irA(objPeriodo.previous)">&lt;</button>
            <button type="button" class="btn btn-sm btn-white" @click="irA('')">Hoy</button>
            <button type="button" class="btn btn-sm btn-primary" title="Siguiente" aria-label="Siguiente" @click="irA(objPeriodo.next)">&gt;</button>
            <strong class="agenda-titulo">{{ objPeriodo.title }}</strong>
            <a class="btn btn-sm btn-white agenda-descarga" :href="urlBase + '/calendario?desde=' + objPeriodo.from + '&hasta=' + objPeriodo.to" title="Descargar lo que se ve, para abrirlo en Google Calendar, Outlook o el celular">Descargar .ics</a>
        </template>
        <template v-else>
            <input type="search" class="tareas-barra__texto" v-model="objBuscar.text" aria-label="Buscar por descripción o lugar" placeholder="Buscar por descripción o lugar" @input="buscarConPausa()" @keyup.enter="getListado(1)">
            <select v-model="objBuscar.status" aria-label="Estado" @change="getListado(1)">
                <option value="">Todos los estados</option>
                <option value="pendiente">Pendientes</option>
                <option value="vencido">Vencidos</option>
                <option value="cumplido">Cumplidos</option>
            </select>
            <select v-model="objBuscar.type" aria-label="Tipo" @change="getListado(1)">
                <option value="">Todos los tipos</option>
                <option v-for="tipo in objOpciones.types" :key="tipo.code" :value="tipo.code">{{ tipo.label }}</option>
            </select>
            <select v-model="objBuscar.priority" aria-label="Prioridad" @change="getListado(1)">
                <option value="">Todas las prioridades</option>
                <option v-for="prioridad in objOpciones.priorities" :key="prioridad.code" :value="prioridad.code">{{ prioridad.label }}</option>
            </select>
            <span class="tareas-barra__fechas">
                <label for="agenda-desde">Del</label>
                <input id="agenda-desde" type="date" v-model="objBuscar.from" @change="getListado(1)">
                <label for="agenda-hasta">al</label>
                <input id="agenda-hasta" type="date" v-model="objBuscar.to" @change="getListado(1)">
            </span>
            <button v-if="hayFiltros" type="button" class="btn btn-sm btn-primary" @click="limpiarFiltros()">Quitar filtros</button>
        </template>
    </div>

    <template v-if="strVista === 'lista'">
        <p class="nota-ayuda">{{ intTotal }} {{ intTotal === 1 ? 'evento' : 'eventos' }}. Abra uno con doble clic.</p>
        <div class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center"><th style="width: 1%;">Fecha</th><th style="width: 1%;">Hora</th><th>Evento</th><th>Lugar</th><th style="width: 1%;">Prioridad</th><th style="width: 1%;">Estado</th></tr>
                </thead>
                <tbody>
                    <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrirlo" @dblclick="abrir(fila.id)">
                        <td class="text-nowrap">{{ fila.date_label }}</td>
                        <td class="text-nowrap">{{ fila.time_label }}</td>
                        <td>{{ fila.description }}<div class="celda-secundaria">{{ fila.type_label }}{{ fila.own ? '' : ' · Invitado' }}</div></td>
                        <td>{{ fila.place }}</td>
                        <td class="text-nowrap"><span class="agenda-punto" :style="{ backgroundColor: fila.color }"></span> {{ fila.priority_label }}</td>
                        <td class="text-center"><span class="badge" :class="'badge-' + fila.light">{{ fila.status_label }}</span></td>
                    </tr>
                    <tr v-if="!arrFilas.length"><td colspan="6" class="text-center">{{ blnCargado ? 'No hay resultados de su búsqueda.' : 'Cargando…' }}</td></tr>
                </tbody>
            </table>
        </div>
        <div v-if="intPaginas > 1" class="list-pagination-container">
            <div class="tareas-lista__paginas">
                <button v-if="intPagina > 1" type="button" class="btn btn-sm btn-primary" @click="getListado(intPagina - 1)">Anterior</button>
                <span>Página {{ intPagina }} de {{ intPaginas }}</span>
                <button v-if="intPagina < intPaginas" type="button" class="btn btn-sm btn-primary" @click="getListado(intPagina + 1)">Siguiente</button>
            </div>
        </div>
    </template>

    <div v-if="strVista !== 'lista'" class="page-scroll-body" ref="cuerpo">
        <div class="agenda">
            <?php /* Every week takes the same share of the height left; each day shows the entries that fit (medir()). */ ?>
            <div v-if="strVista === 'mes'" ref="mes" class="agenda-mes">
                <div v-for="dia in objPeriodo.days.slice(0, 7)" :key="dia.weekday" class="agenda-mes__cabecera">{{ dia.weekday }}</div>
                <div v-for="dia in diasDelMes" :key="dia.date" class="agenda-mes__dia" :class="{ 'agenda-mes__dia--fuera': !dia.in_period, 'agenda-dia--hoy': dia.today }" title="Doble clic para crear un evento" @dblclick.self="nuevoEvento(dia.date)">
                    <div class="agenda-mes__encabezado" @dblclick.self="nuevoEvento(dia.date)">
                        <button v-if="dia.ocultos" type="button" class="agenda-mas" title="Ver todo el día" @click="verDia(dia.date)">{{ dia.ocultos }} más</button>
                        <button type="button" class="agenda-numero" :title="'Ver el día ' + dia.number" @click="verDia(dia.date)">{{ dia.number }}</button>
                    </div>
                    <a v-for="plazo in dia.plazos" :key="'p' + plazo.code" class="agenda-plazo" :href="urlTarea(plazo)" target="_blank" :title="titulo(plazo)">{{ titulo(plazo) }}</a>
                    <button v-for="evento in dia.eventos" :key="evento.id" type="button" class="agenda-evento" :class="claseEvento(evento)" :style="{ borderLeftColor: evento.color }" :title="evento.time_label + ' · ' + evento.description" @click="abrir(evento.id)"><span>{{ evento.start_label }}</span> {{ evento.description }}</button>
                </div>
            </div>
            <div v-else class="agenda-horas" :style="{ '--agenda-horas': objPeriodo.last_hour - objPeriodo.first_hour, '--agenda-dias': objPeriodo.days.length }">
                <div class="agenda-horas__cabecera"></div>
                <div v-for="dia in objPeriodo.days" :key="'c' + dia.date" class="agenda-horas__cabecera" :class="{ 'agenda-dia--hoy': dia.today }">
                    <button type="button" class="agenda-horas__titulo" @click="verDia(dia.date)">{{ dia.weekday }} {{ dia.number }}</button>
                    <a v-for="plazo in dia.deadlines" :key="'p' + plazo.code" class="agenda-plazo" :href="urlTarea(plazo)" target="_blank" :title="titulo(plazo)">{{ titulo(plazo) }}</a>
                </div>
                <div class="agenda-horas__escala"><span v-for="hora in horas" :key="hora">{{ hora }}</span></div>
                <div v-for="dia in objPeriodo.days" :key="'d' + dia.date" class="agenda-horas__dia" title="Doble clic para crear un evento a esa hora" @dblclick.self="nuevoEnHora($event, dia.date)">
                    <button v-for="evento in dia.events" :key="evento.id" type="button" class="agenda-evento agenda-evento--bloque" :class="claseEvento(evento)"
                        :style="{ top: evento.top + '%', height: evento.height + '%', left: evento.left + '%', width: evento.width + '%', borderLeftColor: evento.color }" :title="evento.time_label + ' · ' + evento.description" @click="abrir(evento.id)">
                        {{ evento.description }} <span>{{ evento.time_label }}<template v-if="evento.place"> · {{ evento.place }}</template></span>
                    </button>
                </div>
            </div>

            <aside class="agenda-lado">
                <section v-if="objPanel.counts.overdue" class="panel-formulario">
                    <button type="button" class="btn btn-danger" @click="verVencidos()">{{ objPanel.counts.overdue }} {{ objPanel.counts.overdue === 1 ? 'evento vencido' : 'eventos vencidos' }} sin cumplir</button>
                </section>
                <section v-if="objPanel.invitations.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Invitaciones</h2><span class="panel-formulario__contador">{{ objPanel.invitations.length }}</span></header>
                    <ul class="lista-rubros">
                        <li v-for="evento in objPanel.invitations" :key="evento.id">
                            <div class="lista-rubros__cuerpo">
                                <strong class="cursor-pointer" @click="abrir(evento.id)">{{ evento.description }}</strong>
                                <span>{{ evento.owner }} · {{ evento.date_label }}, {{ evento.start_label }}</span>
                                <span class="d-flex gap-1 mt-1">
                                    <button type="button" class="btn btn-sm btn-primary" @click="responder(evento, true)">Aceptar</button>
                                    <button type="button" class="btn btn-sm btn-white" @click="responder(evento, false)">Rechazar</button>
                                </span>
                            </div>
                        </li>
                    </ul>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Recordatorios</h2><button type="button" class="btn btn-sm btn-primary" @click="abrirRecordatorios()">Administrar</button></header>
                    <ul v-if="objPanel.reminders.length" class="lista-rubros">
                        <li v-for="recordatorio in objPanel.reminders" :key="recordatorio.id">
                            <div class="lista-rubros__cuerpo"><strong>{{ recordatorio.description }}</strong><span>Para el {{ recordatorio.event_date_label }}</span></div>
                        </li>
                    </ul>
                    <div v-else class="panel-formulario__vacio">Ninguno para este día.</div>
                </section>
            </aside>
        </div>
    </div>
<?php footerAdmin($data); ?>
