<?php
class Movement {
    private $conn;
    private $table_name = "movimientos";

    public $id;
    public $producto_id;
    public $usuario_id;
    public $tipo_movimiento;
    public $cantidad;
    public $proveedor_id;
    public $justificacion;
    public $documento_referencia;
    public $fecha_movimiento;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET producto_id=:producto_id, usuario_id=:usuario_id, 
                     tipo_movimiento=:tipo_movimiento, cantidad=:cantidad,
                     proveedor_id=:proveedor_id, justificacion=:justificacion,
                     documento_referencia=:documento_referencia";
        
        $stmt = $this->conn->prepare($query);
        
        $this->producto_id = htmlspecialchars(strip_tags($this->producto_id));
        $this->usuario_id = htmlspecialchars(strip_tags($this->usuario_id));
        $this->tipo_movimiento = htmlspecialchars(strip_tags($this->tipo_movimiento));
        $this->cantidad = htmlspecialchars(strip_tags($this->cantidad));
        $this->proveedor_id = htmlspecialchars(strip_tags($this->proveedor_id));
        $this->justificacion = htmlspecialchars(strip_tags($this->justificacion));
        $this->documento_referencia = htmlspecialchars(strip_tags($this->documento_referencia));
        
        $stmt->bindParam(":producto_id", $this->producto_id);
        $stmt->bindParam(":usuario_id", $this->usuario_id);
        $stmt->bindParam(":tipo_movimiento", $this->tipo_movimiento);
        $stmt->bindParam(":cantidad", $this->cantidad);
        $stmt->bindParam(":proveedor_id", $this->proveedor_id);
        $stmt->bindParam(":justificacion", $this->justificacion);
        $stmt->bindParam(":documento_referencia", $this->documento_referencia);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            
            // Actualizar stock según el tipo de movimiento
            $this->updateStock();
            
            return true;
        }
        return false;
    }

    private function updateStock() {
        // Obtener stock actual
        $stockQuery = "SELECT cantidad_actual FROM stock WHERE producto_id = ?";
        $stockStmt = $this->conn->prepare($stockQuery);
        $stockStmt->bindParam(1, $this->producto_id);
        $stockStmt->execute();
        $stockRow = $stockStmt->fetch(PDO::FETCH_ASSOC);
        
        $stock_actual = $stockRow ? $stockRow['cantidad_actual'] : 0;
        
        // Calcular nuevo stock
        if($this->tipo_movimiento == 'entrada') {
            $nuevo_stock = $stock_actual + $this->cantidad;
        } else {
            $nuevo_stock = $stock_actual - $this->cantidad;
            if($nuevo_stock < 0) $nuevo_stock = 0;
        }
        
        // Actualizar stock
        $updateQuery = "UPDATE stock SET cantidad_actual = ? WHERE producto_id = ?";
        $updateStmt = $this->conn->prepare($updateQuery);
        $updateStmt->bindParam(1, $nuevo_stock);
        $updateStmt->bindParam(2, $this->producto_id);
        $updateStmt->execute();
    }
    
    // LEER movimientos de un proyecto
    public function readByProject($proyecto_id) {
        // Esta consulta une movimientos con productos para filtrar por el proyecto_id del producto
        $query = "SELECT m.id, m.producto_id, m.tipo_movimiento, m.cantidad, m.fecha_movimiento 
                  FROM " . $this->table_name . " m
                  INNER JOIN productos p ON m.producto_id = p.id
                  WHERE p.proyecto_id = :proyecto_id
                  ORDER BY m.fecha_movimiento DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proyecto_id', $proyecto_id);
        $stmt->execute();
        return $stmt;
    }

    public function read($producto_id = null, $tipo = null) {
        $query = "SELECT m.*, p.nombre as producto_nombre, p.codigo, 
                         u.nombre as usuario_nombre, pr.nombre as proveedor_nombre 
                 FROM " . $this->table_name . " m 
                 LEFT JOIN productos p ON m.producto_id = p.id 
                 LEFT JOIN usuarios u ON m.usuario_id = u.id 
                 LEFT JOIN proveedores pr ON m.proveedor_id = pr.id 
                 WHERE 1=1";
        
        if($producto_id) {
            $query .= " AND m.producto_id = :producto_id";
        }
        
        if($tipo) {
            $query .= " AND m.tipo_movimiento = :tipo";
        }
        
        $query .= " ORDER BY m.fecha_movimiento DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if($producto_id) {
            $stmt->bindParam(':producto_id', $producto_id);
        }
        
        if($tipo) {
            $stmt->bindParam(':tipo', $tipo);
        }
        
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT m.*, p.nombre as producto_nombre, p.codigo, 
                         u.nombre as usuario_nombre, pr.nombre as proveedor_nombre 
                 FROM " . $this->table_name . " m 
                 LEFT JOIN productos p ON m.producto_id = p.id 
                 LEFT JOIN usuarios u ON m.usuario_id = u.id 
                 LEFT JOIN proveedores pr ON m.proveedor_id = pr.id 
                 WHERE m.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->producto_id = $row['producto_id'];
            $this->usuario_id = $row['usuario_id'];
            $this->tipo_movimiento = $row['tipo_movimiento'];
            $this->cantidad = $row['cantidad'];
            $this->proveedor_id = $row['proveedor_id'];
            $this->justificacion = $row['justificacion'];
            $this->documento_referencia = $row['documento_referencia'];
            $this->fecha_movimiento = $row['fecha_movimiento'];
            return true;
        }
        return false;
    }

    public function getMovementsByDateRange($fecha_inicio, $fecha_fin) {
        $query = "SELECT m.*, p.nombre as producto_nombre, p.codigo, 
                         u.nombre as usuario_nombre, pr.nombre as proveedor_nombre 
                 FROM " . $this->table_name . " m 
                 LEFT JOIN productos p ON m.producto_id = p.id 
                 LEFT JOIN usuarios u ON m.usuario_id = u.id 
                 LEFT JOIN proveedores pr ON m.proveedor_id = pr.id 
                 WHERE DATE(m.fecha_movimiento) BETWEEN ? AND ? 
                 ORDER BY m.fecha_movimiento DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $fecha_inicio);
        $stmt->bindParam(2, $fecha_fin);
        $stmt->execute();
        return $stmt;
    }
}
?>