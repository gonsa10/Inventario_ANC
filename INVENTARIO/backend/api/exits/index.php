<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Exit.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db === null) {
        throw new Exception("Error de conexión a la base de datos");
    }
    
    $exit = new Exit($db);
    $request_method = $_SERVER["REQUEST_METHOD"];

    switch($request_method) {
        case 'GET':
            if(!empty($_GET["id"]) && is_numeric($_GET["id"])) {
                $exit->id = intval($_GET["id"]);
                if($exit->readOne()) {
                    $exit_arr = array(
                        "id" => $exit->id,
                        "producto_id" => $exit->producto_id,
                        "cantidad" => $exit->cantidad,
                        "motivo" => htmlspecialchars($exit->motivo),
                        "fecha_salida" => $exit->fecha_salida,
                        "observaciones" => htmlspecialchars($exit->observaciones),
                        "usuario_id" => $exit->usuario_id,
                        "fecha_creacion" => $exit->fecha_creacion
                    );
                    http_response_code(200);
                    echo json_encode($exit_arr);
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "Salida no encontrada."));
                }
            } else {
                $stmt = $exit->read();
                $num = $stmt->rowCount();
                
                if($num > 0) {
                    $exits_arr = array();
                    $exits_arr["records"] = array();
                    
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        extract($row);
                        $exit_item = array(
                            "id" => $id,
                            "producto_id" => $producto_id,
                            "producto_nombre" => htmlspecialchars($producto_nombre ?? ''),
                            "cantidad" => $cantidad,
                            "motivo" => htmlspecialchars($motivo),
                            "fecha_salida" => $fecha_salida,
                            "observaciones" => htmlspecialchars($observaciones ?? ''),
                            "usuario_id" => $usuario_id,
                            "usuario_nombre" => htmlspecialchars($usuario_nombre ?? ''),
                            "fecha_creacion" => $fecha_creacion
                        );
                        array_push($exits_arr["records"], $exit_item);
                    }
                    
                    http_response_code(200);
                    echo json_encode($exits_arr);
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "No se encontraron salidas."));
                }
            }
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->producto_id) && !empty($data->cantidad) && !empty($data->motivo) && 
               is_numeric($data->producto_id) && is_numeric($data->cantidad) && $data->cantidad > 0) {
                
                $exit->producto_id = intval($data->producto_id);
                $exit->cantidad = intval($data->cantidad);
                $exit->motivo = $data->motivo;
                $exit->fecha_salida = $data->fecha_salida ?? date('Y-m-d');
                $exit->observaciones = $data->observaciones ?? '';
                $exit->usuario_id = $data->usuario_id ?? 1;
                
                if($exit->create()) {
                    http_response_code(201);
                    echo json_encode(array("message" => "Salida registrada exitosamente."));
                } else {
                    http_response_code(503);
                    echo json_encode(array("message" => "No se pudo registrar la salida. Verifique el stock disponible."));
                }
            } else {
                http_response_code(400);
                echo json_encode(array("message" => "Datos incompletos o inválidos para registrar la salida."));
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(array("message" => "Método no permitido."));
            break;
    }
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(array(
        "message" => "Error interno del servidor.",
        "error" => $e->getMessage()
    ));
}
?>