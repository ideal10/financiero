/**
    * Formatea un valor numérico a formato de moneda (USD).
    * @param {string|number} valor - Valor a formatear.
    * @returns {string} Valor formateado con símbolo $ y separadores de miles.
*/
export function viewFormatNumber(valor) {
    return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
}

export function parseDecimal(valor,decimales = 2){
    if(valor != 0 && !isNaN(valor)){
        return valor.toFixed(decimales)
    }else{
        return 0.00;
    }
}

export function setTinymce(selectorId,height=null,remove = true){
    if(remove){tinymce.remove();}
    document.addEventListener('focusin', (e) => {
        if (e.target.closest(".tox-tinymce, .tox-tinymce-aux, .moxman-window, .tam-assetmanager-root") !== null) {
            e.stopImmediatePropagation();
        }
    });
    if(height==null){
        height = 400;
    }

    tinymce.init({
        relative_urls: false,
        remove_script_host: false,
        selector: selectorId,
        height: height,
		language: "es",
        images_upload_url: base_url+'/General/TinymceImagenes/upload',
        images_upload_handler:image_upload_handler_callback,
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'media', 'table', 'help', 'wordcount', 'code image'
        ],
        toolbar: 'undo redo | image code | blocks | ' +
        'bold italic backcolor | alignleft aligncenter ' +
        'alignright alignjustify | bullist numlist outdent indent | ' +
        'removeformat | help',
        force_br_newlines : false
    });
    
}

export function formatNumber(valor){
    valor = new String(valor);
    const [integerPart, decimalPart] = valor.split(".");

    const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return decimalPart !== undefined
    ? `$${formattedInteger}.${decimalPart}`
    : `$${formattedInteger}`;
}

export function openWindow(url){
    mypop=window.open(url,'',''); mypop.focus();
}

export function cleanFormatNumber(valor){
    valor = valor.replace(/[^0-9.]/g, "");
    return valor;
}

export function formatCode(codigo, patron, separador = ".") {
    let posicion = 0;
    let resultado = [];

    for (let longitud of patron) {
        resultado.push(codigo.substr(posicion, longitud));
        posicion += longitud;
    }

    return resultado.join(separador);
}