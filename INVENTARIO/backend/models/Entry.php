<?php
require_once 'Stock.php';

class Entry {
    private $conn;
    private $table_name = "entradas";

    public $id;
    public $producto_id;
    public $proveedor_id;
    public $cantidad;
    public $precio_unitario;
    public $precio_total;
    public $fecha_entrada;
    public $numero_factura;
    public $observaciones;
    public $usuario_id;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET producto_id=:producto_id, proveedor_id=:proveedor_id, cantidad=:cantidad,
                      precio_unitario=:precio_unitario, precio_total=:precio_total, 
                      fecha_entrada=:fecha_entrada, numero_factura=:numero_factura,
                      observaciones=:observaciones, usuario_id=:usuario_id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->precio_total = $this->cantidad * $this->precio_unitario;
        
        $stmt->bindParam(":producto_id", $this->producto_id);
        $stmt->bindParam(":proveedor_id", $this->proveedor_id);
        $stmt->bindParam(":cantidad", $this->cantidad);
        $stmt->bindParam(":precio_unitario", $this->precio_unitario);
        $stmt->bindParam(":precio_total", $this->precio_total);
        $stmt->bindParam(":fecha_entrada", $this->fecha_entrada);
        $stmt->bindParam(":numero_factura", $this->numero_factura);
        $stmt->bindParam(":observaciones", $this->observaciones);
        $stmt->bindParam(":usuario_id", $this->usuario_id);
        
        if($stmt->execute()) {
            // Actualizar stock
            $this->updateStock($this->producto_id, $this->cantidad, 'entrada');
            return true;
        }
        return false;
    }

    public function read() {
        $query = "SELECT e.*, p.nombre as producto_nombre, pr.nombre as proveedor_nombre, u.nombre as usuario_nombre
                  FROM " . $this->table_name . " e
                  LEFT JOIN productos p ON e.producto_id = p.id
                  LEFT JOIN proveedores pr ON e.proveedor_id = pr.id
                  LEFT JOIN usuarios u ON e.usuario_id = u.id
                  ORDER BY e.fecha_creacion DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT e.*, p.nombre as producto_nombre, pr.nombre as proveedor_nombre, u.nombre as usuario_nombre
                  FROM " . $this->table_name . " e
                  LEFT JOIN productos p ON e.producto_id = p.id
                  LEFT JOIN proveedores pr ON e.proveedor_id = pr.id
                  LEFT JOIN usuarios u ON e.usuario_id = u.id
                  WHERE e.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->producto_id = $row['producto_id'];
            $this->proveedor_id = $row['proveedor_id'];
            $this->cantidad = $row['cantidad'];
            $this->precio_unitario = $row['precio_unitario'];
            $this->precio_total = $row['precio_total'];
            $this->fecha_entrada = $row['fecha_entrada'];
            $this->numero_factura = $row['numero_factura'];
            $this->observaciones = $row['observaciones'];
            $this->usuario_id = $row['usuario_id'];
            $this->fecha_creacion = $row['fecha_creacion'];
        }
    }

    private function updateStock($producto_id, $cantidad, $tipo) {
        $stock = new Stock($this->conn);
        $stock->producto_id = $producto_id;
        $stock->readByProduct();
        
        if($stock->id) {
            if($tipo == 'entrada') {
                $stock->cantidad_actual += $cantidad;
            }
            $stock->update();
        } else {
            $stock->cantidad_actual = $cantidad;
            $stock->cantidad_minima = 10; // valor por defecto
            $stock->create();
        }
    }
}
?>