<?php
require 'funciones.inc';
// Bars printed from PHP strings are not inline HTML.
echo '<div class="bg-white group-btn p-1"><button>Nuevo</button></div>';
?>
<body>
	<div class="bg-white group-btn p-1 w-50"><button>Otra clase</button></div>
	<div class="bg-white group-btn p-1" id="barra"><button>Otro id</button></div>
	<div class="bg-white group-btn p-1">
		<?php echo '<div class="extra">'; ?>
		<button>Imprime un div</button>
	</div>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex"><button>Ya migrada</button></div>
	</div>
	<div class="bg-white group-btn p-1">
		<button>Sin cierre</button>
</body>
