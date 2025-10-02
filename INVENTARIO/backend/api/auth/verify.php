<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

try {
    session_start();
    
    if(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        http_response_code(200);
        echo json_encode(array(
            "authenticated" => true,
            "user" => array(
                "id" => $_SESSION['user_id'],
                "email" => $_SESSION['user_email'],
                "nombre" => $_SESSION['user_nombre'],
                "rol" => $_SESSION['user_role']
            )
        ));
    } else {
        http_response_code(401);
        echo json_encode(array(
            "authenticated" => false,
            "message" => "No hay sesión activa"
        ));
    }
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(array(
        "authenticated" => false,
        "message" => "Error al verificar sesión",
        "error" => $e->getMessage()
    ));
}
?>