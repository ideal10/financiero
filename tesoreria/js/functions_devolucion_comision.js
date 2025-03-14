const URL = "tesoreria/controllers/DevolucionComisionController.php";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            txtSearch: '',
            id: 0,
            tabs: '1',

            /* Crear */
            fecha: '',
            txtDetalle: '',
            codObligacion: '',
            objetoObligacion: '',
            valorObligacion: '',
            beneficiario: '',
            docBeneficiario: '',
            cuentaBanco: '',
            cuentaContable: '',
            nombreBanco: '',
            valorDevolucion: '',
            valorDevolucionFormat: '',

            /* modal obligacion */
            modalObligacion: false,
            arrObligaciones: [], arrObligacionesCopy: [],
            txtSearchObligacion: '',
            codRp: '',
            vigencia: '',

            /* modal bancos */
            modalBanco: false,
            arrBancos: [], arrBancosCopy: [],
            txtSearchBanco: '',

            /* Buscar */
            arrDataSearch: [],
            arrBotones:[],
            txtSearch: '',
            fechaIni: '',
            fechaFin: '',
            intPagina:1,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            fechaBloqueo: '',

            /* Visualizar */
            arrVisualizar: [],
            arrConsecutivos: [],
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getDataCreate();
        }else if(this.intPageVal == 2){
            this.getDataSearch();
        }else if(this.intPageVal == 3){
            this.getDataView();
        }
    },
    methods: {
        /* metodos para traer información */
        async getDataCreate() {
            const formData = new FormData();
            formData.append("action","getIniDataCreate");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrObligaciones = this.arrObligacionesCopy = objData.obligaciones;
            this.arrBancos = this.arrBancosCopy = objData.bancos;
            this.isLoading = false;
        },

        async getDataSearch(intPagina=1) {
            this.paginaActual = intPagina;
            const formData = new FormData();
            formData.append("action", "getDataSearch");
            formData.append("txt_search", this.txtSearch);
            formData.append("fecha_ini", this.fechaIni);
            formData.append("fecha_fin", this.fechaFin);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDataSearch = objData.devoluciones;
            this.fechaBloqueo = objData.fecha_bloqueo;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async getDataView() {
            this.id = new URLSearchParams(window.location.search).get('id');
            const formData = new FormData();
            formData.append("action","visualizar");
            formData.append("consecutivo",this.id);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrVisualizar = objData.data;
            this.arrDesagregacion = objData.items;
            this.arrConsecutivos = objData.consecutivos;
            this.isLoading = false;
        },

        /* metodos para procesar información */
        modalFilter(option) {
            let search = "";

            switch (option) {
                case "obligacion":
                    search = this.txtSearchObligacion.toLowerCase();
                    this.arrObligaciones = [...this.arrObligacionesCopy.filter(e=>e.id_orden.toLowerCase().includes(search) || e.conceptorden.toLowerCase().includes(search) || e.tercero.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "banco":
                    search = this.txtSearchBanco.toLowerCase();
                    this.arrBancos = [...this.arrBancosCopy.filter(e=>e.cuenta_banco.toLowerCase().includes(search) )];
                    break;

                case "search":
                    search = this.txtSearch.toLowerCase();
                    this.arrSearch = [...this.arrSearchCopy.filter(e=>e.consecutivo.toLowerCase().includes(search) || e.cod_obligacion.toLowerCase().includes(search) || e.tercero.toLowerCase().includes(search) || e.nomTercero.toLowerCase().includes(search) )];
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }    
        },

        inputFilter(option)  {
            let search = "";
            let data = {};
            switch (option) {
                case "obligacion":
                    search = this.codObligacion.toLowerCase();
                    data = {};
                    data = JSON.parse(JSON.stringify(this.arrObligacionesCopy.filter(e=>e.id_orden==search)));       
                    if (data.length > 0) {
                        this.selectItem('obligacion', data[0]);
                    } else {
                        Swal.fire("Atención!","Obligación no encontrada","warning");
                        this.codObligacion = this.objetoObligacion = this.valorObligacion = this.beneficiario = "";
                    }         
                    
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }    
        },

        selectItem(option, item) {
            switch (option) {
                case "obligacion":
                    this.codObligacion = item.id_orden;
                    this.objetoObligacion = item.conceptorden;
                    this.valorObligacion = item.valor;
                    this.beneficiario = item.tercero + " - " + item.nombre;
                    this.docBeneficiario = item.tercero;
                    this.codRp = item.id_rp;
                    this.vigencia = item.vigencia;
                    this.txtSearchObligacion = "";
                    this.modalObligacion = false;
                    this.arrObligaciones = this.arrObligacionesCopy;
                    break;

                case "banco":
                    this.cuentaBanco = item.cuenta_banco;
                    this.cuentaContable = item.cuenta;
                    this.nombreBanco = item.nombre;
                    this.txtSearchBanco = "";
                    this.modalBanco = false;
                    this.arrBancos = this.arrBancosCopy;
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }
        },

      
        /* Metodos para guardar o actualizar información */
        async save() {
            if (this.codObligacion == "" || this.cuentaBanco == "" || this.fecha == "" || this.valorDevolucion == "" || this.txtDetalle == "") {
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios!","warning");
                return false;
            }

            let valueObligacion = parseFloat(this.valorObligacion);
            let valueDevolucion = parseFloat(this.valorDevolucion);

            if (valueDevolucion > valueObligacion) {
                Swal.fire("Atención!","El valor de devolución no puede ser mayor a el valor de la obligación!","warning");
                return false;
            }

            const formData = new FormData();
            formData.append("action", "save");
            formData.append("fecha", this.fecha);
            formData.append("cod_obligacion", this.codObligacion);
            formData.append("valor_obligacion", this.valorObligacion);
            formData.append("valor_devolucion", this.valorDevolucion);
            formData.append("cuenta_bancaria", this.cuentaBanco);
            formData.append("cuenta_contable", this.cuentaContable);
            formData.append("detalle", this.txtDetalle);
            formData.append("doc_tercero", this.docBeneficiario);

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();

                    if (objData.status) {
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.reload();
                                // window.location.href="trans-registro-automotor-editar"+'?id='+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        async anulaDoc (index, consecutivo, fecha) {
            const formData = new FormData();
            formData.append("action","anular");
            formData.append("id",consecutivo);
            
            if (fecha < this.fechaBloqueo) {
                Swal.fire("Atención!","No se puede anular documento, fecha bloqueada","warning");
                return false;
            }

            Swal.fire({
                title:"¿Estás segur@ de anular el documento?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, anular",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if (objData.status) {
                        Swal.fire("Guardado",objData.msg,"success");
                        app.arrDataSearch[index]["estado"] = "N";
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        /* Formatos para mostrar información */
        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = this.formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },

        formatNumber(number) {
            if (!number) return ""; // Si no hay entrada, retorna vacío
    
            // Elimina caracteres no válidos (excepto números y el punto decimal)
            number = number.replace(/[^0-9.]/g, "");
    
            // Divide la parte entera y decimal
            const [integerPart, decimalPart] = number.split(".");
    
            // Formatear la parte entera con separador de miles
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    
            // Si hay parte decimal, la une; si no, devuelve solo la parte entera
            return decimalPart !== undefined
                ? `${formattedInteger}.${decimalPart.slice(0, 2)}` // Limita a 2 decimales si es necesario
                : formattedInteger;
        },

        viewFormatNumber: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
        },

        formatFecha: function(fecha) {
            // Separar la fecha en componentes
            const parts = fecha.split('-');
            if (parts.length !== 3) {
                throw new Error('Formato de fecha inválido. Use Y-m-d.');
            }
            const year = parts[0];
            const month = parts[1];
            const day = parts[2];
        
            // Retornar la fecha en el formato deseado
            return `${day}/${month}/${year}`;
        },

        nextItem:function(type){
            let id = this.id;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href="teso-visualizarLegalizacionComision"+'?id='+id;
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        /* enviar informacion excel o pdf */
        pdf: function() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLPDF;       
            
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }


            addField("action", "pdf");
            addField("data", JSON.stringify(this.arrVisualizar));
            addField("items", JSON.stringify(this.arrDesagregacion));
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
    computed:{

    }
})
