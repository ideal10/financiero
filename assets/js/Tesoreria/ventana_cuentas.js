/**
 * La ventana de cuentas bancarias dentro del recuadro de una página antigua
 * (Vistas/Tesoreria/_documento/ventana_cuentas.php): al escoger una, llena los
 * campos de esa página que vienen en `campos` (id del campo => dato de la cuenta).
 */
import { ventanaCuentas } from "./cuentas_bancarias.js";

const { cuentas, campos, enviar } = JSON.parse(document.getElementById("datosCuentas").textContent);
const pagina = window.parent;
const campo = (id) => pagina.document.getElementById(id);
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const idCuenta = Object.keys(campos).find((id) => campos[id] === "account");

const app = Vue.createApp({
    mixins: [ventanaCuentas],
    data() {
        return {
            /** La que ya tiene la página, para resaltarla. */
            objCuenta: { account: (idCuenta && campo(idCuenta)?.value) || "" },
        };
    },
    watch: {
        isModalCuentas(isAbierta) {
            if (!isAbierta) {
                pagina.despliegamodal2("hidden");
            }
        },
    },
    created() {
        this.arrCuentas = cuentas;
        this.mostrarCuentas();
    },
    methods: {
        elegirCuenta(cuenta) {
            Object.entries(campos).forEach(([id, dato]) => {
                const destino = campo(id);
                if (destino) {
                    destino.value = cuenta[dato] ?? "";
                }
            });
            // Cerrar vacía el recuadro: el formulario se toma antes.
            const formulario = pagina.document.form2;
            pagina.despliegamodal2("hidden");
            if (enviar) {
                formulario.submit();
            }
        },
    },
});
app.config.globalProperties.$formatNumber = formatNumber;
app.mount("#ventanaCuentas");
