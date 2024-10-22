const URL ='tesoreria/ingresos/controllers/IngresoInternoController.php';
const URLEXPORT ='tesoreria/ingresos/controllers/IngresoInternoExportController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalCuenta:false,
            isModal:false,
            isModalReversar:false,
            txtSearchReversar:"",
            txtSearchLiquidacion:"",
            txtSearchCuenta:"",
            txtResultadosliquidacion:0,
            txtResultadosCuenta:0,
            txtResultadosReversar:0,
            txtTotal:0,
            txtConcepto:"",
            objTercero:{nombre:"",codigo:""},
            objLiquidacion:{nombre:"",codigo:""},
            objCuenta:{cuenta_banco:"",codigo:""},
            objRecibo:{id_recibos:"",valor:""},
            arrCuentasCopy:[],
            arrCuentas:[],
            arrLiquidacion:[],
            arrLiquidacionCopy:[],
            arrIngresosReversar:[],
            arrIngresosReversarCopy:[],
            arrData:[],
            arrSearchData:[],
            txtFecha:new Date().toISOString().split("T")[0],
            txtFechaRev:new Date().toISOString().split("T")[0],
            txtFechaInicial:new Date(new Date().setDate(1)).toISOString().split("T")[0],
            txtFechaFinal:new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0).toISOString().split("T")[0],
            txtConceptoRev:"",
            txtConsecutivo: 0,
            txtStatus:"S",
            txtTotal:0,
            arrExportData:[],
            selectRecaudo:"banco",
            selectMovimiento:"101"
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 1){
            this.getData();
        }else if(intPageVal == 2){
            this.getEdit();
        }else{
            this.getSearch();
        }
    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLiquidacion = objData.liquidaciones;
            this.arrCuentas = objData.cuentas;
            this.arrLiquidacionCopy = objData.liquidaciones;
            this.arrCuentasCopy = objData.cuentas;
            this.arrIngresosReversar = objData.ingresos_reversar;
            this.arrIngresosReversarCopy = objData.ingresos_reversar;
            this.txtResultadosReversar = this.arrLiquidacionCopy.length;
            this.txtResultadosCuenta = this.arrCuentasCopy.length;
            this.txtResultadosliquidacion = this.arrLiquidacionCopy.length;
        },
        getEdit:async function(){
            const codigo = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            console.log(objData);
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.txtConsecutivo = objData.data.id_recaudo;
                this.objTercero = {codigo:objData.data.tercero,nombre:objData.data.nombre_tercero};
                this.txtFecha = objData.data.fecha;
                this.txtConcepto = objData.data.concepto;
                this.txtStatus = objData.data.estado;
                this.arrExportData = objData.data;
                const arrDet = objData.data.det;
                arrDet.forEach(e => {
                    this.arrData.push({
                        ingreso:{codigo:e.codigo_ingreso,nombre:e.nombre_ingreso},
                        fuente:{codigo:e.codigo_fuente,nombre:e.nombre_fuente},
                        centro:{codigo:e.codigo_cc,nombre:e.nombre_centro},
                        valor:e.valor
                    });
                });
                this.getTotal();

            }else{
                window.location.href='teso-ingresosLiquidacionIngresosEditar?id='+objData.consecutivo;
            }
        },
        getSearch:async function(){
            const formData = new FormData();
            formData.append("action","gen");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("search",this.txtSearch);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrSearchData = objData;
            this.txtResultados = this.arrSearchData.length;
            this.isLoading = false;
        },
        editItem:function(id){
            window.location.href='teso-ingresosLiquidacionIngresosEditar.php?id='+id;
        },
        search:function(type=""){
            let search = "";
            if(type == "modal_liquidacion")search = this.txtSearchLiquidacion.toLowerCase();
            if(type == "modal_cuenta")search = this.txtSearchCuenta.toLowerCase();
            if(type == "modal_recibo")search = this.txtSearchReversar.toLowerCase();
            if(type=="cod_liquidacion")search = this.objLiquidacion.codigo;
            if(type=="cod_cuenta")search = this.objCuenta.cuenta_banco;
            if(type=="cod_recibo")search = this.objRecibo.id_recibos;

            if(type=="modal_liquidacion"){
                this.arrLiquidacionCopy = [...this.arrLiquidacion.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search)
                    || e.concepto.toLowerCase().includes(search))];
                this.txtResultadosliquidacion = this.arrLiquidacionCopy.length;
            }else if(type=="modal_cuenta"){
                this.arrCuentasCopy = [...this.arrCuentas.filter(e=>e.cuenta_banco.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosCuenta = this.arrCuentasCopy.length;
            }else if(type=="modal_recibo"){
                this.arrIngresosReversarCopy = [...this.arrIngresosReversar.filter(e=>e.id_recibos.toLowerCase().includes(search))];
                this.txtResultadosReversar = this.arrIngresosReversarCopy.length;
            }else if(type=="cod_liquidacion"){
                const data = [...this.arrLiquidacionCopy.filter(e=>e.codigo == search)];
                this.objLiquidacion = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
            }else if(type=="cod_cuenta"){
                const data = [...this.arrCuentas.filter(e=>e.cuenta_banco == search)];
                this.objCuenta = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {cuenta_banco:"",nombre:""};
            }else if(type=="cod_recibo"){
                const data = [...this.arrIngresosReversar.filter(e=>e.id_recibos == search)];
                this.objRecibo = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {id_recibos:"",valor:""};
            }
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        selectItem:function ({...data},type=""){
            if(type =="modal_liquidacion"){
                this.objLiquidacion = data;
                this.isModal = false;
            }else if(type =="modal_cuenta"){
                this.objCuenta = data;
                this.isModalCuenta = false;
            }else if(type =="modal_recibo"){
                this.objRecibo = data;
                this.isModalReversar = false;
            }
        },
        save:async function(){
            if(this.selectMovimiento == "101"){
                if(this.selectRecaudo ==  0){
                    Swal.fire("Atención!","Debe seleccionar el método de recaudo","warning");
                    return false;
                }
                if(this.objLiquidacion.codigo == ""){
                    Swal.fire("Atención!","Debe seleccionar la liquidacion","warning");
                    return false;
                }
                if(this.selectRecaudo == "banco" && this.objCuenta.nombre ==""){
                    Swal.fire("Atención!","Debe seleccionar la cuenta bancaria","warning");
                    return false;
                }
            }else{
                if(this.objRecibo.id_recibos ==""){
                    Swal.fire("Atención!","Debe elegir el ingreso a reversar","warning");
                    return false;
                }
                if(this.txtConceptoRev ==""){
                    Swal.fire("Atención!","La descripción no puede estar vacio","warning");
                    return false;
                }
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
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(app.objLiquidacion));
                    formData.append("id_rev",app.objRecibo.id_recibos);
                    formData.append("mov",app.selectMovimiento);
                    formData.append("concepto_rev",app.txtConceptoRev);
                    formData.append("tipo",app.selectRecaudo);
                    formData.append("cuenta",JSON.stringify(app.objCuenta));
                    formData.append("fecha",app.txtFecha);
                    formData.append("fecha_rev",app.txtFechaRev);
                    formData.append("action","save");
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            /*setTimeout(function(){
                                window.location.href='teso-ingresosLiquidacionIngresosEditar?id='+objData.id;
                            },1500);*/
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        add:function(){
            if(this.txtValor <= 0 || this.txtValor ==""){
                Swal.fire("Atención!","Debe agregar un valor mayor a cero.","warning");
                return false;
            }
            if(this.objIngreso.codigo == ""){
                Swal.fire("Atención!","Debe asignar el código de ingreso","warning");
                return false;
            }
            if(app.arrFuentes.length > 0 && app.objFuente.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar la fuente","warning");
                return false;
            }
            if(app.arrData.length>0){
                let flag = true;
                for (let i = 0; i < app.arrData.length; i++) {
                    const e = app.arrData[i];
                    if(e.fuente.codigo != "" && e.fuente.codigo == app.objFuente.codigo &&
                        e.ingreso.codigo == app.objIngreso.codigo && e.centro.codigo == app.selectCentro
                    ){
                        flag = false;
                        break;
                    }
                    if(e.fuente.codigo == "" && e.ingreso.codigo == app.objIngreso.codigo && e.centro.codigo == app.selectCentro){
                        flag = false;
                        break;
                    }
                }
                if(flag){
                    this.arrData.push({
                        ingreso:JSON.parse(JSON.stringify(app.objIngreso)),
                        fuente:JSON.parse(JSON.stringify(this.objFuente)),
                        centro:app.arrCentros.filter(e=>e.codigo == app.selectCentro)[0],
                        valor:app.txtValor
                    })
                }else{
                    Swal.fire("Atención!","Este detalle ya fue agregado, pruebe con otro.","warning");
                    return false;
                }
            }else{
                this.arrData.push({
                    ingreso:JSON.parse(JSON.stringify(this.objIngreso)),
                    fuente:JSON.parse(JSON.stringify(this.objFuente)),
                    centro:app.arrCentros.filter(e=>e.codigo == app.selectCentro)[0],
                    valor:app.txtValor
                })
            }
            this.getTotal();
        },
        del:function(index){
            this.arrData.splice(index,1);
            this.getTotal();
        },
        exportData:function(){
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=URLEXPORT;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("action","pdf");
            addField("data",JSON.stringify(this.arrExportData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        nextItem:function(type){
            let vueContext = this;
            let id = this.txtConsecutivo
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && vueContext.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && vueContext.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href='teso-ingresosLiquidacionIngresosEditar?id='+id;
        },
    },
})
