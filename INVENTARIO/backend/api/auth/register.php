<?php
// Habilita temporalmente los errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/User.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    $user = new User($db);
    $data = json_decode(file_get_contents("php://input"));

    if (
        !empty($data->nombre) && !empty($data->apellido) &&
        !empty($data->username) && !empty($data->email) && !empty($data->password)
    ) {
        $user->nombre = $data->nombre;
        $user->apellido = $data->apellido;
        $user->usuario = $data->username;
        $user->email = $data->email;
        $user->password = $data->password;
        $user->rol = !empty($data->rol) ? $data->rol : 'usuario';

        // 1. Verificar si el usuario o email ya existen
        if ($user->userExists()) {
            http_response_code(409); // 409 Conflict: Indica que el recurso ya existe
            echo json_encode(array("message" => "El nombre de usuario o el email ya están registrados."));
            return;
        }

        // 2. Si no existen, proceder a crear el usuario
        if ($user->create()) {
            http_response_code(201); // 201 Created: Estándar para creación exitosa
            echo json_encode(array("message" => "Usuario registrado exitosamente."));
        } else {
            http_response_code(503); // 503 Service Unavailable: Error del servicio
            echo json_encode(array("message" => "No se pudo registrar el usuario en la base de datos."));
        }
    } else {
        http_response_code(400); // 400 Bad Request: Faltan datos
        echo json_encode(array("message" => "Datos incompletos. Todos los campos son requeridos."));
    }
} catch (Exception $e) {
    http_response_code(500); // Error genérico del servidor
    echo json_encode(array(
        "message" => "Ocurrió un error en el servidor.",
        "error" => $e->getMessage()
    ));
}
?>