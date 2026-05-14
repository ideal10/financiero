Generador de scaffolding (financiero)



Ubicación: tools/scaffold/scaffold.php

Plantillas: tools/scaffold/templates/



--- generate ---



Desde la raíz del proyecto:



  php tools/scaffold/scaffold.php generate \

    --namespace="ServiciosPublicos/Procesos" \

    --class="EjemploProceso" \

    --title="Ejemplo de proceso" \

    --url-prefix="servicios-publicos/procesos/ejemplo-proceso" \

    --rutas="serviciospublicos" \

    --modulo="serv"

Opciones:

  --pages="crear,buscar,ver"   Por defecto las tres. Ej.: --pages="informe"

  --dry-run                    Lista archivos y setRoute sin escribir


Ejemplo
php tools/scaffold/scaffold.php generate --namespace="ServiciosPublicos/Procesos" --class="EjemploProceso" --title="Ejemplo de proceso" --url-prefix="servicios-publicos/procesos/ejemplo-proceso" --rutas="serviciospublicos" --modulo="serv"


Salida:

  - Controladores/{namespace}/{Class}.php

  - Modelos/{namespace}/{Class}Model.php

  - Vistas/{namespace}/{Class}/{kebab}-{pagina}.php

  - assets/js/{namespace}/{snake}.js

  - Bloque /* SCAFFOLD:{Class} */ en Rutas/{rutas}.php antes de ?>



--- destroy (revertir si te equivocaste de nombre) ---



  php tools/scaffold/scaffold.php destroy \

    --namespace="ServiciosPublicos/Procesos" \

    --class="EjemploProceso" \

    --rutas="serviciospublicos" \

    --pages="crear,buscar,ver" \

    --yes

Ejemplo
php tools/scaffold/scaffold.php destroy --namespace="ServiciosPublicos/Procesos" --class="EjemploProceso" --rutas="serviciospublicos" --pages="crear,buscar,ver" --yes


  --yes        Obligatorio para borrar de verdad (evita borrados accidentales).

  --dry-run    Muestra qué archivos se borrarían y qué bloque de rutas se quitaría.

  --pages      Debe coincidir con el generate original (mismas vistas a borrar).



Borra controlador, modelo, JS, vistas listadas y el bloque SCAFFOLD en el archivo de rutas.

Si ya no existía el bloque en rutas pero sí archivos, los borra igual y avisa.



Edita las plantillas .tpl para adaptar el estilo a tu equipo.


