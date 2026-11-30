/**
    * Formatea un valor numérico a formato de moneda (USD).
    * @param {string|number} valor - Valor a formatear.
    * @returns {string} Valor formateado con símbolo $ y separadores de miles.
*/
export function viewFormatNumber(valor) {
    return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
}

export function parseDecimal(valor, decimales = 2) {
    if (valor === null || valor === undefined || valor === "") {
        return (0).toFixed(decimales);
    }
    if (typeof valor === "string") {
        valor = valor.replace(/[^0-9.-]/g, "");
    }
    const num = parseFloat(valor);
    if (isNaN(num)) {
        return (0).toFixed(decimales);
    }
    return num.toFixed(decimales);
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

const image_upload_handler_callback = (blobInfo, progress) => new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.withCredentials = false;
    xhr.open('POST', base_url+'/General/TinymceImagenes/upload');
    
    xhr.upload.onprogress = (e) => {
        progress(e.loaded / e.total * 100);
    };
    
    xhr.onload = () => {
        if (xhr.status === 403) {
            reject({ message: 'HTTP Error: ' + xhr.status, remove: true });
            return;
        }
      
        if (xhr.status < 200 || xhr.status >= 300) {
            reject('HTTP Error: ' + xhr.status);
            return;
        }
      
        const json = JSON.parse(xhr.responseText);
      
        if (!json || typeof json.location != 'string') {
            reject('Invalid JSON: ' + xhr.responseText);
            return;
        }
      
        resolve(json.location);
    };
    
    xhr.onerror = () => {
      reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
    };
    
    const formData = new FormData();
    formData.append('file', blobInfo.blob(), blobInfo.filename());
    
    xhr.send(formData);
});

export function formatNumber(valor){
    if (valor === null || valor === undefined || valor === "" || valor === "NaN" || Number.isNaN(valor)) {
        return "$0";
    }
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
    if (valor === null || valor === undefined) return "";
    valor = String(valor).replace(/[^0-9.]/g, "");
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

/**
 * Envía datos por POST en una nueva pestaña para disparar descargas (Excel, PDF, etc.).
 *
 * Reemplaza la creación manual repetitiva del `<form>` oculto en cada vista de buscar.
 * El controlador PHP recibe los filtros en `$_POST[fieldName]` como JSON.
 *
 * @param {string} url - URL del endpoint de exportación (ej. base_url + "/Modulo/Controlador/excelBuscar").
 * @param {Object} data - Objeto con los filtros activos de la vista de búsqueda.
 * @param {string} [fieldName="data"] - Nombre del campo POST enviado al backend.
 */
export function exportarPost(url, data = {}, fieldName = "data") {
    const form = document.createElement("form");
    form.method = "post";
    form.target = "_blank";
    form.action = url;

    const input = document.createElement("input");
    input.type = "hidden";
    input.name = fieldName;
    input.value = JSON.stringify(data);
    form.appendChild(input);

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}