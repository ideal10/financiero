var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalNominasAprobadas:false,
            isModalCuentasBancarias:false,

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
            strLiquidacion:"",

            //Variables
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
            objBanco:{cuenta_banco:"",nombre:""},
            intValorTotal:0,
            intConsecutivo:0,
            intTipoEgreso:1,
            strTransferencia:"",
            isCheckAll:true,
            strFecha:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            //this.getData();
        }
    },
    methods: {
        save:async function(){
            if(this.objNomina.id == "" || this.selectFormaPago == "" || this.objNomina.descripcion == ""){
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
                return false;
            }
            if(this.selectFormaPago != "caja" && this.objBanco.cuenta_banco == ""){
                Swal.fire("Atención!","Debe seleccionar la cuenta bancaria","warning");
                return false;
            }

            let arrData = this.objNomina.detalle.liquidacion.filter(e=>e.selected==1);
            if(arrData.length == 0){
                Swal.fire("Atención!","Debe pagar al menos un tercero","warning");
                return false;
            }
            this.objNomina.detalle.liquidacion = arrData;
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
                    const formData = new FormData();
                    formData.append("banco",JSON.stringify(app.objBanco));
                    formData.append("nomina",JSON.stringify(app.objNomina));
                    formData.append("fecha",app.strFecha);
                    formData.append("forma_pago",app.selectFormaPago);
                    formData.append("medio_pago",app.selectMedioPago);
                    formData.append("numero_transferencia",app.strTransferencia);
                    formData.append("consecutivo",app.intConsecutivo);
                    formData.append("total",app.intValorTotal);
                    formData.append("tipo_egreso",app.intTipoEgreso);
                    //app.isLoading = true;
                    const response = await fetch(base_url+"/TesoEgresoNomina/setEgreso",{method:"POST",body:formData});
                    const objData = await response.json();
                    /*app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/ModuloPlantilla/ver/1';
                            },1500);
                        }else{
                            app.getEdit();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }*/
                }
            });
        },
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tipo",tipoBusqueda);
            formData.append("liquidacion",this.strLiquidacion);
            formData.append("buscar",strBuscar);
            this.isLoading = true;
            const response = await fetch(base_url+"/TesoEgresoNomina/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;
            if(tipoBusqueda == "nominas" && inputBusqueda != ""){
                this.objNomina = this.arrData.length > 0 ? this.arrData[0] : {id:"",descripcion:""};
                this.getTotales();
            }else if(tipoBusqueda == "bancos" && inputBusqueda != ""){
                this.objBanco = this.arrData.length > 0 ? this.arrData[0] : {cuenta_banco:"",nombre:""};
            }
            this.getBotones();
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        selectItem:function ({...data},type=""){
            if(type=="nominas"){
                this.objNomina = data;
                this.isModalNominasAprobadas = false;
                this.getTotales();
            }else if(type=="bancos"){
                this.objBanco = data;
                this.isModalCuentasBancarias = false;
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
        changeAll:function(){
            this.objNomina.detalle.liquidacion.forEach(e => {
                e.selected = this.isCheckAll;
            });
            this.getTotales();
        },
        changeStatus:function(index){
            const data = this.objNomina.detalle.liquidacion[index];
            data.selected = !data.selected;
            this.objNomina.detalle.liquidacion[index] = data;
            const flag = this.objNomina.detalle.liquidacion.every((e)=>e.selected == true);
            this.isCheckAll = flag;
            this.getTotales();
        },
        getTotales:function(){
            this.intValorTotal = 0;
            this.objNomina.detalle.liquidacion.forEach(e => {
                if(e.selected && e.type =='total'){
                    this.intValorTotal += parseFloat(e.total.total_neto);
                }
            });
        },
    },
})
