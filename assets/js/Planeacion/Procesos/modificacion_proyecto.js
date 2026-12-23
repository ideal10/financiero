/**
 * Planeación > Modificación al proyecto: Crear y Ver
 * (docs/es/planeacion/modificacion-proyecto.md). En Crear se elige la
 * modificación y el acto; al elegirlo se cargan los rubros que ya tenga.
 */
import { confirmarDescartar, permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/modificacion-proyecto/";

const TIPOS = { 1: { nombre: "Adición", campo: "adicion" }, 2: { nombre: "Reducción", campo: "reduccion" }, 3: { nombre: "Traslado", campo: "traslado" } };

/** Un rubro va una sola vez, en cualquiera de los lados. */
const llave = (linea) => [linea.bpin, linea.dependencia, linea.indicador, linea.meta, linea.fuente, linea.medio_pago].join("|");

const suma = (lineas) => round2(lineas.reduce((total, linea) => total + parseNumber(linea.valor), 0));

Vue.createApp({
    mixins: [cicloComun(urlBase)],
    data() {
        return {
            intTipo: 0,
            arrActos: [],
            objActo: null,
            arrLineas: [],
            /** Los rubros que ya tenía el acto, y su valor. */
            objGuardadas: {},
            /** El lado de los rubros que se agregan: G, C o R. */
            strLado: "G",
        };
    },
    computed: {
        formulario() {
            return { tipo: this.intTipo, acto: this.intConsecutivo, lineas: this.arrLineas.map((linea) => [llave(linea), linea.tipo, parseNumber(linea.valor)]) };
        },
        strNombreTipo() {
            return TIPOS[this.intTipo]?.nombre ?? "";
        },
        strNombreEstado() {
            return this.objActo?.estado === "F" ? "Finalizada" : this.isExacta ? "Pendiente de finalizar" : "Pendiente de rubros";
        },
        /** Lo registrado y lo que falta para el valor del acto, por cada lado. */
        lados() {
            const valor = this.objActo?.valor ?? 0;
            const lados = this.intTipo === 3
                ? [["Contracréditos", this.arrLineas.filter((linea) => linea.tipo === "R")], ["Créditos", this.arrLineas.filter((linea) => linea.tipo === "C")]]
                : [["Registrado", this.arrLineas]];
            return lados.map(([nombre, lineas]) => ({ nombre, total: suma(lineas), falta: round2(valor - suma(lineas)) }));
        },
        isExacta() {
            return this.objActo !== null && this.arrLineas.length > 0 && this.lados.every((lado) => lado.falta === 0);
        },
        seQuitanTodos() {
            return this.objActo !== null && this.arrLineas.length === 0 && Object.keys(this.objGuardadas).length > 0;
        },
        requisitos() {
            return [
                { nombre: "Acto administrativo", listo: this.objActo !== null },
                { nombre: "Rubros", listo: this.arrLineas.length > 0 || this.seQuitanTodos },
                { nombre: "Valor en cada rubro", listo: this.seQuitanTodos || (this.arrLineas.length > 0 && this.arrLineas.every((linea) => parseNumber(linea.valor) > 0)) },
                { nombre: "Que no superen lo autorizado", listo: this.objActo !== null && this.lados.every((lado) => lado.falta >= 0) },
                ...(this.intTipo > 1 ? [{ nombre: "Que no superen el saldo", listo: !this.arrLineas.some((linea) => this.excede(linea)) }] : []),
            ];
        },
        /** Las demás modificaciones del mismo acto. */
        otras() {
            return Object.entries(TIPOS).filter(([tipo, { campo }]) => Number(tipo) !== this.intTipo && (this.objActo?.[campo] ?? 0) > 0)
                .map(([tipo, { nombre }]) => ({ nombre, url: `${urlBase}ver/${tipo}/${this.intConsecutivo}` }));
        },
        urlActo() {
            return `${base_url}/planeacion/procesos/acto-administrativo/ver/${this.intConsecutivo}`;
        },
    },
    mounted() {
        if (this.$refs.pageType.value === "2") {
            this.intTipo = Number(this.$refs.tipo.value);
            this.leer(this.$refs.intConsecutivo.value);
        } else {
            this.marcarGuardado();
        }
    },
    methods: {
        llave,

        async leer(acto) {
            const objData = await this.post("datos", { tipo: this.intTipo, acto });
            if (!objData.status) {
                this.strError = objData.msg;
                return false;
            }
            this.objActo = objData.data;
            this.intConsecutivo = objData.data.id;
            this.arrConsecutivos = objData.consecutivos;
            this.arrLineas = objData.lineas.map((linea) => ({ ...linea, valor: formatNumber(linea.valor) }));
            this.objGuardadas = Object.fromEntries(objData.lineas.map((linea) => [llave(linea) + linea.tipo, linea.valor]));
            this.errores = {};
            this.strEstado = objData.data.estado === "F" ? "F" : "S";
            this.marcarGuardado();
            return true;
        },

        releer() {
            return this.leer(this.intConsecutivo);
        },

        vaciar() {
            this.intConsecutivo = 0;
            this.objActo = null;
            this.arrLineas = [];
            this.objGuardadas = {};
            this.errores = {};
        },

        async elegirTipo(tipo) {
            if (tipo === this.intTipo || !(await confirmarDescartar(this.arrLineas.length > 0 && this.hayCambios))) {
                return;
            }
            this.vaciar();
            this.intTipo = tipo;
            this.arrActos = [];
            const objData = await this.post("actos", { tipo });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.arrActos = objData.data;
            this.marcarGuardado();
        },

        async elegirActo(evento) {
            const elegido = evento.target.value;
            if (!(await confirmarDescartar(this.arrLineas.length > 0 && this.hayCambios))) {
                evento.target.value = String(this.intConsecutivo || "");
                return;
            }
            this.vaciar();
            if (elegido === "") {
                this.marcarGuardado();
            } else if (!(await this.leer(elegido))) {
                Swal.fire("Error", this.strError, "error");
            }
        },

        abrirRubros(lado) {
            this.strLado = lado;
            this.abrirModal("rubros");
            this.buscarRubros(1);
        },

        buscarRubros(pagina) {
            this.buscarModal("rubros", pagina, { tipo: this.intTipo, acto: this.intConsecutivo, lado: this.strLado });
        },

        estaAgregada(fila) {
            return this.arrLineas.some((linea) => llave(linea) === llave(fila));
        },

        /** La ventana queda abierta para agregar varios. */
        agregarLinea(fila) {
            if (this.estaAgregada(fila)) {
                Swal.fire("El rubro ya está en la lista", "Cambie su valor en la lista; un rubro va una sola vez.", "warning");
                return;
            }
            this.errores = {};
            this.arrLineas.push({ ...fila, tipo: this.strLado, saldo: this.baja(this.strLado) ? fila.saldo : null, valor: "" });
        },

        async quitarLinea(linea) {
            if (parseNumber(linea.valor) === 0 || (await this.confirmarQuitar("¿Quitar el rubro?", `${linea.indicador} · ${linea.nombre_proyecto}`))) {
                this.errores = {};
                this.arrLineas = this.arrLineas.filter((otra) => otra !== linea);
            }
        },

        escribirValor(linea, evento) {
            linea.valor = enMiles(evento);
        },

        /** Si ese lado le quita recursos al rubro. */
        baja(lado) {
            return this.intTipo === 2 || lado === "R";
        },

        /** Como en el servidor, solo se revisa lo que sube de lo ya guardado. */
        excede(linea) {
            const valor = parseNumber(linea.valor);
            return this.isEditable && linea.saldo !== null && valor > (this.objGuardadas[llave(linea) + linea.tipo] ?? 0) && valor > round2(linea.saldo);
        },

        datos(finalizar) {
            return {
                tipo: this.intTipo,
                acto: this.intConsecutivo,
                finalizar,
                lineas: this.arrLineas.map(({ tipo, dependencia, medio_pago, fuente, bpin, indicador, meta, valor }) => ({ tipo, dependencia, medio_pago, fuente, bpin, indicador, meta, valor: parseNumber(valor) })),
            };
        },

        save() {
            this.guardarDocumento(this.seQuitanTodos ? "¿Borrar todos los rubros?" : "¿Guardar los rubros?", this.datos(false));
        },

        finalizar() {
            this.guardarDocumento("¿Guardar y finalizar el acto?", this.datos(true), true);
        },

        async reabrir() {
            const respuesta = await Swal.fire({
                icon: "question", title: "Quitar el finalizado", text: "El acto y sus rubros se podrán cambiar. Escriba por qué; quedará en la auditoría.",
                input: "textarea", inputPlaceholder: "Motivo", inputAttributes: { maxlength: "300" },
                showCancelButton: true, confirmButtonText: "Quitar el finalizado", cancelButtonText: "No, cancelar",
                inputValidator: (valor) => ((valor ?? "").trim().length < 10 ? "Escriba al menos 10 caracteres." : undefined),
            });
            if (!respuesta.isConfirmed) {
                return;
            }
            const objData = await this.post("reabrir", { acto: this.intConsecutivo, motivo: respuesta.value.trim() });
            if (!objData.status) {
                Swal.fire("No se pudo quitar", objData.msg, "error");
                return;
            }
            permitirSalida();
            await Swal.fire("Listo", objData.msg, "success");
            this.view(this.intConsecutivo);
        },

        /** Un acto con esta modificación (id), o el documento guardado (tipo/id). */
        view(id) {
            window.location.href = urlBase + "ver/" + (String(id).includes("/") ? id : `${this.intTipo}/${id}`);
        },

        pdf() {
            window.open(`${urlBase}pdf/${this.intTipo}/${this.intConsecutivo}`, "_blank");
        },

        excel() {
            window.open(`${urlBase}excel/${this.intTipo}/${this.intConsecutivo}`, "_blank");
        },
    },
}).mount("#myapp");
