/**
 * La pestaña de gráficas de Auditoría: los indicadores, el mapa de actividad y
 * las demás gráficas. La librería no trae gráficas: se dibujan con Chart.js,
 * como antes (../auditoria_graficas.js), dentro de sus paneles.
 */
import * as config from "../auditoria_graficas.js";
import { numero } from "./comun.js";
import { IndicadoresAuditoria } from "./indicadores.js";

const AGRUPACIONES = { dia: "día", semana: "semana", mes: "mes", anio: "año" };
const VISTAS = [{ value: "fecha", label: "Por fecha" }, { value: "horario", label: "Por horario" }];

const notaTop = (van, hay) => (hay > van ? `Los ${van} con más, de ${hay}` : "");

export const GraficasAuditoria = {
    components: { IndicadoresAuditoria, LienzoGrafica: config.LienzoGrafica },
    props: {
        graficas: { type: Object, required: true },
        total: { type: Number, required: true },
        rango: { type: String, required: true },
        /** {mapa: "fecha" | "horario", rol, plegado}: lo elegido, que se conserva al volver a buscar o cambiar de pestaña. */
        vista: { type: Object, required: true },
    },
    emits: ["indicador", "registros"],
    data: () => ({ VISTAS }),
    computed: {
        /** En parejas; con un número impar, la última ocupa la fila. El orden es dónde, quién y qué, y al final cuándo. */
        otras() {
            const { tiempo, desglose, acciones, usuarios } = this.graficas;
            const barras = (titulo, datos) => ({ titulo, nota: notaTop(datos.barras.length, datos.cuantos), config: config.barras(datos, this.total) });
            const mitades = [
                desglose && barras(desglose.tipo === "modulo" ? "Acciones por módulo" : "Acciones por función", desglose),
                barras("Acciones por usuario", usuarios),
                { titulo: "Actividad por rol", esRol: true, ...this.rol },
                acciones && barras("Acciones por tipo", acciones),
            ].filter(Boolean);
            return [
                ...mitades.map((grafica, i) => ({ ...grafica, ancha: mitades.length % 2 === 1 && i === mitades.length - 1 })),
                { titulo: "Actividad por mes/día", nota: `Agrupada por ${AGRUPACIONES[tiempo.agrupacion]}`, ancha: true, config: config.tiempo(tiempo) },
            ];
        },
        roles() {
            return this.graficas.roles.map(({ id, nombre }) => ({ value: id, label: nombre }));
        },
        rol() {
            const rol = this.graficas.roles.find((item) => item.id === this.vista.rol);
            const van = rol.funciones.length;
            return { nota: rol.cuantas > van ? `${numero(van)} de ${numero(rol.cuantas)} funciones` : "", config: config.rol(rol) };
        },
        /** Las dos vistas llegan juntas: cambiar de una a otra no consulta al servidor. */
        mapa() {
            const { horas, fechas } = this.graficas.mapa;
            return this.vista.mapa === "fecha" ? this.calendario(fechas) : this.horario(horas);
        },
    },
    methods: {
        /** Las casillas quedan casi cuadradas: el ancho sigue a las semanas y, si no caben, se desplaza. */
        calendario(fechas) {
            const calendario = config.calendario(fechas);
            const semanas = calendario.semanas.length;
            return {
                titulo: "Actividad por día",
                nota: "Doble clic en una fecha para ver sus registros",
                alto: 270,
                tamano: { minWidth: `${semanas * 13 + 80}px`, maxWidth: `${Math.max(semanas * 34 + 80, 560)}px` },
                config: calendario,
                dobleClic: (evento) => {
                    const casilla = config.casillaBajo(evento);
                    const fecha = casilla && calendario.semanas[casilla.columna][casilla.dia];
                    if (fecha) {
                        this.$emit("registros", "Auditoría del día", config.fechaLarga(fecha), { fecha_inicial: fecha, fecha_final: fecha });
                    }
                },
            };
        },
        horario(horas) {
            return {
                titulo: "Actividad por día y hora",
                nota: "Doble clic en una casilla para ver sus registros",
                config: config.mapa(horas),
                dobleClic: (evento) => {
                    const casilla = config.casillaBajo(evento);
                    if (casilla) {
                        const { dia, columna: hora } = casilla;
                        this.$emit("registros", "Auditoría por horario", `${config.horario(dia, hora)} · ${this.rango}`, { dia_semana: dia + 1, hora });
                    }
                },
            };
        },
    },
    template: `
        <div class="ui-page__column">
            <indicadores-auditoria v-model:plegado="vista.plegado" :indicadores="graficas.indicadores" @ver="$emit('indicador', $event)" />
            <ui-form-grid columns="2">
                <ui-panel class="ui-span-full" :title="mapa.titulo" :description="mapa.nota">
                    <template #actions><ui-segmented v-model="vista.mapa" aria-label="Vista de la actividad" :options="VISTAS" /></template>
                    <div class="ui-table-wrap ui-table-wrap--bare">
                        <lienzo-grafica :key="vista.mapa" :config="mapa.config" :alto="mapa.alto" :tamano="mapa.tamano" @dblclick="mapa.dobleClic" />
                    </div>
                </ui-panel>
                <ui-panel v-for="grafica in otras" :key="grafica.titulo" :class="{ 'ui-span-full': grafica.ancha }" :title="grafica.titulo" :description="grafica.nota">
                    <template v-if="grafica.esRol" #actions><ui-select v-model="vista.rol" aria-label="Rol" :options="roles" /></template>
                    <lienzo-grafica :config="grafica.config" />
                </ui-panel>
            </ui-form-grid>
        </div>`,
};
