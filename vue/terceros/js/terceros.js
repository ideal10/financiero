/**
 * The cont-, ccp-, acti-, inve-, trans- and serv- copies of the third-party
 * screen (search, create, edit). They read and save through the endpoints of
 * Parametrización > Tesorería > Terceros
 * (app/Http/Controllers/Parametrizacion/Tesoreria/TercerosController.php),
 * under their own search option, and turn its answers into the fields these
 * pages bind to. See docs/es/tesoreria/terceros.md.
 */
const URL_TERCEROS = "parametrizacion/tesoreria/terceros/";
const URLEXCEL = "tercerosExcel.php";

/** The search option of each module copy (TercerosController::SCREEN_OPTIONS), by the prefix of the page. */
const OPCIONES = {
    cont: "cont-buscaterceros",
    ccp: "ccp-buscaterceros",
    acti: "acti-buscaterceros",
    inve: "inve-buscaterceros",
    trans: "trans-buscaterceros",
    serv: "serv-tercerosBuscar",
};
const OPCION = OPCIONES[window.location.pathname.split("/").pop().split("-")[0]] ?? "";

async function post(ruta, datos = {}) {
    const formData = new FormData();
    formData.append("opcion", OPCION);
    Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    try {
        const response = await fetch(URL_TERCEROS + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

/** The lists of datos-iniciales, with the field names these pages bind to. */
const catalogo = (objData) => ({
    personas: objData.tipos_persona.map((tipo) => ({ personaId: tipo.id, nombre: tipo.name })),
    regimenes: objData.regimenes.map((regimen) => ({ regimenId: regimen.id, nombre: regimen.name })),
    documentos: objData.tipos_documento.map((tipo) => ({ documentoId: tipo.id, nombre: tipo.name, personaId: tipo.personType })),
    departamentos: objData.departamentos.map((departamento) => ({ departamentoId: departamento.code, nombre: departamento.name })),
    municipios: objData.municipios.map((municipio) => ({ departamentoId: municipio.department, municipioId: municipio.code, nombre: municipio.name })),
    bancos: objData.bancos.map((banco) => ({ codigo: banco.code, nombre: banco.name })),
});

const texto = (valor) => (valor === null || valor === undefined ? "" : String(valor));

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            infoTercero: true,
            infoBancario: false,
            modalBanco: false,
            txtSearchBanco: '',
            bancos: [],
            bancos_copy: [],
            tipoCuenta: '',
            banco: [],
            numeroCuenta: '',
            listaBancos: [],
            persona: [],
            personas: [],
            regimenes: [],
            regimen: [],
            documentos: [],
            tipoDocumento: [],
            documento: '',
            digitoVerificacion: '',
            datos: {
                    "primerNombre": '',
                    "segundoNombre": '',
                    "primerApellido": '',
                    "segundoApellido": '',
                    "razonsocial": '',
                    "dirección": '',
                    "telefono": '',
                    "celular": '',
                    "email": '',
                    "paginaWeb": '',
                    "contribuyente": false,
                    "proveedor": false,
                    "empleado": false,
                },
            departamentos: [],
            departamento: [],
            municipios: [],
            municipio: [],

            terceros: [],
            terceros_copy: [],
            txtSearchTercero: '',
            txtResultados: 0,
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;

        if (this.intPageVal == 1) {
            this.getDataCreate();
        } else if (this.intPageVal == 2) {
            this.getDataSearch();
        } else if (this.intPageVal == 3) {
            this.getDataEdit();
        }
    },
    methods: {
        getDataCreate: async function(){
            const objData = await post("datos-iniciales");
            if (!objData.status) {
                Swal.fire("Error",objData.msg,"error");
                return;
            }
            const lista = catalogo(objData);

            this.personas = lista.personas;
            this.regimenes = lista.regimenes;
            this.documentos = lista.documentos;
            this.departamentos = lista.departamentos;
            this.municipios = lista.municipios;
            this.bancos_copy = lista.bancos;
            this.bancos = lista.bancos;
        },

        validateDocument: async function(document) {
            if (document != "") {
                if (this.tipoDocumento != "") {
                    const objData = await post("documento", { document: document, document_type: this.tipoDocumento.documentoId });

                    if (objData.status) {
                        if (this.tipoDocumento.documentoId == 31) {
                            this.digitoVerificacion = objData.digito;
                        }
                    }
                    else {
                        Swal.fire("Atención!",objData.msg,"warning");
                        this.documento = "";
                    }
                }
                else {
                    Swal.fire("Atención!","Primer debes seleccionar el tipo de documento","warning");
                    this.documento = "";
                }
            }
        },

        searchDataBancos: function() {
            let search = "";
            search = this.txtSearchBanco.toLowerCase();
            
            this.bancos_copy = [...this.bancos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
        },

        selectBanco: function(banco) {
            this.banco = banco;
            this.bancos_copy = this.bancos;
            this.txtSearchBanco = '';
            this.modalBanco = false;
        },

        agregarBanco: function() {

            if (this.tipoCuenta != "" && this.banco.codigo != "" && this.numeroCuenta != "") {
               
                let datosBancos = {
                    tipoCuenta: this.tipoCuenta,
                    codigoBanco: this.banco.codigo,
                    nombreBanco: this.banco.nombre,
                    numeroCuenta: this.numeroCuenta
                }
                this.listaBancos.push(datosBancos);
                
                datosBancos = [];
                this.banco = [];
                this.tipoCuenta = "";
                this.numeroCuenta = "";
            }
            else {
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
            }
        },

        deleteBanco: function(index) {
            this.listaBancos.splice(index, 1);
        },

        /**
         * A legal person needs its company name; a natural one, its first name
         * and surname (TerceroForm checks it again).
         */
        tieneNombre: function() {
            if (this.persona.personaId == 1) {
                if (texto(this.datos.razonsocial).trim() == "") {
                    Swal.fire("Atención!","Por favor, completa el campo Razón social","warning");
                    return false;
                }
            } else if (texto(this.datos.primerNombre).trim() == "" || texto(this.datos.primerApellido).trim() == "") {
                Swal.fire("Atención!","Por favor, completa el campo Primer nombre y Primer apellido","warning");
                return false;
            }
            return true;
        },

        /** What TerceroForm::fromInput() reads; an edit keeps the stored person type, document type and document. */
        formulario: function() {
            const datos = this.datos;
            return {
                person_type: this.persona.personaId,
                regime: this.regimen.regimenId,
                document_type: this.tipoDocumento.documentoId,
                document: this.documento,
                first_name: texto(datos.primerNombre),
                middle_name: texto(datos.segundoNombre),
                surname: texto(datos.primerApellido),
                second_surname: texto(datos.segundoApellido),
                company_name: texto(datos.razonsocial),
                address: texto(datos.direccion),
                phone: texto(datos.telefono),
                mobile: texto(datos.celular),
                email: texto(datos.email),
                website: texto(datos.paginaWeb),
                department: this.departamento.departamentoId,
                municipality: this.municipio.municipioId,
                is_taxpayer: datos.contribuyente ? "1" : "0",
                is_supplier: datos.proveedor ? "1" : "0",
                is_employee: datos.empleado ? "1" : "0",
                accounts: JSON.stringify(this.listaBancos.map((cuenta) => ({ type: cuenta.tipoCuenta, bank_code: cuenta.codigoBanco, number: texto(cuenta.numeroCuenta) }))),
            };
        },

        saveCreate: async function() {
            // console.log("informacion:", this.digitoVerificacion, "tipo:", typeof this.digitoVerificacion);
            if (this.persona == "" || this.regimen == "" || this.tipoDocumento == "" || this.documento == "") {
                Swal.fire("Atención!","Por favor, completa los campos de Tipo persona, Regimen, Tipo documento y Documento","warning");
                return false;
            }

            if (!this.tieneNombre()) {
                return false;
            }

            if (!this.datos.direccion|| this.datos.direccion == "" || !this.departamento.departamentoId || this.departamento.departamentoId == "" || !this.municipio.municipioId || this.municipio.municipioId == "") {
                Swal.fire("Atención!","Por favor, completa los campos Dirección, Departamento y Municipio","warning");
                return false;
            }

            if (this.datos.contribuyente == false && this.datos.proveedor == false && this.datos.empleado == false) {
                Swal.fire("Atención!","Por favor, selecciona al menos un Tipo de tercero","warning");
                return false;
            }

            if (this.datos.email == "") {
                Swal.fire("Atención!","El campo E-mail es obligatorio.","warning");
                return false;
            }

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    app.isLoading = true;
                    const objData = await post("guardar", app.formulario());
                    app.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        setTimeout(function(){
                            location.reload();
                        },1000);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getDataSearch: async function() {
            this.isLoading = true;
            const objData = await post("busqueda", { per_page: "" });
            this.isLoading = false;
            if (!objData.status) {
                Swal.fire("Error",objData.msg,"error");
                return;
            }

            const terceros = objData.data.map((tercero) => ({
                nombre: tercero.name,
                razonsocial: tercero.companyName,
                cedulanit: tercero.document,
                id_tercero: tercero.id,
                estado: tercero.status,
            }));
            this.terceros = terceros;
            this.terceros_copy = terceros;
            this.txtResultados = this.terceros_copy.length;
        },

        searchData: async function() {
            let search = "";
            search = this.txtSearchTercero.toLowerCase();
        
            this.terceros_copy = [...this.terceros.filter(e=>e.cedulanit.toLowerCase().includes(search) || e.razonsocial.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
            this.txtResultados = this.terceros_copy.length;
        },

        downloadFormat: function() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLEXCEL;
            
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
         
            addField("datos", JSON.stringify(this.terceros_copy));
        
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        getDataEdit: async function () {
            let id = new URLSearchParams(window.location.search).get('id');

            this.isLoading = true;
            const [objCatalogo, objData] = await Promise.all([post("datos-iniciales"), post("datos", { id: id })]);
            this.isLoading = false;
            if (!objCatalogo.status || !objData.status) {
                Swal.fire("Error",objCatalogo.status ? objData.msg : objCatalogo.msg,"error");
                return;
            }
            const lista = catalogo(objCatalogo);
            const t = objData.tercero;

            this.datos = {
                primerNombre: t.firstName,
                segundoNombre: t.middleName,
                primerApellido: t.surname,
                segundoApellido: t.secondSurname,
                razonsocial: t.companyName,
                direccion: t.address,
                telefono: t.phone,
                celular: t.mobile,
                email: t.email,
                paginaWeb: t.website,
                contribuyente: t.isTaxpayer,
                proveedor: t.isSupplier,
                empleado: t.isEmployee,
                documento: t.document,
                codVerificacion: t.checkDigit,
            };
            this.regimenes = lista.regimenes;
            this.departamentos = lista.departamentos;
            this.municipios = lista.municipios;
            this.departamento = lista.departamentos.find((departamento) => departamento.departamentoId === t.department) ?? "";
            this.municipio = lista.municipios.find((municipio) => municipio.departamentoId === t.department && municipio.municipioId === t.municipality) ?? "";
            this.persona = { personaId: t.personType, nombre: t.personTypeName };
            this.regimen = lista.regimenes.find((regimen) => regimen.regimenId === t.regime) ?? "";
            this.tipoDocumento = { documentoId: t.documentType, nombre: t.documentTypeName, personaId: t.personType };
            this.bancos = lista.bancos;
            this.bancos_copy = lista.bancos;
            this.listaBancos = t.accounts.map((cuenta) => ({ tipoCuenta: cuenta.type, codigoBanco: cuenta.bank_code, nombreBanco: cuenta.bank_name, numeroCuenta: cuenta.number }));
        },

        saveEdit: async function() {
            let id = new URLSearchParams(window.location.search).get('id');
            
            if (this.persona == "" || this.regimen == "" || this.tipoDocumento == "") {
                Swal.fire("Atención!","Por favor, completa los campos de Tipo persona, Regimen, Tipo documento y Documento","warning");
                return false;
            }

            if (!this.tieneNombre()) {
                return false;
            }

            if (!this.datos.direccion|| this.datos.direccion == "" || !this.departamento.departamentoId || this.departamento.departamentoId == "" || !this.municipio.municipioId || this.municipio.municipioId == "") {
                Swal.fire("Atención!","Por favor, completa los campos Dirección, Departamento y Municipio","warning");
                return false;
            }

            if (this.datos.contribuyente == false && this.datos.proveedor == false && this.datos.empleado == false) {
                Swal.fire("Atención!","Por favor, selecciona al menos un Tipo de tercero","warning");
                return false;
            }

            if (this.datos.email == "") {
                Swal.fire("Atención!","El campo E-mail es obligatorio.","warning");
                return false;
            }
          
            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    app.isLoading = true;
                    const objData = await post("actualizar", { ...app.formulario(), id: id });
                    app.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        setTimeout(function(){
                            app.getDataEdit();
                        },1500);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
           
        },
    },
    computed:{

    }
})
