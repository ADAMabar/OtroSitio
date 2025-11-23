<?php
// Se incluyen los archivos de configuración y conexión a la base de datos
require_once "config.php";
require_once "conexionbd.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Venta de Abonos - UD Almería</title>
    <style>
   /*Reutilizaré el codigo de la anterior tarea para mas comodidad */
   * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('fondo_estadio.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .overlay {
            background-color: rgba(0, 0, 0, 0.6);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 20px;
        }
        form {
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 0 25px rgba(0,0,0,0.3);
            padding: 30px 40px;
            width: 380px;
            max-width: 90%;
        }
        h1 { text-align: center; color: #d80000; margin-bottom: 15px; }
        img { display: block; margin: 0 auto 20px; width: 120px; }
        label { display: block; margin-top: 12px; font-weight: bold; }
        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        button { width: 100%; margin-top: 20px; padding: 12px; background-color: #d80000; border: none; color: white; font-size: 16px; font-weight: bold; border-radius: 8px; cursor: pointer; }
        button:hover { background-color: #b00000; }
        .error { color: red; font-size: 0.8em; margin-top: 5px; }
        .ticket {
            background-color: #fff; border: 3px solid #d80000; border-radius: 12px;
            padding: 30px; width: 420px; box-shadow: 0 0 20px rgba(0,0,0,0.2); margin-top: 20px; 
        }
        .ticket h2 { text-align: center; color: #d80000; }
        .ticket p { margin: 10px 0; font-size: 15px; }
        .ticket .resaltado { font-weight: bold; }
        .ticket .gracias { text-align: center; margin-top: 20px; color: #555; font-weight: bold; }
        .ticket .volver { display: block; margin-top: 20px; text-align: center; background-color: #d80000; color: white; padding: 10px; border-radius: 8px; text-decoration: none; }
        .ticket .volver:hover { background-color: #b00000; }
    </style>
</head>
<body>
<div class="overlay">
<img src="logo_ud_almeria.png" alt="UD Almería">

<?php

// Variables iniciales para almacenar datos y errores
$nombre = $dni = $fecha = $telefono = $cuenta = $tipo_abono = "";
$nombreError = $dniError = $fechaError = $telefonoError = $cuentaError = $tipo_abonoError = $terminosError = "";
$terminos = "";
$showTicket = false;
$precioFinal = 0;
$asiento = "";

// Función para generar IDs únicos
function uuid() { return bin2hex(random_bytes(16)); }

// Verifica si el formulario fue enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $isValid = true;

    // Validación del nombre
    $nombre = trim($_POST['nombre']);
    if (empty($nombre) || !preg_match("/^[a-zA-Z\s]+$/", $nombre)) { $nombreError="El nombre solo puede contener letras."; $isValid=false; }

    // Validación del DNI + letra de control
    $dni = trim($_POST['dni']);
    if (!preg_match("/^[0-9]{8}[A-Za-z]$/", $dni)) { $dniError="Formato DNI incorrecto."; $isValid=false; }
    else { $num = substr($dni,0,8); $letra=strtoupper(substr($dni,8,1)); $control="TRWAGMYFPDXBNJZSQVHLCKE"[$num%23]; if($control!==$letra){$dniError="Letra inválida."; $isValid=false;}}

    // Validación de fecha de nacimiento + cálculo edad
    $fecha = trim($_POST['fecha']);
    if (!empty($fecha)) { $edad=(new DateTime())->diff(new DateTime($fecha))->y; if($edad<4||$edad>85){$fechaError="Edad entre 4 y 85."; $isValid=false; }}
    else { $fechaError="Debes introducir una fecha."; $isValid=false; }

    // Validación de teléfono español válido
    $telefono = trim($_POST['telefono']);
    if (!preg_match("/^[679][0-9]{8}$/",$telefono)){ $telefonoError="Teléfono inválido."; $isValid=false; }

    // Validación de cuenta IBAN
    $cuenta = trim($_POST['cuenta']);
    if (!preg_match("/^[A-Za-z]{2}[0-9]{2}\s[0-9]{4}\s[0-9]{4}\s[0-9]{4}\s[0-9]{4}\s[0-9]{4}$/",$cuenta)){
        $cuentaError="Formato IBAN inválido."; $isValid=false;
    }

    // Validación del tipo de abono
    $tipo_abono = $_POST['tipo_abono'];
    if(empty($tipo_abono)){ $tipo_abonoError="Seleccione un tipo."; $isValid=false; }

    // Validación de aceptación de términos
    if(!isset($_POST['terminos'])){ $terminosError="Debes aceptar los términos."; $isValid=false; } else $terminos="checked";

    // Si todos los datos son correctos:
    if ($isValid) {

        // Consulta del precio según tipo de abono
        $stmt = $conn->prepare("SELECT descripcion, precio FROM tipo_abonos WHERE id=?");
        $stmt->execute([$tipo_abono]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $desc = $data['descripcion'];
        $precioBase = $data['precio'];

        // Aplico el descuento según edad
        if ($edad < 12) $precioFinal = $precioBase - 80;
        elseif ($edad > 65) $precioFinal = $precioBase * 0.5;
        else $precioFinal = $precioBase;

        // Genero el asiento aleatorio único
        do {
            $asiento = "B".rand(1,5)."/F".sprintf("%02d", rand(0,29))."-A".sprintf("%03d", rand(0,199));
            $check = $conn->prepare("SELECT asiento FROM abonos WHERE asiento=?");
            $check->execute([$asiento]);
        } while ($check->rowCount() > 0);

        // Generación de ID único y registro en base de datos
        $id = uuid();
        $fecha_compra = date("Y-m-d H:i:s");
        $abonado = "$nombre - $dni";

        $insert = $conn->prepare("INSERT INTO abonos (id, fecha, abonado, edad, telefono, cuenta_bancaria, tipo, asiento, precio) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([$id, $fecha_compra, $abonado, $edad, $telefono, $cuenta, $tipo_abono, $asiento, $precioFinal]);

        // Indica que se debe mostrar el ticket en vez del formulario
        $showTicket = true;
    }
}
?>

<?php if(!$showTicket): ?>
<!-- El formulario de compra -->
<form method="POST">
<h1>Venta de Abonos</h1>

<label>Nombre y Apellidos</label>
<input type="text" name="nombre" value="<?=$nombre?>">
<div class="error"><?=$nombreError?></div>

<label>DNI</label>
<input type="text" name="dni" value="<?=$dni?>">
<div class="error"><?=$dniError?></div>

<label>Fecha de Nacimiento</label>
<input type="date" name="fecha" value="<?=$fecha?>">
<div class="error"><?=$fechaError?></div>

<label>Teléfono</label>
<input type="text" name="telefono" value="<?=$telefono?>">
<div class="error"><?=$telefonoError?></div>

<label>Cuenta Bancaria (IBAN)</label>
<input type="text" name="cuenta" value="<?=$cuenta?>">
<div class="error"><?=$cuentaError?></div>

<label>Tipo de Abono</label>
<select name="tipo_abono">
<option value="">-- Selecciona un tipo de abono --</option>

<?php
// Muestro los tipos de abono desde la BD
$r = $conn->query("SELECT id, descripcion, precio FROM tipo_abonos");
while($t=$r->fetch(PDO::FETCH_ASSOC)){
    $sel = ($tipo_abono==$t['id'])?"selected":"";
    echo "<option value='{$t['id']}' $sel>{$t['descripcion']} ({$t['precio']}€)</option>";
}
?>
</select>
<div class="error"><?=$tipo_abonoError?></div>

<div class="checkbox">
<input type="checkbox" name="terminos" <?=$terminos?>>
<label>Acepto los términos y condiciones</label>
</div>
<div class="error"><?=$terminosError?></div>

<button type="submit">Comprar</button>
</form>

<?php else: ?>
<!-- El ticket mostrado tras compra -->
<div class="ticket">
<h2>Ticket de Compra - UD Almería</h2>
<p><span class="resaltado">Nombre:</span> <?=$nombre?></p>
<p><span class="resaltado">DNI:</span> <?=$dni?></p>
<p><span class="resaltado">Edad:</span> <?=$edad?></p>
<p><span class="resaltado">Teléfono:</span> <?=$telefono?></p>
<p><span class="resaltado">Cuenta:</span> <?=$cuenta?></p>
<p><span class="resaltado">Tipo:</span> <?=$desc?></p>
<p><span class="resaltado">Asiento:</span> <?=$asiento?></p>
<p><span class="resaltado">Precio Final:</span> <?=number_format($precioFinal,2,",",".")?> €</p>
<p class="gracias">¡Gracias por apoyar a la UD Almería!</p>
<a href="" class="volver">Volver</a>
</div>
<?php endif; ?>

</div>
</body>
</html>
