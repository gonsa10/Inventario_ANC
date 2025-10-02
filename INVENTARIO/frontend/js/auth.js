class AuthManager {
    constructor() {
        this.baseURL = '/INVENTARIO/backend/api/auth/';
        this.init();
    }

    init() {
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }
        
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => this.handleRegister(e));
        }
    }

    async handleLogin(event) {
        event.preventDefault();
        
        const username = document.getElementById('loginUsername').value;
        const password = document.getElementById('loginPassword').value;
        
        if (!username || !password) {
            this.showMessage('Por favor completa todos los campos', 'error');
            return;
        }
        
        try {
            const response = await fetch(`${this.baseURL}login.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, password })
            });
            
            const data = await response.json();
            
            if (response.ok) {
                localStorage.setItem('user', JSON.stringify(data.user));
                this.showMessage('Login exitoso, redirigiendo...', 'success');
                setTimeout(() => { window.location.href = 'index.html'; }, 1000);
            } else {
                this.showMessage(data.message || 'Error en el login', 'error');
            }
        } catch (error) {
            console.error('Error en handleLogin:', error);
            this.showMessage('Error de conexión. Revisa la consola (F12).', 'error');
        }
    }

    async handleRegister(event) {
        event.preventDefault();
        
        const formData = {
            nombre: document.getElementById('registerNombre').value,
            apellido: document.getElementById('registerApellido').value,
            username: document.getElementById('registerUsername').value, // CORREGIDO
            email: document.getElementById('registerEmail').value,
            password: document.getElementById('registerPassword').value,
            rol: document.getElementById('registerRol').value
        };
        
        const confirmPassword = document.getElementById('confirmPassword').value;
        if (formData.password !== confirmPassword) {
            this.showMessage('Las contraseñas no coinciden', 'error');
            return;
        }
        
        try {
            const response = await fetch(`${this.baseURL}register.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            });
            
            const data = await response.json();

            if (response.ok) {
                this.showMessage('Usuario registrado. Ya puedes iniciar sesión.', 'success');
                setTimeout(() => { showTab('login'); }, 2000);
            } else {
                this.showMessage(data.message || 'Error en el registro', 'error');
            }
        } catch (error) {
            console.error('Error en handleRegister:', error);
            this.showMessage('Error de conexión al registrar. Revisa la consola (F12).', 'error');
        }
    }

    showMessage(message, type) {
        const messageDiv = document.getElementById('message');
        if (messageDiv) {
            messageDiv.textContent = message;
            messageDiv.className = `message ${type} show`;
            
            setTimeout(() => {
                messageDiv.className = `message ${type}`;
            }, 4000);
        }
    }
}

// Función auxiliar para cambiar entre pestañas
function showTab(tabName) {
    document.querySelectorAll('.auth-form').forEach(form => form.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    
    const formToShow = document.getElementById(`${tabName}Form`);
    const btnToActivate = document.querySelector(`button[onclick="showTab('${tabName}')"]`);

    if(formToShow) formToShow.classList.add('active');
    if(btnToActivate) btnToActivate.classList.add('active');
    
    const messageDiv = document.getElementById('message');
    if (messageDiv) messageDiv.className = 'message';
}

// Inicializar el manejador de autenticación cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    new AuthManager();
    showTab('login'); // Mostrar la pestaña de login por defecto
});