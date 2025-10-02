class CategoryManager {
    constructor() {
        this.apiBaseUrl = '/INVENTARIO/backend/api/categories/';
        this.proyecto_id = null;
        this.categories = [];
    }

    async loadCategories() {
        if (!this.proyecto_id) {
            this.renderTable([]);
            return;
        }
        try {
            const response = await fetch(`${this.apiBaseUrl}?proyecto_id=${this.proyecto_id}`);
            const data = await response.json();
            this.categories = response.ok ? (data.records || []) : [];
            this.renderTable(this.categories);
        } catch (error) {
            console.error("Error al cargar categorías:", error);
            this.renderTable([]);
        }
    }

    renderTable(categories) {
        const tbody = document.getElementById('tablaCategorias');
        if (!tbody) return;

        if (categories.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3">No hay categorías para este proyecto.</td></tr>`;
            return;
        }

        tbody.innerHTML = categories.map(cat => `
            <tr>
                <td>${cat.nombre}</td>
                <td>${cat.descripcion}</td>
                <td>
                    <button class="btn btn-sm" onclick="categoryManager.handleEdit(${cat.id})">Editar</button>
                    <button class="btn btn-sm btn-danger" onclick="categoryManager.handleDelete(${cat.id})">Eliminar</button>
                </td>
            </tr>
        `).join('');
    }

    handleNew() {
        alert('Funcionalidad "Nueva Categoría" en construcción.');
    }

    handleEdit(id) {
        const category = this.categories.find(c => c.id == id);
        alert(`Editando categoría: ${category.nombre}`);
    }

    handleDelete(id) {
        const category = this.categories.find(c => c.id == id);
        if (confirm(`¿Estás seguro de que quieres eliminar la categoría "${category.nombre}"?`)) {
            alert(`Eliminando categoría: ${category.nombre}`);
        }
    }
}