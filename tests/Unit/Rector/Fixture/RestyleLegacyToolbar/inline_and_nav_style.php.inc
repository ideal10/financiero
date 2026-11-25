<?php require 'funciones.inc'; ?>
<body>
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="bg-white group-btn p-1"><button type="button" onclick="excel()" class="btn btn-success">Excel</button></div>
	<nav>
		<div class="bg-white group-btn p-1" id="newNavStyle">
			<div class="dropdown-container"><button type="button">Más</button></div>
		</div>
	</nav>
</body>
-----
<?php require 'funciones.inc'; ?>
<body>
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex"><button type="button" onclick="excel()" class="btn btn-success">Excel</button></div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<nav>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<div class="dropdown-container"><button type="button">Más</button></div>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	</nav>
</body>
