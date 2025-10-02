<?php
class Category {
    private $conn;
    private $table_name = "categorias";

    public $id;
    public $proyecto_id;
    public $nombre;
    public $descripcion;

    public function __construct($db) {
        $this->conn = $db;
    }

    // LEER categorías de un proyecto
    public function readByProject($proyecto_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE proyecto_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $proyecto_id);
        $stmt->execute();
        return $stmt;
    }

    // CREAR una categoría
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " SET proyecto_id=:proyecto_id, nombre=:nombre, descripcion=:descripcion";
        $stmt = $this->conn->prepare($query);

        $this->proyecto_id = htmlspecialchars(strip_tags($this->proyecto_id));
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));

        $stmt->bindParam(":proyecto_id", $this->proyecto_id);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);

        return $stmt->execute();
    }

    // ACTUALIZAR una categoría
    public function update() {
        $query = "UPDATE " . $this->table_name . " SET nombre=:nombre, descripcion=:descripcion WHERE id=:id";
        $stmt = $this->conn->prepare($query);

        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(':nombre', $this->nombre);
        $stmt->bindParam(':descripcion', $this->descripcion);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // ELIMINAR una categoría
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(1, $this->id);
        return $stmt->execute();
    }
}
?>