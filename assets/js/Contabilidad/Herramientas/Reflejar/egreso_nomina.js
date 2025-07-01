var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalNominasAprobadas:false,
            isModalCuentasBancarias:false,
            isModalTercero:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],

            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            strBuscar:"",
            strCodigo:"",
            strEstado:"",
            strLiquidacion:"",
            strTercero:"",
            
            //Variables
            arrConsecutivos:[],
            intConsecutivo:0,
            selectFormaPago:"transferencia",
            selectMedioPago:"CSF",
            objNomina:{
                id:"",
                descripcion:"",
                detalle:{
                    liquidacion:[],
                    neto:[],
                }
            },
            objEgreso:{
                id_orden:"",
                cuentabanco:"",
                nombre_banco:"",
                concepto:"",
                valortotal:"",
                medio_pago:"",
                detalle:[],
            },
            objBanco:{cuenta_banco:"",nombre:""},
            objTercero:{cedulanit:"",nombre:""},
            intValorTotal:0,
            intTipoEgreso:1,
            strTransferencia:"",
            strFecha:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getDatos();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }
    },
    methods: {
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tercero",this.strTercero);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);
            formData.append("estado",this.strEstado);
            formData.append("liquidacion",this.strLiquidacion);
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;
            this.getBotones();
        },
        getDatos:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.objEgreso = objData.data;
                this.strFecha = this.objEgreso.fecha;
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = this.objEgreso.id_egreso;
                this.strTransferencia = this.objEgreso.cheque;
                this.selectFormaPago = this.objEgreso.pago;
                this.selectMedioPago = this.objEgreso.medio_pago;
            }else{
                window.location.href=`${base_url}/contabilidad/herramientas/reflejar/egreso-nomina/ver/${objData.consecutivo}`;
            }
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },
        reflejar:function(id=""){
            Swal.fire({
                title:"¿Estás seguro de reflejar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id",id);
                    formData.append("masivo",id != "" ? 0 : 1)
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/reflejar",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            console
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=`${base_url}/contabilidad/herramientas/reflejar/egreso-nomina/ver/${id}`;
        },
    },
})
