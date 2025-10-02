<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, PUT");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Stock.php';

$database = new Database();
$db = $database->getConnection();
$stock = new Stock($db);

$request_method = $_SERVER["REQUEST_METHOD"];

switch($request_method) {
    case 'GET':
        if(!empty($_GET["low_stock"])) {
            $stmt = $stock->getLowStock();
            $message = "Productos con stock bajo";
        } else if(!empty($_GET["value"])) {
            $value = $stock->getStockValue();
            http_response_code(200);
            echo json_encode(array("valor_total" => $value));
            break;
        } else {
            $stmt = $stock->read();
            $message = "Stock de productos";
        }
        
        $num = $stmt->rowCount();
        
        if($num > 0) {
            $stock_arr = array();
            $stock_arr["records"] = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $stock_item = array(
                    "id" => $id,
                    "producto_id" => $producto_id,
                    "producto_nombre" => $producto_nombre,
                    "codigo" => $codigo,
                    "categoria_nombre" => $categoria_nombre,
                    "cantidad_actual" => $cantidad_actual,
                    "cantidad_minima" => $cantidad_minima,
                    "cantidad_maxima" => $cantidad_maxima,
                    "punto_reorden" => $punto_reorden,
                    "fecha_actualizacion" => $fecha_actualizacion
                );
                array_push($stock_arr["records"], $stock_item);
            }
            
            http_response_code(200);
            echo json_encode($stock_arr);
        } else {
            http_response_code(404);
            echo json_encode(array("message" => "No se encontraron registros de stock."));
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));
        
        $stock->id = $data->id;
        $stock->cantidad_minima = $data->cantidad_minima;
        $stock->cantidad_maxima = $data->cantidad_maxima;
        $stock->punto_reorden = $data->punto_reorden;
        
        if($stock->update()) {
            http_response_code(200);
            echo json_encode(array("message" => "Configuración de stock actualizada exitosamente."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "No se pudo actualizar la configuración de stock."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Método no permitido."));
        break;
}
?>