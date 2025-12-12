const URL ='presupuesto_ccpet/reportes/controllers/ConsolidadoRpController.php';
const URLEXPORT ='presupuesto_ccpet/reportes/controllers/ConsolidadoRpExportController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            txtFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            txtFechaFinal:new Date().toISOString().split("T")[0],
            selectDependencia:"",
            selectTipo:"",
            selectArea:"",
            selectVigencia:"",
            selectFiltroSaldo:"",
            selectFiltroPagar:"",
            arrDependencias:[],
            arrAreas:[],
            arrTipos:[],
            arrInfo:[],
            arrTotal:[],
            arrVigencias:[
                {id:"",nombre:"Todas"},
                {id:1,nombre:"1 - Vigencia actual"},
                {id:2,nombre:"2 - Reservas"},
                {id:3,nombre:"3 - Cuentas por pagar"},
                {id:4,nombre:"4 - Vigencias futuras - vigencia actual"},
                {id:5,nombre:"5 - Vigencias futuras - reservas"},
                {id:6,nombre:"6 - Vigencias futuras - cuentas por pagar"},
            ]
        }
    },
    mounted(){
        this.getData();
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrAreas = objData.areas;
            this.arrTipos = objData.tipos;
        },
        genData:async function(){
            const formData = new FormData();
            formData.append("action","gen");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("area",this.selectArea);
            formData.append("dependencia",this.selectDependencia);
            formData.append("tipo",this.selectTipo);
            formData.append("vigencia",this.selectVigencia);
            formData.append("filtro_saldo",this.selectFiltroSaldo);
            formData.append("filtro_pagar",this.selectFiltroPagar);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrInfo = objData.datos;
            this.arrTotal = objData.totales;
        },
        exportData:function(type=""){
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
            addField("action",type != "" ? "inv" : "excel");
            addField("fecha_inicial",this.txtFechaInicial);
            addField("fecha_final",this.txtFechaFinal);
            addField("area",JSON.stringify(app.arrAreas.filter(function(e){return e.codigo == app.selectArea})[0]));
            addField("dependencia",JSON.stringify(app.arrDependencias.filter(function(e){return e.codigo == app.selectDependencia})[0]));
            addField("vigencia",this.selectVigencia == "" ? "" : this.arrVigencias[this.selectVigencia].nombre);
            addField("tipo",JSON.stringify(app.arrTipos.filter(function(e){return e.codigo == app.selectTipo})[0]));
            addField("data",JSON.stringify(this.arrInfo));
            addField("total",JSON.stringify(this.arrTotal));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
