/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Variaciones relativas. The report comes from
 * Controladores/Contabilidad/Herramientas/EstadoComprobantes/VariacionesRelativas.php,
 * which computes it through App\Accounting\RelativeVariations like the
 * legacy cont-variacionesRelativas.php. Opened with ?vigencias=&periodos=
 * (as the screen leaves its URL after Generar) it generates right away.
 * Each detail account has its note (the legacy notascontabilidad.php
 * window) and opens its ledger on a double click.
 */
import { crearReporte } from "./reporte_comprobantes.js";

const urlControlador = base_url + "/Contabilidad/Herramientas/EstadoComprobantes/VariacionesRelativas";
const urlAuxiliar = base_url + "/contabilidad/reportes/auxiliar-cuenta";

/** The note length the legacy window asked for (it did not enforce it). */
const minimoNota = 200;

const base = crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/VariacionesRelativas",
    reporte: "/contabilidad/herramientas/estado-comprobantes/variaciones-relativas",
    filtros: ["vigencias", "periodos"],
    preparar: (data) => ({ ...data, entries: data.lines }),
});

Vue.createApp({
    ...base,
    data() {
        return {
            ...base.data.call(this),
            arrVigencias: [],
            arrPeriodos: [],
            objGenerado: null,
            objNota: null,
            minimoNota,
        };
    },
    watch: {
        ...base.watch,
        /** The filters the report on screen was generated with, for the Excel and the notes. */
        objReporte() {
            this.objGenerado = { ...this.objFiltros };
        },
    },
    methods: {
        ...base.methods,

        /** The fiscal years and CHIP periods of the filters; the latest year by default. */
        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrVigencias = objData.vigencias;
                this.arrPeriodos = objData.periodos;
                this.objFiltros.vigencias ||= String(objData.vigencias[0] ?? "");
            }
        },

        /** The Excel of the report on screen, in another tab. */
        exportar() {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el reporte primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/exportar";
            Object.entries(this.objGenerado).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /** A detail account's ledger over the report's period, in another tab, as the legacy double click did. */
        abrirAuxiliar(linea) {
            if (!linea.detail) {
                return;
            }
            const params = new URLSearchParams({ cuenta: linea.account, fecha: this.objReporte.fecha, fecha2: this.objReporte.fecha2 });
            window.open(urlAuxiliar + "?" + params.toString());
        },

        formNota(linea, extra = {}) {
            const formData = new FormData();
            Object.entries({ ...this.objGenerado, cuenta: linea.account, saldo: linea.note_balance, ...extra })
                .forEach(([clave, valor]) => formData.append(clave, valor));
            return formData;
        },

        async abrirNota(linea) {
            const objData = await this.post("/getNota", this.formNota(linea));
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.objNota = { linea, texto: objData.nota, isGuardando: false };
        },

        async guardarNota() {
            this.objNota.isGuardando = true;
            const objData = await this.post("/guardarNota", this.formNota(this.objNota.linea, { nota: this.objNota.texto }));
            this.objNota.isGuardando = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.objNota.linea.has_note = objData.tiene_nota;
            this.objNota = null;
            Swal.fire("Guardado", "Se guardó la nota.", "success");
        },

        async limpiarNota() {
            const respuesta = await Swal.fire({
                title: "¿Borrar la nota?",
                text: "Se borra la nota de la cuenta en esta vigencia y periodo.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Borrar",
                cancelButtonText: "Cancelar",
            });
            if (!respuesta.isConfirmed) {
                return;
            }
            const objData = await this.post("/limpiarNota", this.formNota(this.objNota.linea));
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.objNota.linea.has_note = objData.tiene_nota;
            this.objNota = null;
        },
    },
}).mount("#myapp");
