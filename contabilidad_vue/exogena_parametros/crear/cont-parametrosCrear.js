const URL ='contabilidad_vue/exogena_parametros/crear/cont-parametrosCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            arrFormatos:[],
            arrColumnas:[],
            arrColumnasFijas:[],
            arrColumnasCalculadas:[],
            arrConceptos:[],
            arrConceptosFormato:[],
            selectFormato:0,
            checkColumnaFija:true,
            checkColumnaCalculada:true,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFormatos = objData.formatos;
            this.arrColumnas = objData.columnas;
            this.arrConceptos = objData.conceptos;
            this.arrColumnas.forEach(e => {if(e.tipo==2)e['valor']=0;});
            console.log(objData);
        },
        getColumnas:function(){
            this.arrColumnasFijas = [...this.arrColumnas.filter(e =>e.formato == this.selectFormato && e.tipo == 1)];
            this.arrColumnasCalculadas = [...this.arrColumnas.filter(e => e.formato == this.selectFormato && e.tipo == 2)];
            this.arrConceptosFormato = [...this.arrConceptos.filter(e => e.formato == this.selectFormato)];
            this.arrConceptosFormato.forEach(e=>{
                e['columnas'] = this.arrColumnasCalculadas
                e['selected_col'] = 0
            });
        },
        save:async function(){
            if(this.selectFormato == 0){
                Swal.fire("Error","Debe seleccionar un formato","error");
                return false;
            }
            let arrData = []
            let arrDetalle = [];
            let totalConceptos = this.arrConceptosFormato.length;
            let totalColumnas = this.arrColumnasCalculadas.length;
            for (let i = 0; i < totalConceptos; i++) {
                let concepto = this.arrConceptosFormato[i];
                if(concepto.selected_col == 0){
                    Swal.fire("Error","Ninguna cuenta puede quedar sin columna calculada","error");
                    return false;
                }
                arrDetalle.push({
                    "concepto":concepto.codigo_concepto,
                    "cuenta":concepto.cuenta,
                    "columna":concepto.selected_col
                });
            }
            for (let i = 0; i < totalColumnas; i++) {
                let columna = this.arrColumnasCalculadas[i];
                let detalle = arrDetalle.filter(d=>d.columna == columna.id);
                if(columna.valor <= 0){
                    Swal.fire("Error","Las columnas calculadas debe tener un valor límite","error");
                    return false;
                }
                if(detalle.length == 0){
                    Swal.fire("Error","Ninguna columna calculada puede quedar sin cuentas","error");
                    return false;
                }
                arrData.push({
                    "id":columna.id,
                    "formato":columna.formato,
                    "valor":columna.valor,
                    "detalle":detalle
                });
            }
            const formData = new FormData();
            formData.append("action","save");
            formData.append("data",JSON.stringify(arrData));
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                Swal.fire("Guardado",objData.msg,"success");
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
        },
        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        }
    },
    computed:{

    }
})
