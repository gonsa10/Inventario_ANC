<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Category.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $category = new Category($db);

    $request_method = $_SERVER["REQUEST_METHOD"];

    switch ($request_method) {
        case 'GET':
            if (empty($_GET['proyecto_id'])) {
                http_response_code(400);
                echo json_encode(["message" => "El proyecto_id es requerido."]);
                exit();
            }
            $stmt = $category->readByProject($_GET['proyecto_id']);
            $categories_arr = ["records" => []];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($categories_arr["records"], $row);
            }
            http_response_code(200);
            echo json_encode($categories_arr);
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"));
            if (!empty($data->proyecto_id) && !empty($data->nombre)) {
                $category->proyecto_id = $data->proyecto_id;
                $category->nombre = $data->nombre;
                $category->descripcion = $data->descripcion ?? '';

                if ($category->create()) {
                    http_response_code(201);
                    echo json_encode(["message" => "Categoría creada."]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "No se pudo crear la categoría."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Datos incompletos."]);
            }
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"));
            if (!empty($data->id) && !empty($data->proyecto_id) && !empty($data->nombre)) {
                $category->id = $data->id;
                $category->proyecto_id = $data->proyecto_id;
                $category->nombre = $data->nombre;
                $category->descripcion = $data->descripcion ?? '';

                if ($category->update()) {
                    http_response_code(200);
                    echo json_encode(["message" => "Categoría actualizada."]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "No se pudo actualizar la categoría."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Datos incompletos."]);
            }
            break;

        case 'DELETE':
            $data = json_decode(file_get_contents("php://input"));
            if (!empty($data->id)) {
                $category->id = $data->id;
                if ($category->delete()) {
                    http_response_code(200);
                    echo json_encode(["message" => "Categoría eliminada."]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "No se pudo eliminar la categoría."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "ID de categoría requerido."]);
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
