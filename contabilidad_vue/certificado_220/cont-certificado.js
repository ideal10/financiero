const URL ='contabilidad_vue/certificado_220/cont-certificado.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            isTable:false,
            txtResults:0,
            txtVigencia:0,
            txtFechaAct:new Date().toISOString().slice(0, 10),
            txtSearch:"",
            arrExogenas:[],
            arrTerceros:[],
            arrTercerosCopy:[],
            arrCamposEmpleado:[],
            objTercero:{documento:"",nombre:""},
            objRetenedor:{razonsocial:""},
            selectExogena:0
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
            this.arrExogenas = objData.exogenas;
            this.objRetenedor = objData.retenedor;
            this.isLoading = false;
            console.log(objData);
        },
        getTerceros:function(){
            this.arrTerceros = this.arrExogenas.filter(e => e.id_ex == this.selectConcepto)[0].terceros;
            this.arrTercerosCopy = [...this.arrTerceros];
            this.txtVigencia = [...this.arrExogenas.filter(e=>e.id == this.selectExogena)][0].vigencia;
            this.txtResults = this.arrTercerosCopy.length;
        },
        selectItem:function({...item}){
            this.arrCamposEmpleado = [];
            this.objTercero = item;
            this.isModal = false;
            this.isTable = true;
            const renglon = this.objTercero.renglon_aporte+1;
            const aumentoRenglon = 8;
            const arrNombres = ["Arrendamientos","Honorarios, comisiones y servicios",
            "Intereses y rendimientos financieros","Enajenación de activos fijos","Loterías, rifas, apuestas y similares","Otros"];

            for (let i = 0; i < 8; i++) {
                this.arrCamposEmpleado.push({
                    nombre:arrNombres[i],
                    renglon1:renglon+i,
                    renglon2:(renglon+i)+aumentoRenglon
                })
            }
            this.arrCamposEmpleado[7].renglon1 = "";
            this.arrCamposEmpleado[7].nombre = "Total retenciones año gravable 2022 "+"(Sume " +this.objTercero.renglon_aporte+" + "+
            this.arrCamposEmpleado[6].renglon2+")";
            this.arrCamposEmpleado[6].nombre =  "Totales (Valor recibido: Sume "+this.arrCamposEmpleado[0].renglon1+" a "+
            this.arrCamposEmpleado[5].renglon1+"),"+"(Valor retenido: "+"Sume "+this.arrCamposEmpleado[0].renglon2+" a "+
            this.arrCamposEmpleado[5].renglon2+")";
        },
        search:function(type=""){
            let search = this.txtSearch.toLowerCase();
            if(type=="modal_tercero"){
                this.arrTercerosCopy = [...this.arrTerceros.filter(e=>e.nombre.toLowerCase().includes(search)
                    || e.documento.toLowerCase().includes(search))];
                this.txtResults = this.arrTercerosCopy.length;
            }else{
                let arr = [...this.arrTerceros.filter(e=>e.documento.toLowerCase() == this.objTercero.documento)];
                this.objTercero = arr.length > 0 ? arr[0] : {"documento":"","nombre":"No existe"};
                this.isModal = false;
                this.isTable = false;
            }
        },
        printPDF:function(){
            if(this.objTercero.documento == "" || this.selectExogena == 0){
                Swal.fire("Error","Todos los campos con (*) son obligatorios","error");
                return false;
            }
            const screenWidth = window.screen.width;
            const screenHeight = window.screen.height;
            const printContents = this.$refs.printSection.innerHTML;
            const printWindow = window.open('', '_blank', `height=${screenHeight},width=${screenWidth}`);

            document.querySelector("html").style.backgroundColor="#fff";
            document.querySelector("body").style.backgroundColor="#fff";

            // Escribir el contenido inicial del documento de impresión
            const title = "Formulario_220_"+this.txtVigencia;
            printWindow.document.write('<html><head><title>'+title+'</title>');

            // Copiar todos los estilos del documento principal
            const styles = document.querySelectorAll('style, link[rel="stylesheet"]');
            styles.forEach(style => {
                if(style.getAttribute("href")){
                    const styleRute = style.getAttribute("href");
                    const flag = styleRute.includes("style.css");
                    if(flag){
                        printWindow.document.write(style.outerHTML);
                    }
                }else{
                    printWindow.document.write(style.outerHTML);
                }
            });

            printWindow.document.write('<style>');
            printWindow.document.write('body { font-family: Arial, sans-serif;}');
            printWindow.document.write('table { font-family: Arial, sans-serif; font-size: 8pt; }');
            // Puedes agregar más estilos aquí según tus necesidades
            printWindow.document.write('</style>');
            printWindow.document.write('</head><body>');
            printWindow.document.write(printContents);
            printWindow.document.write('</body></html>');
            printWindow.document.close();

            // Esperar a que el contenido esté completamente cargado antes de imprimir
            printWindow.onload = function () {
                printWindow.print();
                printWindow.close();
            };
        },
        printPDF2:function(){
            var element = document.getElementById('printSection');
            var opt = {
                margin:       1,
                filename:     'myfile.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
              };

              // New Promise-based usage:
              html2pdf().set(opt).from(element).save();

              // Old monolithic-style usage:
              html2pdf(element, opt);
            /*if(this.objTercero.documento == "" || this.selectExogena == 0){
                Swal.fire("Error","Todos los campos con (*) son obligatorios","error");
                return false;
            }
            const data = {
                vigencia:this.txtVigencia,
                retenedor:this.objRetenedor,
                tercero:this.objTercero,
                empleado:this.arrCamposEmpleado
            }
            window.open('cont-certificadoIngresosRet220Pdf?data='
            +JSON.stringify(data),"_blank");*/

        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
    computed:{

    }
})
