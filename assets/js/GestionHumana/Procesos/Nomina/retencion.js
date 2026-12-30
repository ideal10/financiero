/**
 * Gestión Humana > Nómina > Aplicar retenciones, Crear y Ver. La cuenta la hace
 * el servidor: app/Http/Controllers/GestionHumana/Procesos/Nomina/Retenciones/RetencionesController.php.
 * Reglas: docs/es/gestion-humana/retencion.md.
 */
import { NormaConsulta } from "../../../Components/norma_consulta.js";
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { dmy, enMiles, parseNumber } from "../../../utils/numeros.js";

const urlControlador = base_url + "/GestionHumana/Procesos/Nomina/Retenciones/Retenciones";
const urlVer = base_url + "/gestion-humana/procesos/nomina/retenciones/ver/";
const miles = (valor) => Number(valor || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

/** La fila del servidor con sus campos de texto. Sin retención guardada, la calculada. */
const preparar = (fila) => ({
    ...fila,
    procedimiento: Number(fila.procedimiento),
    calculada: fila.calculada === null ? null : Number(fila.calculada),
    base: fila.base === null ? null : Number(fila.base),
    aviso: fila.aviso ?? "",
    tipo_pago: fila.tipo_pago || (fila.variables?.[0]?.codigo ?? ""),
    retencion_texto: miles(fila.retencion ?? fila.calculada),
    vivienda_texto: miles(fila.vivienda),
    medicina_texto: miles(fila.medicina),
});

const app = {
    components: { "norma-consulta": NormaConsulta, "estado-formulario": EstadoFormulario },
    data() {
        return {
            isLoading: false,
            isCalculando: false,
            isCargado: false,
            intId: 0,
            intNovedad: 0,
            strFecha: "",
            strVacio: "Escoja la preliquidación para ver sus empleados.",
            strGuardado: "",
            arrNovedades: [],
            arrFilas: [],
            arrConsecutivos: [],
            objNormas: {},
            objRetencion: {},
            objFila: null,
        };
    },
    computed: {
        hayCambios() {
            return this.strGuardado !== "" && huella(this.datos()) !== this.strGuardado;
        },
        intConRetencion() {
            return this.arrFilas.filter((fila) => parseNumber(fila.retencion_texto) > 0).length;
        },
        /** Vacía en las que se guardaron antes de que existiera el cálculo. */
        floatCalculada() {
            return this.arrFilas.every((fila) => fila.calculada === null) ? null : this.arrFilas.reduce((total, fila) => total + (fila.calculada ?? 0), 0);
        },
        floatTotal() {
            return this.arrFilas.reduce((total, fila) => total + parseNumber(fila.retencion_texto), 0);
        },
        objVecinos() {
            const indice = this.arrConsecutivos.findIndex((item) => Number(item.id) === this.intId);
            return { anterior: this.arrConsecutivos[indice - 1]?.id, siguiente: indice < 0 ? undefined : this.arrConsecutivos[indice + 1]?.id };
        },
        objEstado() {
            if (this.objRetencion.estado === "P") {
                return { texto: "Pagada", clase: "badge-primary" };
            }
            if (this.objRetencion.estado !== "S") {
                return { texto: "Inactiva", clase: "badge-danger" };
            }
            return Number(this.objRetencion.id_nom) > 0 ? { texto: "Liquidada", clase: "badge-success" } : { texto: "Pendiente de liquidar", clase: "badge-warning" };
        },
    },
    async mounted() {
        protegerSalida(() => this.hayCambios);
        if (Number(this.$refs.pageType.value) === 2) {
            this.intId = Number(this.$refs.intConsecutivo.value);
            await this.cargar();
            return;
        }
        const hoy = new Date();
        this.strFecha = [hoy.getFullYear(), hoy.getMonth() + 1, hoy.getDate()].map((parte) => String(parte).padStart(2, "0")).join("-");
        const objData = await this.post("/getData", {});
        if (objData?.status) {
            this.arrNovedades = objData.novedades;
            this.objNormas = objData.normas;
            this.strGuardado = huella(this.datos());
        }
    },
    methods: {
        dmy,
        enMiles,
        parseNumber,

        pesos: (valor) => (valor < 0 ? "-" : "") + "$" + miles(Math.abs(valor)),

        /** Lo que se guarda. */
        datos() {
            return {
                novedad: this.intNovedad,
                fecha: this.strFecha,
                filas: this.arrFilas.map(({ documento, nombre, procedimiento, dependiente, vivienda, medicina, calculada, retencion_texto, tipo_pago }) => ({
                    documento, nombre, procedimiento, dependiente, vivienda, medicina, calculada, retencion: parseNumber(retencion_texto), tipo_pago,
                })),
            };
        },

        isManual: (fila) => fila.calculada !== null && parseNumber(fila.retencion_texto) !== fila.calculada,

        irA(id) {
            window.location.href = urlVer + id;
        },

        abrirCuenta(fila) {
            this.objFila = fila;
            this.$nextTick(() => this.$refs.cerrarCuenta?.focus());
        },

        cerrarCuenta() {
            this.objFila = null;
        },

        async cargar() {
            this.isLoading = true;
            const objData = await this.post("/getEdit", { codigo: this.intId });
            this.isLoading = false;
            if (!objData?.status) {
                if (objData?.consecutivo) {
                    this.irA(objData.consecutivo);
                } else if (objData) {
                    this.strVacio = objData.msg;
                    Swal.fire("Atención!", objData.msg, "warning");
                }
                return;
            }
            this.objRetencion = objData.data;
            this.objNormas = objData.normas;
            this.arrConsecutivos = objData.consecutivos;
            this.intNovedad = Number(objData.data.novedad_id);
            this.strFecha = objData.data.fecha;
            this.arrFilas = objData.data.filas.map(preparar);
            this.strGuardado = objData.data.editable ? huella(this.datos()) : "";
            this.isCargado = true;
        },

        /** Todos los empleados de la preliquidación escogida, sin deducciones. */
        async calcular() {
            this.arrFilas = [];
            if (this.intNovedad === 0) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/getCalculo", { codigo: this.intNovedad });
            this.isLoading = false;
            if (objData?.status) {
                this.arrFilas = objData.data.map(preparar);
                this.strVacio = "La preliquidación no tiene empleados con pagos.";
            } else if (objData) {
                this.intNovedad = 0;
                Swal.fire("Atención!", objData.msg, "warning");
            }
        },

        /**
         * Cambia una opción del empleado abierto y vuelve a calcular su retención.
         * Las de los demás no se tocan.
         */
        async cambiar(campo, valor) {
            const fila = this.objFila;
            const antes = fila[campo];
            if (antes === valor) {
                return;
            }
            fila[campo] = valor;
            this.isCalculando = true;
            const objData = await this.post("/getCalculo", { codigo: this.intNovedad, opciones: JSON.stringify(this.datos().filas) });
            this.isCalculando = false;
            const nueva = objData?.status ? objData.data.find((item) => item.documento === fila.documento) : null;
            if (!nueva) {
                fila[campo] = antes;
                Object.assign(fila, { vivienda_texto: miles(fila.vivienda), medicina_texto: miles(fila.medicina) });
                if (objData) {
                    Swal.fire("Atención!", objData.msg ?? "El empleado ya no está en la preliquidación.", "warning");
                }
                return;
            }
            Object.assign(fila, preparar({ ...nueva, tipo_pago: fila.tipo_pago }));
        },

        async save() {
            if (!this.strFecha || this.arrFilas.length === 0) {
                Swal.fire("Atención!", "Escriba la fecha y escoja la preliquidación.", "warning");
                return;
            }
            const { isConfirmed } = await Swal.fire({
                title: "¿Guardar la retención?",
                text: `Se descontarán ${this.pesos(this.floatTotal)} a ${this.intConRetencion} ${this.intConRetencion === 1 ? "empleado" : "empleados"} al liquidar.`,
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            });
            if (!isConfirmed) {
                return;
            }
            const { novedad, fecha, filas } = this.datos();
            this.isLoading = true;
            const objData = await this.post("/save", { consecutivo: this.intId, novedad, fecha, data: JSON.stringify(filas) });
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.strGuardado = huella(this.datos());
            await Swal.fire("Guardado", objData.msg, "success");
            if (this.intId === 0) {
                permitirSalida();
                this.irA(objData.id);
            } else {
                await this.cargar();
            }
        },

        async post(ruta, datos) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo conectar con el servidor.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
