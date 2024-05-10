const URL ='contabilidad_vue/exogena_parametros/editar/cont-parametrosEditar.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            arrFormatos:[],
            arrFormato:[],
            arrFormatoDetalle:[],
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
            let codigo = new URLSearchParams(window.location.search).get('id');
            let vueContext = this;
            const formData = new FormData();
            formData.append("action","get");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFormatos = objData.formatos;
            this.arrFormato = objData.cabecera;
            this.arrFormatoDetalle = objData.detalle;
            this.arrColumnas = objData.columnas;
            this.arrConceptos = objData.conceptos;
            this.arrColumnas.forEach(e => {if(e.tipo==2)e['valor']=0;});

            this.selectFormato = this.arrFormato[0].formato;
            this.getColumnas();

            //Asigno el valor guardado en cada columna calculada
            for (let i = 0; i < vueContext.arrFormato.length; i++) {
                for (let j = 0; j < vueContext.arrColumnasCalculadas.length; j++) {
                    if(this.arrColumnasCalculadas[j].id == this.arrFormato[i].columna){
                        this.arrColumnasCalculadas[j].valor = this.arrFormato[i].valor;
                    }

                }
            }
            this.arrConceptosFormato.forEach(e=>{e['selected_col'] = 0
                e['columnas'] = this.arrColumnasCalculadas

            });
            //Asigno las columnas calculadas a cada cuenta
            for (let i = 0; i < vueContext.arrConceptosFormato.length; i++) {
                this.arrConceptosFormato[i]['selected_col'] = this.arrFormatoDetalle[i]['columna_id'];
            }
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
                    "columna":concepto.selected_col,
                    "tipo":concepto.tipo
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
            }
            let obj = {
                "cabecera":this.arrColumnasCalculadas,
                "detalle":arrDetalle
            }
            const formData = new FormData();
            formData.append("action","save");
            formData.append("data",JSON.stringify(obj));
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
