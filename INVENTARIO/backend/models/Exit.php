<?php
require_once 'Stock.php';

class ExitModel { // Renombrado de Exit a ExitModel para evitar conflicto con la palabra reservada 'exit'
    private $conn;
    private $table_name = "salidas";

    public $id;
    public $producto_id;
    public $cantidad;
    public $motivo;
    public $fecha_salida;
    public $observaciones;
    public $usuario_id;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        // Verificar stock disponible
        if(!$this->checkStock()) {
            return false;
        }
        
        $query = "INSERT INTO " . $this->table_name . " 
                  SET producto_id=:producto_id, cantidad=:cantidad, motivo=:motivo,
                      fecha_salida=:fecha_salida, observaciones=:observaciones, usuario_id=:usuario_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":producto_id", $this->producto_id);
        $stmt->bindParam(":cantidad", $this->cantidad);
        $stmt->bindParam(":motivo", $this->motivo);
        $stmt->bindParam(":fecha_salida", $this->fecha_salida);
        $stmt->bindParam(":observaciones", $this->observaciones);
        $stmt->bindParam(":usuario_id", $this->usuario_id);
        
        if($stmt->execute()) {
            // Actualizar stock
            $this->updateStock($this->producto_id, $this->cantidad, 'salida');
            return true;
        }
        return false;
    }

    public function read() {
        $query = "SELECT s.*, p.nombre as producto_nombre, u.nombre as usuario_nombre
                  FROM " . $this->table_name . " s
                  LEFT JOIN productos p ON s.producto_id = p.id
                  LEFT JOIN usuarios u ON s.usuario_id = u.id
                  ORDER BY s.fecha_creacion DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT s.*, p.nombre as producto_nombre, u.nombre as usuario_nombre
                  FROM " . $this->table_name . " s
                  LEFT JOIN productos p ON s.producto_id = p.id
                  LEFT JOIN usuarios u ON s.usuario_id = u.id
                  WHERE s.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->producto_id = $row['producto_id'];
            $this->cantidad = $row['cantidad'];
            $this->motivo = $row['motivo'];
            $this->fecha_salida = $row['fecha_salida'];
            $this->observaciones = $row['observaciones'];
            $this->usuario_id = $row['usuario_id'];
            $this->fecha_creacion = $row['fecha_creacion'];
            return true;
        }
        return false;
    }

    private function checkStock() {
        $query = "SELECT stock_actual FROM productos WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->producto_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row && $row['stock_actual'] >= $this->cantidad) {
            return true;
        }
        return false;
    }

    private function updateStock($producto_id, $cantidad, $tipo) {
        if($tipo == 'salida') {
            $query = "UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?";
        } else {
            $query = "UPDATE productos SET stock_actual = stock_actual + ? WHERE id = ?";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $cantidad);
        $stmt->bindParam(2, $producto_id);
        return $stmt->execute();
    }
}
?>