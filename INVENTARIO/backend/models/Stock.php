<?php
class Stock {
    private $conn;
    private $table_name = "stock";

    public $producto_id;
    public $cantidad_actual;
    public $ultima_actualizacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET producto_id=:producto_id, cantidad_actual=:cantidad_actual";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":producto_id", $this->producto_id);
        $stmt->bindParam(":cantidad_actual", $this->cantidad_actual);
        
        return $stmt->execute();
    }

    public function read() {
        $query = "SELECT s.*, p.nombre as producto_nombre, p.codigo, p.stock_minimo 
                 FROM " . $this->table_name . " s 
                 LEFT JOIN productos p ON s.producto_id = p.id 
                 ORDER BY p.nombre";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT s.*, p.nombre as producto_nombre, p.codigo, p.stock_minimo 
                 FROM " . $this->table_name . " s 
                 LEFT JOIN productos p ON s.producto_id = p.id 
                 WHERE s.producto_id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->producto_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->cantidad_actual = $row['cantidad_actual'];
            $this->ultima_actualizacion = $row['ultima_actualizacion'];
            return true;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET cantidad_actual=:cantidad_actual
                 WHERE producto_id=:producto_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":cantidad_actual", $this->cantidad_actual);
        $stmt->bindParam(":producto_id", $this->producto_id);
        
        return $stmt->execute();
    }

    public function updateStock($producto_id, $nueva_cantidad) {
        $query = "UPDATE " . $this->table_name . " 
                 SET cantidad_actual = :nueva_cantidad 
                 WHERE producto_id = :producto_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nueva_cantidad', $nueva_cantidad);
        $stmt->bindParam(':producto_id', $producto_id);
        
        return $stmt->execute();
    }

    public function getStockByProduct($producto_id) {
        $query = "SELECT cantidad_actual FROM " . $this->table_name . " WHERE producto_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $producto_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['cantidad_actual'] : 0;
    }

    public function getLowStock() {
        $query = "SELECT s.*, p.nombre as producto_nombre, p.codigo, p.stock_minimo 
                 FROM " . $this->table_name . " s 
                 LEFT JOIN productos p ON s.producto_id = p.id 
                 WHERE s.cantidad_actual <= p.stock_minimo 
                 ORDER BY s.cantidad_actual ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?>