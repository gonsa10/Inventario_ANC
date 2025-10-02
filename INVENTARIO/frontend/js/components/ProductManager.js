class ProductManager {
    constructor() {
        this.apiBaseUrl = '/INVENTARIO/backend/api/';
        this.proyecto_id = null; // El ID del proyecto activo
        this.products = [];
    }

    // Cargar productos desde la API para el proyecto actual
    async loadProducts() {
        if (!this.proyecto_id) {
            this.renderTable([]); // Limpia la tabla si no hay proyecto
            return;
        }
        try {
            const response = await fetch(`${this.apiBaseUrl}products/?proyecto_id=${this.proyecto_id}`);
            const data = await response.json();
            this.products = response.ok ? (data.records || []) : [];
            this.renderTable(this.products);
        } catch (error) {
            console.error("Error al cargar productos:", error);
            this.renderTable([]);
        }
    }

    // "Dibuja" los productos en la tabla HTML
    renderTable(products) {
        const tbody = document.getElementById('tablaProductos');
        if (!tbody) return;

        if (products.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6">No hay productos en este proyecto.</td></tr>`;
            return;
        }

        tbody.innerHTML = products.map(p => `
            <tr>
                <td>${p.codigo}</td>
                <td>${p.nombre}</td>
                <td>${p.categoria_nombre || 'N/A'}</td>
                <td>S/. ${parseFloat(p.precio_unitario || 0).toFixed(2)}</td>
                <td class="${p.cantidad_actual <= p.stock_minimo ? 'text-danger' : ''}">${p.cantidad_actual || 0}</td>
                <td>
                    <button class="btn btn-sm" onclick="productManager.handleEdit(${p.id})">Editar</button>
                    <button class="btn btn-sm btn-danger" onclick="productManager.handleDelete(${p.id})">Eliminar</button>
                </td>
            </tr>
        `).join('');
    }

    // Maneja el clic en el botón "Nuevo Producto"
    handleNew() {
        // Aquí iría la lógica para mostrar un formulario/modal de creación
        alert('Funcionalidad "Nuevo Producto" en construcción.');
    }

    // Maneja el clic en "Editar"
    handleEdit(id) {
        const product = this.products.find(p => p.id == id);
        // Aquí iría la lógica para mostrar un formulario/modal con los datos de 'product'
        alert(`Editando producto: ${product.nombre}`);
    }

    // Maneja el clic en "Eliminar"
    handleDelete(id) {
        const product = this.products.find(p => p.id == id);
        if (confirm(`¿Estás seguro de que quieres eliminar "${product.nombre}"?`)) {
            // Aquí iría la llamada a la API con el método DELETE
            alert(`Eliminando producto: ${product.nombre}`);
        }
    }
}