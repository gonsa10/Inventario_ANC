<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);
$data = json_decode(file_get_contents("php://input"));

if((!empty($data->username) || !empty($data->email)) && !empty($data->password)) {
    $loginField = !empty($data->username) ? $data->username : $data->email;
    
    if($user->loginByUsernameOrEmail($loginField, $data->password)) {
        
        // --- INICIO DE LA MODIFICACIÓN ---
        // Iniciar la sesión de PHP en el servidor para futuras validaciones
        session_start();
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_nombre'] = $user->nombre;
        $_SESSION['user_role'] = $user->rol;
        // --- FIN DE LA MODIFICACIÓN ---

        http_response_code(200);
        echo json_encode([
            "message" => "Login exitoso",
            "user" => [
                "id" => $user->id,
                "email" => $user->email,
                "nombre" => $user->nombre,
                "apellido" => $user->apellido,
                "usuario" => $user->usuario,
                "rol" => $user->rol
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["message" => "Usuario/Email o contraseña incorrectos"]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Usuario/Email y contraseña son requeridos"]);
}
?>