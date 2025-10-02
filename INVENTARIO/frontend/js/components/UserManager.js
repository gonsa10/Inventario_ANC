class UserManager {
    constructor() {
        this.apiBaseUrl = '/INVENTARIO/backend/api/users/';
        this.users = [];
    }

    async loadUsers() {
        try {
            const response = await fetch(this.apiBaseUrl);
            const data = await response.json();
            this.users = response.ok ? (data.records || []) : [];
            this.renderTable(this.users);
        } catch (error) {
            console.error("Error al cargar usuarios:", error);
            this.renderTable([]);
        }
    }

    renderTable(users) {
        const tbody = document.getElementById('tablaUsuarios');
        if (!tbody) return;

        if (users.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5">No hay usuarios registrados en el sistema.</td></tr>`;
            return;
        }

        tbody.innerHTML = users.map(user => `
            <tr>
                <td>${user.nombre} ${user.apellido}</td>
                <td>${user.usuario}</td>
                <td>${user.email}</td>
                <td><span class="badge">${user.rol}</span></td>
                <td>
                    <button class="btn btn-sm">Editar</button>
                    <button class="btn btn-sm btn-danger">Eliminar</button>
                </td>
            </tr>
        `).join('');
    }
}