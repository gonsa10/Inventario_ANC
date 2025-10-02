<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../../config/database.php';
include_once '../../models/User.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $user = new User($db);

    $stmt = $user->read();
    $users_arr = ["records" => []];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        array_push($users_arr["records"], $row);
    }
    
    http_response_code(200);
    echo json_encode($users_arr);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error al obtener usuarios.", "error" => $e->getMessage()]);
}
?>