<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Project.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $project = new Project($db);

    $request_method = $_SERVER["REQUEST_METHOD"];

    switch($request_method) {
        case 'GET':
            $stmt = $project->read();
            $projects_arr = ["records" => []];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)){
                array_push($projects_arr["records"], $row);
            }
            http_response_code(200);
            echo json_encode($projects_arr);
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"));
            
            // CORREGIDO: Solo validamos el nombre, que es lo que existe en la BD
            if(!empty($data->nombre)) {
                $project->nombre = $data->nombre;
                $project->descripcion = $data->descripcion ?? '';
                $project->estado = 'activo'; // Asignamos un estado por defecto

                if($project->create()) {
                    http_response_code(201);
                    echo json_encode(["message" => "Proyecto creado exitosamente."]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "No se pudo crear el proyecto."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Datos incompletos. El nombre es requerido."]);
            }
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->id) && !empty($data->nombre)) {
                $project->id = $data->id;
                $project->nombre = $data->nombre;
                // Puedes añadir más campos para actualizar si los necesitas
                $project->descripcion = $data->descripcion ?? '';
                $project->estado = $data->estado ?? 'activo';

                if($project->update()) {
                    http_response_code(200);
                    echo json_encode(["message" => "Proyecto actualizado exitosamente."]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "No se pudo actualizar el proyecto."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "ID y nombre del proyecto son requeridos."]);
            }
            break;
            
        case 'DELETE':
             $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->id)) {
                $project->id = $data->id;
                
                if($project->delete()) {
                    http_response_code(200);
                    echo json_encode(["message" => "Proyecto eliminado exitosamente."]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "No se pudo eliminar el proyecto."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "ID del proyecto es requerido."]);
            }
            break;
        
        default:
            http_response_code(405);
            echo json_encode(["message" => "Método no permitido."]);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error interno del servidor: " . $e->getMessage()]);
}
?>