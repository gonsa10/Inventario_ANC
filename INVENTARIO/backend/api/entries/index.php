<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Entry.php';

$database = new Database();
$db = $database->getConnection();
$entry = new Entry($db);

$request_method = $_SERVER["REQUEST_METHOD"];

switch($request_method) {
    case 'GET':
        $stmt = $entry->read();
        $num = $stmt->rowCount();
        
        if($num > 0) {
            $entries_arr = array();
            $entries_arr["records"] = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $entry_item = array(
                    "id" => $id,
                    "producto_id" => $producto_id,
                    "producto_nombre" => $producto_nombre,
                    "proveedor_id" => $proveedor_id,
                    "proveedor_nombre" => $proveedor_nombre,
                    "cantidad" => $cantidad,
                    "precio_unitario" => $precio_unitario,
                    "precio_total" => $precio_total,
                    "fecha_entrada" => $fecha_entrada,
                    "numero_factura" => $numero_factura,
                    "observaciones" => $observaciones,
                    "usuario_nombre" => $usuario_nombre,
                    "fecha_creacion" => $fecha_creacion
                );
                array_push($entries_arr["records"], $entry_item);
            }
            
            http_response_code(200);
            echo json_encode($entries_arr);
        } else {
            http_response_code(404);
            echo json_encode(array("message" => "No se encontraron entradas."));
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->producto_id) && !empty($data->cantidad) && !empty($data->precio_unitario)) {
            $entry->producto_id = $data->producto_id;
            $entry->proveedor_id = $data->proveedor_id;
            $entry->cantidad = $data->cantidad;
            $entry->precio_unitario = $data->precio_unitario;
            $entry->fecha_entrada = $data->fecha_entrada;
            $entry->numero_factura = $data->numero_factura;
            $entry->observaciones = $data->observaciones;
            $entry->usuario_id = $data->usuario_id;
            
            if($entry->create()) {
                http_response_code(201);
                echo json_encode(array("message" => "Entrada registrada exitosamente."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo registrar la entrada."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Datos incompletos para registrar la entrada."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Método no permitido."));
        break;
}
?>