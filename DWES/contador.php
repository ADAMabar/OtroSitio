<?php
post_start();
if(!isset($_POST['n']))$_POST['n'] = 0;
if(isset($_POST['sumar'])) $_POST['n']++;
?>
<!doctype html>
<html lang="es">
<meta charset="utf-8">
<title>Contador</title>

<body>
<form method="post">
  <div id="n"><?= $_POST['n'] ?></div>
  <button name="sumar">+</button>
</form>
</body>
</html> 