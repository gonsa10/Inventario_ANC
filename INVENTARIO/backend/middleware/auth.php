<?php
function checkAuthentication() {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(array("message" => "No autorizado. Debe iniciar sesión."));
        exit();
    }
    return $_SESSION;
}

function checkAdminRole() {
    $session = checkAuthentication();
    if ($session['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(array("message" => "Acceso denegado. Se requieren permisos de administrador."));
        exit();
    }
    return $session;
}

function checkPermission($permission) {
    $session = checkAuthentication();
    
    $admin_permissions = ['create', 'read', 'update', 'delete', 'manage_users', 'view_reports'];
    $user_permissions = ['read', 'create', 'update'];
    
    $allowed_permissions = ($session['user_role'] === 'admin') ? $admin_permissions : $user_permissions;
    
    if (!in_array($permission, $allowed_permissions)) {
        http_response_code(403);
        echo json_encode(array("message" => "No tiene permisos para realizar esta acción."));
        exit();
    }
    
    return $session;
}
?>