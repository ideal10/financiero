const app = ({
    data() {
        return {
            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            arrCuentasBancarias: [
                { "nombre": "banco de bogota", "cuenta_bancaria": 350033262 },
                { "nombre": "banco agrario", "cuenta_bancaria": 1111111 },
                { "nombre": "bancolombia", "cuenta_bancaria": 2222222 }
            ],
            objCuentasBancarias:{cuenta_banco:"",codigo:""},
            objConsignaciones:{nombre:"",codigo:""},
            selectCentroCosto:"01-A",
            txtValor:'',
            txtValorSinFormato:'',
            detalles:[],
            txtNoConsignacion:'',
            txtConcepto:'',
            txtTotal:0,

        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {

        } else if (intPageVal == 2) {

        } else {
            this.iterar()
        }
    },
    methods: {
        iterar: function () {
           
        },
        add:function(){

            if(this.txtValorSinFormato <= 0 || this.txtValorSinFormato ==""){
                Swal.fire("Atención!","Debe agregar un valor mayor a cero.","warning");
                return false;
            }
            
            this.detalles.push({
                cc:this.selectCentroCosto,
                consignacion:this.txtNoConsignacion,
                cuentabancaria:this.objCuentasBancarias.cuenta_banco,
                banco:'-',
                valor:this.txtValor,
            })
           
            this.txtNoConsignacion = ''
            this.txtValor = ''
            this.txtValorSinFormato = ''
        },

    },
    computed: {
        mostrarFecha: function () {
            return this.strFecha;
        },
    }
})
const App = Vue.createApp(app);
App.mount("#myapp");