<?php
class Supplier {
    private $conn;
    private $table_name = "proveedores";

    // Propiedades del objeto
    public $id;
    public $proyecto_id;
    public $nombre;
    public $ruc;
    public $persona_contacto;
    public $email_contacto;
    public $telefono_contacto;

    public function __construct($db) {
        $this->conn = $db;
    }

    // LEER todos los proveedores de un proyecto
    public function readByProject($proyecto_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE proyecto_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $proyecto_id);
        $stmt->execute();
        
        return $stmt;
    }

    // CREAR un nuevo proveedor
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET proyecto_id=:proyecto_id, nombre=:nombre, ruc=:ruc,
                      persona_contacto=:persona_contacto, email_contacto=:email_contacto, 
                      telefono_contacto=:telefono_contacto";
        
        $stmt = $this->conn->prepare($query);
        
        // Limpiar datos
        $this->proyecto_id = htmlspecialchars(strip_tags($this->proyecto_id));
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->ruc = htmlspecialchars(strip_tags($this->ruc));
        $this->persona_contacto = htmlspecialchars(strip_tags($this->persona_contacto));
        $this->email_contacto = htmlspecialchars(strip_tags($this->email_contacto));
        $this->telefono_contacto = htmlspecialchars(strip_tags($this->telefono_contacto));
        
        // Vincular datos
        $stmt->bindParam(":proyecto_id", $this->proyecto_id);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":ruc", $this->ruc);
        $stmt->bindParam(":persona_contacto", $this->persona_contacto);
        $stmt->bindParam(":email_contacto", $this->email_contacto);
        $stmt->bindParam(":telefono_contacto", $this->telefono_contacto);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // ACTUALIZAR un proveedor existente
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET nombre=:nombre, ruc=:ruc, persona_contacto=:persona_contacto, 
                      email_contacto=:email_contacto, telefono_contacto=:telefono_contacto
                  WHERE id=:id";
        
        $stmt = $this->conn->prepare($query);
        
        // Limpiar datos
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->ruc = htmlspecialchars(strip_tags($this->ruc));
        $this->persona_contacto = htmlspecialchars(strip_tags($this->persona_contacto));
        $this->email_contacto = htmlspecialchars(strip_tags($this->email_contacto));
        $this->telefono_contacto = htmlspecialchars(strip_tags($this->telefono_contacto));
        $this->id = htmlspecialchars(strip_tags($this->id));
        
        // Vincular datos
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":ruc", $this->ruc);
        $stmt->bindParam(":persona_contacto", $this->persona_contacto);
        $stmt->bindParam(":email_contacto", $this->email_contacto);
        $stmt->bindParam(":telefono_contacto", $this->telefono_contacto);
        $stmt->bindParam(":id", $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // ELIMINAR un proveedor
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->id = htmlspecialchars(strip_tags($this->id));
        
        $stmt->bindParam(":id", $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>