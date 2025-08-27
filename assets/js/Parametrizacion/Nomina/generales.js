const app = {
    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            //Filtros y paginacion
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],

            //Variables
            errores:[],
            arrConsecutivos:[],
            strBuscar:"",
            intVigencia:new Date().getFullYear()+1,
            intConsecutivo:0,
            intUvt:0,
            intSalario:0,
            intBaseFondo:0,
            intTransporte:0,
            intAlimentacion:0,
            intBaseTransporte:0,
            intBaseAlimentacion:0,
            intTipoTercero:1,
            objArl:{codigo:"",nombre:"",cedulanit:""},
            objIcbf:{codigo:"",nombre:"",cedulanit:""},
            objSena:{codigo:"",nombre:"",cedulanit:""},
            objInst:{codigo:"",nombre:"",cedulanit:""},
            objCcf:{codigo:"",nombre:"",cedulanit:""},
            objEsap:{codigo:"",nombre:"",cedulanit:""},
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            //this.getData();
        }
    },
    methods: {
        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Generales/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            if(tipoBusqueda == "terceros" && inputBusqueda != ""){
                if(this.arrData.length > 0){
                    let data = this.arrData[0];
                    data.codigo = data.cedulanit;
                    if(this.intTipoTercero==1){
                        this.objArl = data;
                    }else if(this.intTipoTercero==2){
                        this.objIcbf = data;
                    }else if(this.intTipoTercero==3){
                        this.objSena = data;
                    }else if(this.intTipoTercero==4){
                        this.objInst = data;
                    }else if(this.intTipoTercero==5){
                        this.objCcf = data;
                    }else if(this.intTipoTercero==6){
                        this.objEsap = data;
                    }
                }else{this.objTercero = {nombre:"",codigo:""}}
            }
            this.getBotones();
        },
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Generales/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.intVigencia=objData.data.vigencia;
                this.intConsecutivo=objData.data.id;
                this.intUvt=objData.data.uvt;
                this.intSalario=objData.data.salario;
                this.intBaseFondo=objData.data.bfsol;
                this.intBaseTransporte=objData.data.btransporte;
                this.intBaseAlimentacion=objData.data.balimentacion;
                this.intTransporte=objData.data.transporte;
                this.intAlimentacion =objData.data.alimentacion;
                this.objArl= {codigo:objData.data.indiceinca,nombre:objData.data.nombre_arl,cedulanit:objData.data.indiceinca,};
                this.objIcbf= {codigo:objData.data.icbf,nombre:objData.data.nombre_icbf,cedulanit:objData.data.icbf};
                this.objSena= {codigo:objData.data.sena,nombre:objData.data.nombre_sena,cedulanit:objData.data.sena};
                this.objInst= {codigo:objData.data.iti,nombre:objData.data.nombre_ins,cedulanit:objData.data.iti};
                this.objCcf= {codigo:objData.data.cajas,nombre:objData.data.nombre_ccf,cedulanit:objData.data.cajas};
                this.objEsap= {codigo:objData.data.esap,nombre:objData.data.nombre_esap,cedulanit:objData.data.esap};
            }else{
                window.location.href=base_url+'/parametrizacion/nomina/generales/ver/'+objData.consecutivo;
            }
        },
        save: async function(){
            const vue = this;
            const formData = new FormData();
            formData.append("consecutivo",this.intConsecutivo);
            formData.append("vigencia",parseInt(this.intVigencia));
            formData.append("uvt",parseInt(this.intUvt));
            formData.append("salario",parseFloat(this.intSalario));
            formData.append("base_fondo",parseFloat(this.intBaseFondo));
            formData.append("base_transporte",parseFloat(this.intBaseTransporte));
            formData.append("base_alimentacion",parseFloat(this.intBaseAlimentacion));
            formData.append("alimentacion",parseFloat(this.intAlimentacion));
            formData.append("transporte",parseFloat(this.intTransporte));
            formData.append("arl",this.objArl.cedulanit);
            formData.append("icbf",this.objIcbf.cedulanit);
            formData.append("sena",this.objSena.cedulanit);
            formData.append("inst",this.objInst.cedulanit);
            formData.append("ccf",this.objCcf.cedulanit);
            formData.append("esap",this.objEsap.cedulanit);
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
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Generales/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vue.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/nomina/generales/ver/'+objData.id;
                            },1500);
                        }else{
                            vue.getEdit();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                        vue.errores = objData.errores;
                    }
                }
            });
            
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        selectItem:function ({...data},type=""){
            if(type =="tercero"){
                data.codigo = data.cedulanit;
                if(this.intTipoTercero==1){
                    this.objArl = data;
                }else if(this.intTipoTercero==2){
                    this.objIcbf = data;
                }else if(this.intTipoTercero==3){
                    this.objSena = data;
                }else if(this.intTipoTercero==4){
                    this.objInst = data;
                }else if(this.intTipoTercero==5){
                    this.objCcf = data;
                }else if(this.intTipoTercero==6){
                    this.objEsap = data;
                }
                this.isModalTercero = false;
            }
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(".");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },
        view:function(id){
            window.location.href=base_url+'/parametrizacion/nomina/generales/ver/'+id
        },
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/parametrizacion/nomina/generales/ver/'+id;
        },
    },
    computed:{
        formatSalario: {
            get() {
                return this.formatMoney(this.intSalario);
            },
            set(val) {
                const cleaned = val.replace(/[^0-9.]/g, "");
                const parsed = parseFloat(cleaned);
                this.intSalario = isNaN(parsed) ? 0 : parsed;
            }
        },
        formatBaseFondo: {
            get() {
                return this.formatMoney(this.intBaseFondo);
            },
            set(val) {
                const cleaned = val.replace(/[^0-9.]/g, "");
                const parsed = parseFloat(cleaned);
                this.intBaseFondo = isNaN(parsed) ? 0 : parsed;
            }
        },
        formatTransporte: {
            get() {
                return this.formatMoney(this.intTransporte);
            },
            set(val) {
                const cleaned = val.replace(/[^0-9.]/g, "");
                const parsed = parseFloat(cleaned);
                this.intTransporte = isNaN(parsed) ? 0 : parsed;
            }
        },
        formatAlimentacion: {
            get() {
                return this.formatMoney(this.intAlimentacion);
            },
            set(val) {
                const cleaned = val.replace(/[^0-9.]/g, "");
                const parsed = parseFloat(cleaned);
                this.intAlimentacion = isNaN(parsed) ? 0 : parsed;
            }
        },
        formatBaseTransporte: {
            get() {
                return this.formatMoney(this.intBaseTransporte);
            },
            set(val) {
                const cleaned = val.replace(/[^0-9.]/g, "");
                const parsed = parseFloat(cleaned);
                this.intBaseTransporte = isNaN(parsed) ? 0 : parsed;
            }
        },
        formatBaseAlimentacion: {
            get() {
                return this.formatMoney(this.intBaseAlimentacion);
            },
            set(val) {
                const cleaned = val.replace(/[^0-9.]/g, "");
                const parsed = parseFloat(cleaned);
                this.intBaseAlimentacion = isNaN(parsed) ? 0 : parsed;
            }
        }

    }

}
Vue.createApp(app).mount("#myapp");
