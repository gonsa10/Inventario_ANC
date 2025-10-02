<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/User.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db === null) {
        throw new Exception("Error de conexión a la base de datos");
    }
    
    $user = new User($db);
    $request_method = $_SERVER["REQUEST_METHOD"];
    
    if ($request_method === 'POST') {
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->action)) {
            switch ($data->action) {
                case 'login':
                    if (!empty($data->email) && !empty($data->password)) {
                        if ($user->login($data->email, $data->password)) {
                            session_start();
                            $_SESSION['user_id'] = $user->id;
                            $_SESSION['user_name'] = $user->nombre;
                            $_SESSION['user_email'] = $user->email;
                            $_SESSION['user_role'] = $user->rol;
                            
                            http_response_code(200);
                            echo json_encode(array(
                                "message" => "Login exitoso",
                                "user" => array(
                                    "id" => $user->id,
                                    "nombre" => $user->nombre,
                                    "email" => $user->email,
                                    "rol" => $user->rol
                                )
                            ));
                        } else {
                            http_response_code(401);
                            echo json_encode(array("message" => "Credenciales inválidas"));
                        }
                    } else {
                        http_response_code(400);
                        echo json_encode(array("message" => "Email y contraseña son requeridos"));
                    }
                    break;
                    
                case 'logout':
                    session_start();
                    session_destroy();
                    http_response_code(200);
                    echo json_encode(array("message" => "Logout exitoso"));
                    break;
                    
                case 'check_session':
                    session_start();
                    if (isset($_SESSION['user_id'])) {
                        http_response_code(200);
                        echo json_encode(array(
                            "authenticated" => true,
                            "user" => array(
                                "id" => $_SESSION['user_id'],
                                "nombre" => $_SESSION['user_name'],
                                "email" => $_SESSION['user_email'],
                                "rol" => $_SESSION['user_role']
                            )
                        ));
                    } else {
                        http_response_code(401);
                        echo json_encode(array("authenticated" => false));
                    }
                    break;
                    
                default:
                    http_response_code(400);
                    echo json_encode(array("message" => "Acción no válida"));
                    break;
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Acción requerida"));
        }
    } else {
        http_response_code(405);
        echo json_encode(array("message" => "Método no permitido"));
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array("message" => "Error interno del servidor: " . $e->getMessage()));
}
?>