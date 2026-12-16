<?php
// La web está dentro de /html. Si alguien entra a la raíz del dominio, lo mandamos allí.
header('Location: html/index.php', true, 301);
exit;
