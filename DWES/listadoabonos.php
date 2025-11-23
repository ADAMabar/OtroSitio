<?php
require_once "config.php";
require_once "conexionbd.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Listado de Abonos</title>
<style>
body { font-family: Arial, sans-serif; background: #f2f2f2; padding: 20px; }
table { width: 100%; border-collapse: collapse; background: white; }
th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: center; }
th { background-color: #d80000; color: white; }
.icono { width: 24px; vertical-align: middle; }
</style>
</head>
<body>

<h1>Listado de Abonos Solicitados</h1>

<table>
<tr>
    <th>Tipo</th>
    <th>Asiento</th>
    <th>Abonado</th>
    <th>Teléfono</th>
    <th>Cuenta</th>
    <th>Especial</th>
    <th>Precio (€)</th>
</tr>

<?php
// Consulta: obtención de todos los abonos ordenados por asiento (de Z a A)
$sql = "SELECT a.abonado, a.edad, a.telefono, a.cuenta_bancaria, a.asiento, a.precio, t.descripcion 
        FROM abonos a 
        JOIN tipo_abonos t ON a.tipo = t.id
        ORDER BY a.asiento DESC";
$result = $conn->query($sql);

while($row = $result->fetch(PDO::FETCH_ASSOC)){

    // Determinar icono según tipo de abono
    $tipo = $row['descripcion'];
    if ($tipo == "Tribuna")  $icono = "oro.jpg";
    elseif ($tipo == "Preferente") $icono = "plata.jpg";
    else $icono = "bronce.jpg";

    // Obtengo el nombre y dni (se guardaron juntos en abonado: "Nombre Apellido - DNI")
    $abonado = explode(" - ", $row['abonado']);
    $nombre = $abonado[0];
    $dni = $abonado[1];

    // Determinar si es abonado especial
    if ($row['edad'] < 12) $especial = "Niño/a";
    elseif ($row['edad'] > 65) $especial = "Jubilado/a";
    else $especial = "-";

    echo "<tr>
            <td><img src='$icono' class='icono'></td>
            <td>{$row['asiento']}</td>
            <td>$nombre<br><small>$dni</small></td>
            <td><img src='telefono.jpg' class='icono' title='Tel: {$row['telefono']}'></td>
            <td><img src='banco.jpg' class='icono' title='Cuenta: {$row['cuenta_bancaria']}'></td>
            <td>$especial</td>
            <td>".number_format($row['precio'],2,",",".")." €</td>
          </tr>";
}
?>
</table>

</body>
</html>
