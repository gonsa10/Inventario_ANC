<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Supplier.php';

$database = new Database();
$db = $database->getConnection();
$supplier = new Supplier($db);

$request_method = $_SERVER["REQUEST_METHOD"];

switch($request_method) {
    case 'GET':
        if(!empty($_GET["id"])) {
            $supplier->id = $_GET["id"];
            $supplier->readOne();
            if($supplier->nombre != null) {
                $supplier_arr = array(
                    "id" => $supplier->id,
                    "nombre" => $supplier->nombre,
                    "contacto" => $supplier->contacto,
                    "telefono" => $supplier->telefono,
                    "email" => $supplier->email,
                    "direccion" => $supplier->direccion,
                    "ruc" => $supplier->ruc,
                    "proyecto_id" => $supplier->proyecto_id,
                    "fecha_creacion" => $supplier->fecha_creacion,
                    "activo" => $supplier->activo
                );
                http_response_code(200);
                echo json_encode($supplier_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Proveedor no encontrado."));
            }
        } else {
            // Filtrar por proyecto si se especifica
            $proyecto_id = isset($_GET['proyecto_id']) ? $_GET['proyecto_id'] : null;
            $stmt = $supplier->read($proyecto_id);
            $num = $stmt->rowCount();
            
            if($num > 0) {
                $suppliers_arr = array();
                $suppliers_arr["records"] = array();
                
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    extract($row);
                    $supplier_item = array(
                        "id" => $id,
                        "nombre" => $nombre,
                        "contacto" => $contacto,
                        "telefono" => $telefono,
                        "email" => $email,
                        "direccion" => $direccion,
                        "ruc" => $ruc,
                        "proyecto_id" => $proyecto_id,
                        "fecha_creacion" => $fecha_creacion,
                        "activo" => $activo
                    );
                    array_push($suppliers_arr["records"], $supplier_item);
                }
                
                http_response_code(200);
                echo json_encode($suppliers_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "No se encontraron proveedores."));
            }
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->nombre) && !empty($data->proyecto_id)) {
            $supplier->nombre = $data->nombre;
            $supplier->contacto = $data->contacto ?? '';
            $supplier->telefono = $data->telefono ?? '';
            $supplier->email = $data->email ?? '';
            $supplier->direccion = $data->direccion ?? '';
            $supplier->ruc = $data->ruc ?? '';
            $supplier->proyecto_id = $data->proyecto_id;
            
            if($supplier->create()) {
                http_response_code(201);
                echo json_encode(array("message" => "Proveedor creado exitosamente."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo crear el proveedor."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Datos incompletos."));
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->id)) {
            $supplier->id = $data->id;
            $supplier->nombre = $data->nombre;
            $supplier->contacto = $data->contacto;
            $supplier->telefono = $data->telefono;
            $supplier->email = $data->email;
            $supplier->direccion = $data->direccion;
            $supplier->ruc = $data->ruc;
            $supplier->proyecto_id = $data->proyecto_id;
            
            if($supplier->update()) {
                http_response_code(200);
                echo json_encode(array("message" => "Proveedor actualizado exitosamente."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo actualizar el proveedor."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "ID de proveedor requerido."));
        }
        break;
        
    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->id)) {
            $supplier->id = $data->id;
            
            if($supplier->delete()) {
                http_response_code(200);
                echo json_encode(array("message" => "Proveedor eliminado exitosamente."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo eliminar el proveedor."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "ID de proveedor requerido."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Método no permitido."));
        break;
}
?>