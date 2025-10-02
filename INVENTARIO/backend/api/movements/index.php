<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../../config/database.php';
include_once '../../models/Movement.php';

$database = new Database();
$db = $database->getConnection();
$movement = new Movement($db);

$stmt = null;

// Si se provee un proyecto_id en la URL, filtramos por ese proyecto.
if (isset($_GET['proyecto_id'])) {
    $stmt = $movement->readByProject($_GET['proyecto_id']);
} else {
    // Si NO se provee un proyecto_id, traemos todos los movimientos.
    $stmt = $movement->read();
}

$num = $stmt->rowCount();

if ($num > 0) {
    $movements_arr = array("records" => array());
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Aseguramos que el campo fecha exista para evitar errores en el frontend
        if (isset($row['fecha_movimiento'])) {
             $movement_item = array(
                "id" => $row['id'],
                "producto_id" => $row['producto_id'],
                "tipo_movimiento" => $row['tipo_movimiento'],
                "cantidad" => $row['cantidad'],
                "fecha" => $row['fecha_movimiento'] // Renombrando para que coincida con el JS
            );
            array_push($movements_arr["records"], $movement_item);
        }
    }
    http_response_code(200);
    echo json_encode($movements_arr);
} else {
    http_response_code(200);
    echo json_encode(array("records" => []));
}
?>