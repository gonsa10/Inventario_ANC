<?php
class User {
    private $conn;
    private $table_name = "usuarios";
    
    public $id;
    public $nombre;
    public $apellido;
    public $usuario;
    public $email;
    public $password;
    public $rol;
    
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Lee todos los usuarios de la base de datos.
     */
    public function read() {
        $query = "SELECT id, nombre, apellido, usuario, email, rol, fecha_registro FROM " . $this->table_name . " ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
    
    /**
     * Crea un nuevo usuario en la base de datos.
     */
    public function create() {
        // La consulta debe coincidir exactamente con los nombres de las columnas en tu base de datos
        $query = "INSERT INTO " . $this->table_name . " 
                  SET nombre=:nombre, apellido=:apellido, usuario=:usuario, 
                      email=:email, contrasena_hash=:contrasena_hash, rol=:rol";
        
        $stmt = $this->conn->prepare($query);
        
        // Limpiar los datos para evitar inyección de código
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->apellido = htmlspecialchars(strip_tags($this->apellido));
        $this->usuario = htmlspecialchars(strip_tags($this->usuario));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->rol = htmlspecialchars(strip_tags($this->rol));
        
        // Hashear la contraseña antes de guardarla
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
        
        // Vincular los parámetros a la consulta
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":apellido", $this->apellido);
        $stmt->bindParam(":usuario", $this->usuario);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":contrasena_hash", $hashed_password);
        $stmt->bindParam(":rol", $this->rol);
        
        // Ejecutar la consulta
        if($stmt->execute()) {
            return true;
        }
        
        return false;
    }

    /**
     * Verifica si un usuario o email ya existen. Es más eficiente que contar todos los registros.
     */
    public function userExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE usuario = :usuario OR email = :email LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        
        // Limpiar datos
        $this->usuario = htmlspecialchars(strip_tags($this->usuario));
        $this->email = htmlspecialchars(strip_tags($this->email));
        
        // Vincular parámetros
        $stmt->bindParam(':usuario', $this->usuario);
        $stmt->bindParam(':email', $this->email);
        
        $stmt->execute();
        
        // Si rowCount() es mayor que 0, significa que encontró al menos un registro.
        if($stmt->rowCount() > 0) {
            return true;
        }
        
        return false;
    }

    /**
     * Autentica a un usuario por su nombre de usuario/email y contraseña.
     */
    public function loginByUsernameOrEmail($loginField, $password) {
        $query = "SELECT id, nombre, apellido, usuario, email, contrasena_hash, rol 
                  FROM " . $this->table_name . " 
                  WHERE (usuario = :loginField OR email = :loginField) 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':loginField', $loginField);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verifica si se encontró un usuario y si la contraseña coincide con el hash guardado
        if($row && password_verify($password, $row['contrasena_hash'])) {
            $this->id = $row['id'];
            $this->nombre = $row['nombre'];
            $this->apellido = $row['apellido'];
            $this->usuario = $row['usuario'];
            $this->email = $row['email'];
            $this->rol = $row['rol'];
            return true;
        }
        return false;
    }
}
?>