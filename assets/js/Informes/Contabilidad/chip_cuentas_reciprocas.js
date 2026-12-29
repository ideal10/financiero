/**
 * CHIP > Marcar cuentas entidad recíproca. Data:
 * app/Http/Controllers/Informes/Contabilidad/CuentasReciprocasController.php.
 */
import { enMiles } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { montar, plano, urlChip } from "./chip_comun.js";

/** How many rows the search windows draw at once. */
const MAXIMO = 200;
const nueva = () => ({ account: "", accountName: "", entity: "", entityName: "", value: "" });
let intClave = 0;

montar({
    mixins: [pantallaComun(urlChip + "cuentas-reciprocas/")],
    data() {
        return {
            isEditable: false,
            arrLineas: [],
            arrCuentas: [],
            arrEntidades: [],
            objNueva: nueva(),
            isModalCuentas: false,
            isModalEntidades: false,
            strBuscarCuenta: "",
            strBuscarEntidad: "",
        };
    },
    computed: {
        hayCambios() {
            return this.isCargado && this.isEditable && huella(this.valores()) !== this.strGuardado;
        },
        arrCuentasFiltradas() {
            const texto = plano(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => cuenta.code.includes(texto) || plano(cuenta.name).includes(texto));
        },
        arrCuentasVisibles() {
            return this.arrCuentasFiltradas.slice(0, MAXIMO);
        },
        arrEntidadesFiltradas() {
            const texto = plano(this.strBuscarEntidad.trim());
            return this.arrEntidades.filter((entidad) => plano(`${entidad.code} ${entidad.nit} ${entidad.name}`).includes(texto));
        },
        arrEntidadesVisibles() {
            return this.arrEntidadesFiltradas.slice(0, MAXIMO);
        },
    },
    mounted() {
        this.isEditable = this.$refs.puedeGuardar.value === "1";
        protegerSalida(() => this.hayCambios);
        this.cargar();
    },
    methods: {
        valores() {
            return this.arrLineas.map((linea) => [linea.account, linea.entity, String(linea.value)]);
        },

        async cargar() {
            const objData = await this.post("datos");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCuentas = objData.cuentas;
            this.arrEntidades = objData.entidades;
            this.arrLineas = objData.lineas.map((linea) => ({ ...linea, clave: ++intClave }));
            this.strGuardado = huella(this.valores());
            this.isCargado = true;
        },

        /** With thousands commas; an amount may be negative. */
        enPesos(valor) {
            const [entero, decimales] = String(valor).split(".");
            return entero.replace(/\B(?=(\d{3})+(?!\d))/g, ",") + (decimales === undefined ? "" : "." + decimales);
        },
        escribirValor(evento, linea) {
            const signo = evento.target.value.trim().startsWith("-") ? "-" : "";
            const texto = signo + enMiles(evento);
            evento.target.value = texto;
            linea.value = texto.replace(/,/g, "");
        },

        async buscarNombres() {
            const { account, entity } = this.objNueva;
            const intPeticion = ++this.intPeticion;
            const objData = await this.post("nombres", { cuenta: account, entidad: entity });
            if (intPeticion === this.intPeticion && objData.status) {
                this.objNueva.accountName = objData.cuenta;
                this.objNueva.entityName = objData.entidad;
            }
        },

        abrirCuentas() {
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta.focus());
        },
        /** Only the six-digit accounts are picked. */
        elegirCuenta(cuenta) {
            if (cuenta.code.length === 6) {
                this.intPeticion++;
                this.objNueva.account = cuenta.code;
                this.objNueva.accountName = cuenta.name;
                this.isModalCuentas = false;
            }
        },
        abrirEntidades() {
            this.isModalEntidades = true;
            this.$nextTick(() => this.$refs.buscarEntidad.focus());
        },
        elegirEntidad(entidad) {
            this.intPeticion++;
            this.objNueva.entity = entidad.code;
            this.objNueva.entityName = entidad.name;
            this.isModalEntidades = false;
        },

        agregar() {
            if (this.objNueva.account.trim() === "") {
                this.alerta("Falta la cuenta para poder agregar.", "warning");
                return;
            }
            this.arrLineas.push({ ...this.objNueva, clave: ++intClave });
            this.objNueva = nueva();
        },

        async guardar() {
            if (this.isLoading || !this.isCargado) {
                return;
            }
            const texto = `Las cuentas recíprocas guardadas se reemplazan por las ${this.arrLineas.length} de la lista.`;
            if (!(await this.confirmar("¿Está seguro de guardar?", texto))) {
                return;
            }
            this.isLoading = true;
            const lineas = this.arrLineas.map(({ account, entity, value }) => ({ account, entity, value: String(value) }));
            const objData = await this.post("guardar", { lineas: JSON.stringify(lineas) });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
            await this.cargar();
        },
    },
});
