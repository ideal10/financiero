/*
const DIR_ORIGIN = window.location.origin + '/';
const DIR_PATHNAME = window.location.pathname.split("/", 2)[1] + '/';
const DIR_FULL = DIR_ORIGIN + '/' + DIR_PATHNAME; */

/* const URL = 'presupuesto_ccpet/AuxiliarGastos/ccp-auxiliarporcomprobantedata.php';
const URL = `presupuesto_ccpet/contrato/ccp-buscarContratos.php?action=buscarContratos`; */

const URLEXPORT = 'presupuesto_ccpet/contrato/ccpet-reporteContratosExcel.php';

const app = Vue.createApp({

    data() {
      return {
        detalles: [],
        fuentes: [],
        numContrato: '',
        loading: false,
        checked: '',
      }
    },

    mounted() {
        this.loading = false;
        document.getElementById("myapp").style.display="block";

        let today = new Date();

        // `getDate()` devuelve el día del mes (del 1 al 31)
        let day = today.getDate();

        // `getMonth()` devuelve el mes (de 0 a 11)
        let month = today.getMonth() + 1;


        // `getFullYear()` devuelve el año completo
        let year = today.getFullYear();

        document.getElementById('fc_1198971545').value = '01'+'/'+'01'+'/'+year;

        // muestra la fecha de hoy en formato `MM/DD/YYYY`

        let dayFormat = day.toString().padStart(2, '0');
        let monthFormat = month.toString().padStart(2, '0');

        document.getElementById('fc_1198971546').value = `${dayFormat}/${monthFormat}/${year}`;
    },

    computed: {
      existeInformacion(){
        const det = JSON.parse(JSON.stringify(this.detalles));
        return det.length > 0 ? true : false
      },

    },

    methods: {

        downloadExl() {
            let fechaInicial = document.getElementById('fc_1198971545').value;
            let fechaFinal = document.getElementById('fc_1198971546').value;

            if(this.numContrato != '' || (fechaInicial && fechaFinal)){
                if(fechaInicial && fechaFinal){
                    let arrFechaInicial = fechaInicial.split("/");
                    fechaInicial = `${arrFechaInicial[2]}-${arrFechaInicial[1]}-${arrFechaInicial[0]}`;
                    let arrFechaFinal = fechaFinal.split("/");
                    fechaFinal = `${arrFechaFinal[2]}-${arrFechaFinal[1]}-${arrFechaFinal[0]}`;
                }else{
                    fechaInicial = '';
                    fechaFinal = '';
                }
            }
            window.open("ccp-buscarContratosExcel.php?fechaInicial="+fechaInicial+"&fechaFinal="+fechaFinal+"&numContrato="+this.numContrato);
        },

        s2ab(s) {
            if (typeof ArrayBuffer !== 'undefind') {
                var buf = new ArrayBuffer(s.length);
                var view = new Uint8Array(buf);
                for (var i = 0; i != s.length; ++i) view[i] = s.charCodeAt(i) & 0xFF;
                return buf;
            } else {
                var buf = new Array(s.length);
                for (var i = 0; i != s.length; ++i) buf[i] = s.charCodeAt(i) & 0xFF;
                return buf;
            }
        },

      async buscarContratos() {

        let fechaInicial = document.getElementById('fc_1198971545').value;
        let fechaFinal = document.getElementById('fc_1198971546').value;

        if(this.numContrato != '' || (fechaInicial && fechaFinal)){

          if(fechaInicial && fechaFinal){
            let arrFechaInicial = fechaInicial.split("/");
            fechaInicial = `${arrFechaInicial[2]}-${arrFechaInicial[1]}-${arrFechaInicial[0]}`;
            let arrFechaFinal = fechaFinal.split("/");
            fechaFinal = `${arrFechaFinal[2]}-${arrFechaFinal[1]}-${arrFechaFinal[0]}`;
          }else{
            fechaInicial = '';
            fechaFinal = '';
          }

          let formData = new FormData();
          formData.append("fechaInicial", fechaInicial);
          formData.append("fechaFinal", fechaFinal);
          formData.append("numContrato", this.numContrato);


          const URL = `presupuesto_ccpet/contrato/ccpet-reporteContratos.php?action=buscarContratos`;

          this.loading =  true;

          await axios.post(URL, formData)
            .then((response) => {
              console.log(response.data);
              this.detalles = response.data.contratos;

            }).finally(() => {
                this.loading =  false;
            });

        }else{

          Swal.fire(
              'Falta informaci&oacute;n para generar reporte.',
              'Verifique que el n&uacute;mero de contrato o la fecha inicial y final tengan informaci&oacute;n para realizar la busqueda.',
              'warning'
          );

        }

      },

      toFormData(obj){
        var form_data = new FormData();
        for(var key in obj){
            form_data.append(key, obj[key]);
        }
        return form_data;
      },

      formatonumero: function(valor){
        return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
      },

      reiniciarVariable(){
        this.detalles = [];
      },

      exportData:function(type=1){
            if(this.detalles.length == 0){
                Swal.fire("Atención!", "No puede exportar sin datos","warning")
                return false

            }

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
            addField("action", (type == 1) ? "pdf" : (type == 2) ? "excel" : "pdfBuscar");
            addField("data",JSON.stringify(this.detalles));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

    }
})

app.mount('#myapp')
