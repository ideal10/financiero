# Prueba Técnica — Módulo `Usuarios` (Servicios Públicos)

Objetivo
- Evaluar habilidades básicas de lectura de código PHP/JS, comprensión de flujo MVC, y capacidad para proponer y aplicar correcciones sencillas.

Archivos de referencia (usar para completar las tareas)
- [Vistas/ServiciosPublicos/Procesos/Usuarios/usuarios-crear.php](Vistas/ServiciosPublicos/Procesos/Usuarios/usuarios-crear.php)
- [Vistas/ServiciosPublicos/Procesos/Usuarios/usuarios-buscar.php](Vistas/ServiciosPublicos/Procesos/Usuarios/usuarios-buscar.php)
- [assets/js/ServiciosPublicos/Procesos/usuarios.js](assets/js/ServiciosPublicos/Procesos/usuarios.js)
- [Controladores/ServiciosPublicos/Procesos/Usuarios.php](Controladores/ServiciosPublicos/Procesos/Usuarios.php)
- [Modelos/ServiciosPublicos/Procesos/UsuariosModel.php](Modelos/ServiciosPublicos/Procesos/UsuariosModel.php)

Prerequisitos
- PHP 7.x o superior (el proyecto usa XAMPP en Windows en este workspace).
- Conocimientos básicos de PHP, SQL, HTML y JavaScript (Vue.js en este proyecto).

Instrucciones generales
- Trabaja en una rama o copia local; no es necesario ejecutar todo el sistema, pero explica y/o aplica cambios en los archivos indicados.
- Entrega: un PR o un patch con los cambios realizados y un breve README con instrucciones para probarlos.

Tareas (nivel Principiante)

1) Lectura y explicación (respuesta en texto)
- Abre `UsuariosModel.php` y `Usuarios.php`. Explica en 3-5 líneas qué hace cada uno (controlador vs modelo) y cómo se conectan con `usuarios-crear.php` y `usuarios.js`.
- Entrega: un archivo `RESPUESTA_LEER.md` con tu explicación (máx. 200 palabras).

2) Identificar error en controlador
- En `Usuarios.php` existe un error de sintaxis que deja la pestaña en blanco.
- Solución esperada: Descubre el error y que pueda ejecutarse el código esperado.
- Entrega: aplica el cambio requerido en el controlador y un pequeño comentario en indicando la línea corregida.

3) Validación mínima del frontend
- En `assets/js/ServiciosPublicos/Procesos/usuarios.js` al guardar (`save()`), añade una comprobación sencilla antes de enviar la petición: que `txtCodigoUsuario` no esté vacío y que `selectTipoPredial` tenga valor. Si no tiene los campos requeridos usa la libreria SweetAlert usando Swal.fire para colocar una alerta de error campos requeridos.
- Entrega: Aplica los cambios requeridos en el archivo.

4) Error de query en el modelo
- La función en el modelo 'insertCliente' esta fallando, el query tiene un problema debes averiguar que error tiene y corregirlo
- Entrega: Aplica los cambios y explica en comentarios que faltaba.

5) Error en vista usuarios-buscar
- Error de control de eventos, el botón de buscar no funciona
- Entrega: aplica los cambios y explica el motivo de la falla

6) Crea un campo nuevo en el formulario usuarios-crear donde sera la fecha de creación del usuario, debes revisar el frontend y el javascript para hacer la creación del campo.
-Entrega: Aplica los cambios y comenta el README


Formato de entrega
- Aplica los cambios en los archivos y crea un README.txt explicando los puntos que has corregido, se evaluara la logica del código, buenas practicas y el tiempo que tomes.