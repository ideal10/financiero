const URL ='tesoreria/ingresos/controllers/LiquidacionIngresoController.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            isModalIngreso:false,
            txtSearchTercero:"",
            txtSearchIngreso:"",
            txtResultadosTercero:0,
            txtResultadosIngreso:0,
            txtValor:0,
            txtConcepto:"",
            selectCentro:"",
            selectCausacion:1,
            objTercero:{nombre:"",codigo:""},
            objIngreso:{nombre:"",codigo:""},
            arrCentros:[],
            arrIngresos:[],
            arrIngresosCopy:[],
            arrTerceros:[],
            arrTercerosCopy:[],
            arrData:[],
            txtFecha:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrTerceros = objData.terceros;
            this.arrTercerosCopy = objData.terceros;
            this.arrIngresos = objData.ingresos;
            this.arrIngresosCopy = objData.ingresos;
            this.arrCentros = objData.centros;
            this.selectCentro = this.arrCentros[0].codigo;
            this.txtResultadosTercero = this.arrTercerosCopy.length;
            this.txtResultadosIngreso = this.arrIngresosCopy.length;
        },
        search:function(type=""){
            let search = "";
            if(type == "modal_tercero")search = this.txtSearchTercero.toLowerCase();
            if(type == "modal_ingreso")search = this.txtSearchIngreso.toLowerCase();
            if(type=="cod_tercero")search = this.objTercero.codigo;
            if(type=="cod_ingreso")search = this.objIngreso.codigo;

            if(type=="modal_tercero"){
                this.arrTercerosCopy = [...this.arrTerceros.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosTercero = this.arrTercerosCopy.length;
            }else if(type=="modal_tercero"){
                this.arrIngresosCopy = [...this.arrIngresos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosTercero = this.arrIngresosCopy.length;
            }else if(type=="cod_tercero"){
                const data = [...this.arrTerceros.filter(e=>e.codigo == search)];
                this.objTercero = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
            }else if(type=="cod_ingreso"){
                const data = [...this.arrIngresos.filter(e=>e.codigo == search)];
                this.objIngreso = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
                if(!this.objIngreso.is_status){
                    this.objIngreso = {codigo:"",nombre:""}
                    Swal.fire("Atención!","Este código no está parametrizado, pruebe con otro.","warning");
                }
            }
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        selectItem:function ({...data},type="tercero"){
            if(type =="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }else if(type =="ingreso"){
                if(!data.is_status){
                    Swal.fire("Atención!","Este código no está parametrizado, pruebe con otro.","warning");
                    return false;
                }
                this.objIngreso = data;
                this.isModalIngreso = false;
            }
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
            if(app.arrData.length>0){
                let flag = true;
                for (let i = 0; i < app.arrData.length; i++) {
                    const e = app.arrData[i];
                    if(e.ingreso.codigo == app.objIngreso.codigo && e.centro.codigo == app.selectCentro){
                        flag = false;
                        break;
                    }
                }
                if(flag){
                    this.arrData.push({
                        ingreso:JSON.parse(JSON.stringify(app.objIngreso)),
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
                    centro:app.arrCentros.filter(e=>e.codigo == app.selectCentro)[0],
                    valor:app.txtValor
                })
            }
        }
    },
})
