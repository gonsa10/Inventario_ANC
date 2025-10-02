<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Product.php';

$database = new Database();
$db = $database->getConnection();
$product = new Product($db);

$request_method = $_SERVER["REQUEST_METHOD"];

switch ($request_method) {
    case 'GET':
        // Si se provee un proyecto_id, filtra por proyecto. Si no, busca todos.
        if (isset($_GET['proyecto_id'])) {
            $stmt = $product->readByProject($_GET['proyecto_id']);
        } else {
            // Consulta para obtener todos los productos de todos los proyectos
            $query = "SELECT p.id, p.codigo, p.nombre, p.descripcion, p.stock_minimo, p.precio_unitario,
                        c.id as categoria_id, c.nombre as categoria_nombre, 
                        s.cantidad_actual 
                      FROM productos p
                      LEFT JOIN categorias c ON p.categoria_id = c.id
                      LEFT JOIN stock s ON p.id = s.producto_id";
            $stmt = $db->prepare($query);
            $stmt->execute();
        }

        $num = $stmt->rowCount();
        $products_arr = ["records" => []];

        if ($num > 0) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $product_item = array(
                    "id" => $id, "codigo" => $codigo, "nombre" => $nombre, "descripcion" => $descripcion,
                    "stock_minimo" => $stock_minimo, "precio_unitario" => $precio_unitario,
                    "categoria_id" => $categoria_id, "categoria_nombre" => $categoria_nombre,
                    "cantidad_actual" => $cantidad_actual
                );
                array_push($products_arr["records"], $product_item);
            }
        }
        http_response_code(200);
        echo json_encode($products_arr);
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));

        // Validar que los datos necesarios están presentes
        if (
            !empty($data->proyecto_id) && !empty($data->nombre) &&
            !empty($data->codigo) && isset($data->precio_unitario)
        ) {
            $product->proyecto_id = $data->proyecto_id;
            $product->categoria_id = !empty($data->categoria_id) ? $data->categoria_id : null;
            $product->codigo = $data->codigo;
            $product->nombre = $data->nombre;
            $product->descripcion = !empty($data->descripcion) ? $data->descripcion : '';
            $product->stock_minimo = !empty($data->stock_minimo) ? $data->stock_minimo : 0;
            $product->precio_unitario = $data->precio_unitario;

            if ($product->create()) {
                http_response_code(201); // 201 Created
                echo json_encode(array("message" => "Producto creado exitosamente."));
            } else {
                http_response_code(503); // 503 Service Unavailable
                echo json_encode(array("message" => "No se pudo crear el producto."));
            }
        } else {
            http_response_code(400); // 400 Bad Request
            echo json_encode(array("message" => "Datos incompletos para crear el producto."));
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));

        // Validar que el ID y otros datos necesarios están presentes
        if (
            !empty($data->id) && !empty($data->nombre) &&
            !empty($data->codigo) && isset($data->precio_unitario)
        ) {
            $product->id = $data->id;
            $product->categoria_id = !empty($data->categoria_id) ? $data->categoria_id : null;
            $product->codigo = $data->codigo;
            $product->nombre = $data->nombre;
            $product->descripcion = !empty($data->descripcion) ? $data->descripcion : '';
            $product->stock_minimo = !empty($data->stock_minimo) ? $data->stock_minimo : 0;
            $product->precio_unitario = $data->precio_unitario;

            if ($product->update()) {
                http_response_code(200); // 200 OK
                echo json_encode(array("message" => "Producto actualizado."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo actualizar el producto."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Datos incompletos para actualizar el producto."));
        }
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));

        // Solo se necesita el ID para eliminar
        if (!empty($data->id)) {
            $product->id = $data->id;

            if ($product->delete()) {
                http_response_code(200);
                echo json_encode(array("message" => "Producto eliminado."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo eliminar el producto."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "No se especificó el ID del producto a eliminar."));
        }
        break;
}
?>