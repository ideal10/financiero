/**
 * Parametrización > Tesorería > Terceros > Crear and Editar: the third
 * party's information and bank accounts. The data comes from
 * app/Http/Controllers/Parametrizacion/Tesoreria/TercerosController.php
 * (see docs/es/tesoreria/terceros.md). Replaces teso-terceros.php and
 * teso-editaterceros.php.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/parametrizacion/tesoreria/terceros/";

/** `personas.id_persona` of a legal person. */
const JURIDICA = 1;

const formVacio = () => ({
    personType: 0,
    regime: 0,
    documentType: 0,
    document: "",
    checkDigit: "",
    firstName: "",
    middleName: "",
    surname: "",
    secondSurname: "",
    companyName: "",
    address: "",
    phone: "",
    mobile: "",
    email: "",
    website: "",
    department: "",
    municipality: "",
    isTaxpayer: false,
    isSupplier: false,
    isEmployee: false,
    accounts: [],
});

const cuentaVacia = () => ({ type: "", bank_code: "", bank_name: "", number: "" });

async function post(ruta, datos = {}) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

const alerta = (texto, icono = "error") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            strError: "",
            intId: 0,
            strTab: "tercero",
            strTipoPersona: "",
            strTipoDocumento: "",
            strEstado: "",
            blnPuedeGuardar: true,
            arrTiposPersona: [],
            arrRegimenes: [],
            arrTiposDocumento: [],
            arrDepartamentos: [],
            arrMunicipios: [],
            arrBancos: [],
            objForm: formVacio(),
            strGuardado: "",
            objCuenta: cuentaVacia(),
            blnModalBanco: false,
            strBuscarBanco: "",
        };
    },
    computed: {
        blnBloqueado() {
            return this.intId > 0 && !this.blnPuedeGuardar;
        },
        esJuridica() {
            return this.objForm.personType === JURIDICA;
        },
        hayCambios() {
            return !this.blnBloqueado && huella(this.objForm) !== this.strGuardado;
        },
        /** The document types the person type takes. */
        tiposDocumento() {
            return this.arrTiposDocumento.filter((tipo) => tipo.personType === this.objForm.personType);
        },
        municipios() {
            return this.arrMunicipios.filter((municipio) => municipio.department === this.objForm.department);
        },
        bancosFiltrados() {
            const texto = this.strBuscarBanco.trim().toLowerCase();
            return this.arrBancos.filter((banco) => texto === "" || banco.code.toLowerCase().includes(texto) || banco.name.toLowerCase().includes(texto));
        },
    },
    async mounted() {
        this.intId = Number(this.$refs.intId.value) || 0;
        protegerSalida(() => this.hayCambios);
        await this.getDatosIniciales();
        if (this.intId) {
            await this.getDatos();
        } else {
            this.strGuardado = huella(this.objForm);
            this.isCargado = true;
        }
    },
    methods: {
        async getDatosIniciales() {
            const objData = await post("datos-iniciales");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.arrTiposPersona = objData.tipos_persona;
            this.arrRegimenes = objData.regimenes;
            this.arrTiposDocumento = objData.tipos_documento;
            this.arrDepartamentos = objData.departamentos;
            this.arrMunicipios = objData.municipios;
            this.arrBancos = objData.bancos;
        },

        async getDatos() {
            this.isLoading = true;
            const objData = await post("datos", { id: this.intId });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const t = objData.tercero;
            this.strTipoPersona = t.personTypeName;
            this.strTipoDocumento = t.documentTypeName;
            this.strEstado = t.status;
            this.blnPuedeGuardar = Boolean(objData.puede_guardar);
            this.objForm = {
                personType: t.personType,
                regime: t.regime,
                documentType: t.documentType,
                document: t.document,
                checkDigit: t.checkDigit,
                firstName: t.firstName,
                middleName: t.middleName,
                surname: t.surname,
                secondSurname: t.secondSurname,
                companyName: t.companyName,
                address: t.address,
                phone: t.phone,
                mobile: t.mobile,
                email: t.email,
                website: t.website,
                department: t.department,
                municipality: t.municipality,
                isTaxpayer: t.isTaxpayer,
                isSupplier: t.isSupplier,
                isEmployee: t.isEmployee,
                accounts: t.accounts,
            };
            this.strGuardado = huella(this.objForm);
            this.isCargado = true;
        },

        /** A new person type needs its document type picked again. */
        cambiarPersona() {
            this.objForm.documentType = 0;
            this.objForm.checkDigit = "";
        },

        /** Checks that the document is free and works out a NIT's check digit. */
        async validarDocumento() {
            const form = this.objForm;
            form.checkDigit = "";
            form.document = String(form.document).trim();
            if (this.intId || form.document === "") {
                return;
            }
            if (!form.documentType) {
                await alerta("Primero debes seleccionar el tipo de documento", "warning");
                form.document = "";
                return;
            }
            if (!/^\d{1,15}$/.test(form.document)) {
                await alerta("El documento solo puede tener números, sin puntos ni dígito de verificación.", "warning");
                return;
            }
            const objData = await post("documento", { document: form.document, document_type: form.documentType });
            if (!objData.status) {
                await alerta(objData.msg, "warning");
                form.document = "";
                return;
            }
            form.checkDigit = objData.digito;
        },

        abrirBancos() {
            if (this.blnBloqueado) {
                return;
            }
            this.strBuscarBanco = "";
            this.blnModalBanco = true;
        },

        elegirBanco(banco) {
            this.objCuenta.bank_code = banco.code;
            this.objCuenta.bank_name = banco.name;
            this.blnModalBanco = false;
        },

        agregarCuenta() {
            const cuenta = this.objCuenta;
            cuenta.number = String(cuenta.number).trim();
            if (cuenta.type === "" || cuenta.bank_code === "" || cuenta.number === "") {
                alerta("Todos los campos con (*) son obligatorios", "warning");
                return;
            }
            if (!/^\d{1,20}$/.test(cuenta.number)) {
                alerta("El número de cuenta solo puede tener números, sin puntos ni guiones.", "warning");
                return;
            }
            this.objForm.accounts.push({ ...cuenta });
            this.objCuenta = cuentaVacia();
        },

        async save() {
            if (this.blnBloqueado) {
                return;
            }
            const form = this.objForm;
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Está seguro de guardar?",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post(this.intId ? "actualizar" : "guardar", {
                id: this.intId,
                person_type: form.personType,
                regime: form.regime,
                document_type: form.documentType,
                document: form.document,
                first_name: form.firstName,
                middle_name: form.middleName,
                surname: form.surname,
                second_surname: form.secondSurname,
                company_name: form.companyName,
                address: form.address,
                phone: form.phone,
                mobile: form.mobile,
                email: form.email,
                website: form.website,
                department: form.department,
                municipality: form.municipality,
                is_taxpayer: form.isTaxpayer ? "1" : "0",
                is_supplier: form.isSupplier ? "1" : "0",
                is_employee: form.isEmployee ? "1" : "0",
                accounts: JSON.stringify(form.accounts.map((cuenta) => ({ type: cuenta.type, bank_code: cuenta.bank_code, number: cuenta.number }))),
            });
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            if (!this.intId) {
                permitirSalida();
                window.location.href = urlBase + "editar/" + objData.id;
                return;
            }
            this.getDatos();
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
