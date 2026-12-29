/**
 * Parametrización > Nómina > Variables de pago. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/PagosController.php. Reglas:
 * docs/es/gestion-humana/variables-pago.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { montarParametro } from "../parametro_comun.js";
import { conElGuardado, textoEscogido } from "./opciones_nomina.js";

const MARCAS = ["salud", "pension", "arl", "parafiscales", "provisiona"];
const CONCEPTOS = ["funcionamiento", "temp_funcionamiento", "inversion", "temp_inversion", "comercio", "temp_comercio", "servicios"];

const porCampo = (campos, valor) => Object.fromEntries(campos.map((campo) => [campo, valor(campo)]));

montarParametro({
    modulo: "nomina",
    ruta: "pagos",
    nombre: "la variable de pago",
    filtros: { estado: "" },
    vacio: () => ({ nombre: "", ...porCampo(MARCAS, () => false), ...porCampo(CONCEPTOS, () => ""), provisiones: [] }),
    requisitos: (form) => [{ nombre: "Nombre", listo: form.nombre.trim() !== "" }],
    enviar: (form) => ({
        nombre: form.nombre,
        ...porCampo(MARCAS, (campo) => (form[campo] ? 1 : 0)),
        ...porCampo(CONCEPTOS, (campo) => form[campo]),
        provisiones: JSON.stringify(form.provisiones),
    }),
    componentes: { "norma-consulta": NormaConsulta },
    extra: {
        data: () => ({ strProvision: "" }),
        computed: {
            /** Las activas que faltan por agregar, sin la que está abierta. */
            arrPorProvisionar() {
                return (this.objOpciones.variables ?? []).filter((variable) => variable.activo && variable.codigo !== this.objGuardado.codigo && !this.objForm.provisiones.includes(variable.codigo));
            },
        },
        methods: {
            conElGuardado,

            nombreConcepto(campo, codigo) {
                return textoEscogido(this.objOpciones.conceptos?.[campo], codigo);
            },

            nombreVariable(codigo) {
                return (this.objOpciones.variables ?? []).find((variable) => variable.codigo === codigo)?.nombre ?? "(ya no existe)";
            },

            /** En orden, como las devuelve el servidor: así agregar y quitar la misma no cuenta como cambio. */
            agregarProvision() {
                if (this.strProvision !== "") {
                    this.objForm.provisiones = [...this.objForm.provisiones, this.strProvision].sort();
                }
                this.strProvision = "";
                this.limpiarError("provisiones");
            },

            quitarProvision(codigo) {
                this.objForm.provisiones = this.objForm.provisiones.filter((otro) => otro !== codigo);
                this.limpiarError("provisiones");
            },
        },
    },
});
