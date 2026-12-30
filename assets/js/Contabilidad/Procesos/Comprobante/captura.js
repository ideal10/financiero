/** What writing a line shares between the window (ventana_linea.js) and the fields of Crear (linea_nueva.js). */
import { toast } from "../../../stylebook/index.js";
import { faltantes, nuevaLinea } from "./linea.js";

const OTRO = { debito: "credito", credito: "debito" };

export const captura = {
    props: {
        /** The active cost centers, as options. */
        centros: { type: Array, required: true },
        /** The debits less the credits of the voucher. */
        diferencia: { type: Number, required: true },
    },
    emits: ["aplicar"],
    data: () => ({ datos: nuevaLinea(), /** The value is the proposed one, not typed. */ isPropuesto: false, isRevisada: false }),
    methods: {
        /** Proposes what is missing to balance. */
        proponer() {
            if (this.diferencia !== 0) {
                this.isPropuesto = true;
                this.datos[this.diferencia > 0 ? "credito" : "debito"] = Math.abs(this.diferencia);
            }
        },
        /** Typing over a proposed value drops it, on either side. */
        escribir(lado, valor) {
            if (this.isPropuesto) {
                this.isPropuesto = false;
                this.datos[OTRO[lado]] = null;
            }
            this.datos[lado] = valor;
        },
        /** A line has debit or credit, not both. */
        estaCerrado(lado) {
            return !this.isPropuesto && Boolean(this.datos[OTRO[lado]]);
        },
        /** Adds the new line and starts the next, which keeps the third party, the cost center and the detail. False if it lacks something. */
        async agregar() {
            this.isRevisada = true;
            const { datos } = this;
            if (Object.values(faltantes(datos)).some(Boolean)) {
                return false;
            }
            this.$emit("aplicar", { ...datos, nombreCentro: this.centros.find(({ value }) => value === datos.centro).label });
            toast.success("Línea agregada. Puede agregar otra.");
            this.isRevisada = false;
            this.isPropuesto = false;
            this.datos = nuevaLinea({ tercero: datos.tercero, centro: datos.centro, detalle: datos.detalle });
            await this.$nextTick(); // The difference already counts the line just added.
            this.proponer();
            return true;
        },
    },
};
