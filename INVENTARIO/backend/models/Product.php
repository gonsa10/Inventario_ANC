<?php
class Product {
    private $conn;
    private $table_name = "productos";

    // Propiedades del objeto
    public $id, $proyecto_id, $categoria_id, $codigo, $nombre, $descripcion, $unidad_medida, $precio_unitario, $stock_minimo;
    
    public function __construct($db) {
        $this->conn = $db;
    }

    // LEER todos los productos de un proyecto específico
    public function readByProject($proyecto_id) {
        $query = "SELECT p.id, p.codigo, p.nombre, p.descripcion, p.stock_minimo, p.precio_unitario,
                    c.id as categoria_id, c.nombre as categoria_nombre, 
                    s.cantidad_actual 
                  FROM " . $this->table_name . " p
                  LEFT JOIN categorias c ON p.categoria_id = c.id
                  LEFT JOIN stock s ON p.id = s.producto_id
                  WHERE p.proyecto_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $proyecto_id);
        $stmt->execute();
        return $stmt;
    }

    // CREAR un nuevo producto
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET proyecto_id=:proyecto_id, categoria_id=:categoria_id, codigo=:codigo, 
                      nombre=:nombre, descripcion=:descripcion, stock_minimo=:stock_minimo, precio_unitario=:precio_unitario";
        
        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->proyecto_id = htmlspecialchars(strip_tags($this->proyecto_id));
        $this->categoria_id = htmlspecialchars(strip_tags($this->categoria_id));
        $this->codigo = htmlspecialchars(strip_tags($this->codigo));
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
        $this->stock_minimo = htmlspecialchars(strip_tags($this->stock_minimo));
        $this->precio_unitario = htmlspecialchars(strip_tags($this->precio_unitario));

        // Vincular datos
        $stmt->bindParam(":proyecto_id", $this->proyecto_id);
        $stmt->bindParam(":categoria_id", $this->categoria_id);
        $stmt->bindParam(":codigo", $this->codigo);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":stock_minimo", $this->stock_minimo);
        $stmt->bindParam(":precio_unitario", $this->precio_unitario);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            // Crear su registro correspondiente en la tabla de stock
            $stockQuery = "INSERT INTO stock (producto_id, cantidad_actual) VALUES (:producto_id, 0)";
            $stockStmt = $this->conn->prepare($stockQuery);
            $stockStmt->bindParam(":producto_id", $this->id);
            $stockStmt->execute();
            return true;
        }
        return false;
    }

    // ACTUALIZAR un producto existente
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET categoria_id=:categoria_id, codigo=:codigo, nombre=:nombre, 
                      descripcion=:descripcion, stock_minimo=:stock_minimo, precio_unitario=:precio_unitario
                  WHERE id=:id";
        
        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->categoria_id = htmlspecialchars(strip_tags($this->categoria_id));
        $this->codigo = htmlspecialchars(strip_tags($this->codigo));
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
        $this->stock_minimo = htmlspecialchars(strip_tags($this->stock_minimo));
        $this->precio_unitario = htmlspecialchars(strip_tags($this->precio_unitario));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Vincular datos
        $stmt->bindParam(":categoria_id", $this->categoria_id);
        $stmt->bindParam(":codigo", $this->codigo);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":stock_minimo", $this->stock_minimo);
        $stmt->bindParam(":precio_unitario", $this->precio_unitario);
        $stmt->bindParam(":id", $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // ELIMINAR un producto
    public function delete() {

        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->id = htmlspecialchars(strip_tags($this->id));
        
        $stmt->bindParam(":id", $this->id);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>