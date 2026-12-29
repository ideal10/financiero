/**
 * CHIP > CGN2016_01 Variaciones trimestrales significativas. Data:
 * app/Http/Controllers/Informes/Contabilidad/VariacionesTrimestralesChipController.php.
 */
import { montar } from "./chip_comun.js";
import { formato, reporteChip, urlChip } from "./chip_reporte.js";

const miles = formato("es-CO");
const porcentaje = formato("es-CO");

montar({
    mixins: [reporteChip(urlChip + "variaciones-trimestrales/")],
    avisos: {
        inicial: "Cada cuenta frente al saldo CHIP cargado del mismo trimestre del año anterior.",
        generado: "En amarillo, las variaciones de más del 15 %. El CSV y el TXT llevan las cuentas con nota.",
        exportaciones: " y las exportaciones",
    },
    data() {
        return {
            objTotales: { previous: 0, current: 0 },
            arrNotas: [],
            puedeGuardar: false,
            isModalNota: false,
            objNota: { cuenta: "", nombre: "", saldo: 0, texto: "" },
        };
    },
    computed: {
        intSignificativas() {
            return this.arrFilas.filter((fila) => fila.isSignificant).length;
        },
    },
    methods: {
        dinero: formato("en-US"),
        miles,
        porcentaje: (valor) => (valor === null ? "—" : porcentaje(valor) + " %"),
        limpiar() {
            this.arrFilas = [];
            this.arrNotas = [];
        },
        mostrar(objData) {
            this.arrFilas = objData.lines;
            this.arrNotas = objData.notes;
            this.puedeGuardar = objData.canSave;
            this.objTotales = { previous: objData.totalPrevious, current: objData.totalCurrent };
        },
        tieneNota(cuenta) {
            return this.arrNotas.includes(cuenta);
        },
        marcarNota(cuenta, tiene) {
            this.arrNotas = this.arrNotas.filter((otra) => otra !== cuenta).concat(tiene ? [cuenta] : []);
        },

        async abrirNota(fila) {
            if (this.isLoading) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("nota", { ...this.objGenerado, cuenta: fila.account });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objNota = { cuenta: fila.account, nombre: fila.name, saldo: fila.variation, texto: objData.nota };
            this.isModalNota = true;
        },

        async guardarNota() {
            await this.cambiarNota("guardar-nota", "¿Guardar la nota?", { nota: this.objNota.texto, saldo: this.objNota.saldo.toFixed(2) });
        },
        async borrarNota() {
            await this.cambiarNota("borrar-nota", "¿Borrar la nota?");
        },
        async cambiarNota(metodo, pregunta, datos = {}) {
            const cuenta = this.objNota.cuenta;
            if (this.isLoading || !(await this.confirmar(pregunta))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(metodo, { ...this.objGenerado, cuenta, ...datos });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.marcarNota(cuenta, objData.hasNote);
            this.isModalNota = false;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
        },
    },
});
