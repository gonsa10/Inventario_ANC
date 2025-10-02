document.addEventListener('DOMContentLoaded', () => {
    const API_BASE_URL = '/INVENTARIO/backend/api'; // Asegúrate que esta ruta es correcta

    // --- VARIABLES GLOBALES ---
    let currentProjectId = null;
    let projects = [];

    // --- SELECTORES DEL DOM ---
    const sidebar = document.getElementById('sidebar');
    const menu = document.getElementById('menu');
    const projectsListContainer = document.getElementById('proyectos-lista');
    const topbarTitle = document.querySelector('.topbar__title');

    // --- INICIALIZACIÓN DE MANAGERS ---
    window.productManager = new ProductManager();
    window.categoryManager = new CategoryManager();
    window.userManager = new UserManager();

    async function initializeApp() {
        const user = JSON.parse(localStorage.getItem('user') || 'null');
        if (!user) {
            window.location.href = 'login.html';
            return;
        }

        setupEventListeners();
        await loadAndRenderProjects();
        showGeneralDashboard();
        
        await updateGeneralDashboardMetrics(); 
    }

    // =================================================================
    // NAVEGACIÓN Y VISTAS PRINCIPALES
    // =================================================================

    function showGeneralDashboard() {
        currentProjectId = null;
        topbarTitle.textContent = 'Sistema de Inventario';
        document.getElementById('proyecto-submenus').style.display = 'none';
        menu.querySelectorAll('.menu__item.active').forEach(item => item.classList.remove('active'));
        
        const dashboardLink = menu.querySelector('[data-target="dashboard"]');
        if(dashboardLink) dashboardLink.classList.add('active');

        showSection('dashboard-general');
    }

    function selectProject(projectId) {
        currentProjectId = parseInt(projectId);
        // --- LÍNEA CORREGIDA ---
        // Usamos '==' en lugar de '===' para ignorar la diferencia entre texto y número.
        const project = projects.find(p => p.id == currentProjectId); 
        
        if (!project) {
            console.error(`Proyecto con ID ${projectId} no encontrado.`);
            showGeneralDashboard();
            return;
        };

        document.getElementById('proyecto-actual-nombre').textContent = project.nombre;
        topbarTitle.textContent = `Sistema de Inventario - ${project.nombre}`;
        document.getElementById('dashboard-title').textContent = `Dashboard - ${project.nombre}`;
        document.getElementById('proyecto-submenus').style.display = 'block';

        menu.querySelectorAll('.menu__item.active').forEach(item => item.classList.remove('active'));
        const projectLink = menu.querySelector(`[data-project="${projectId}"]`);
        if (projectLink) projectLink.classList.add('active');

        if (window.productManager) window.productManager.proyecto_id = currentProjectId;
        if (window.categoryManager) window.categoryManager.proyecto_id = currentProjectId;

        updateDashboardMetrics(currentProjectId);
        showSection('dashboard');
    }

    // =================================================================
    // CARGA DE DATOS REALES DESDE LA API
    // =================================================================
    
    async function loadAndRenderProjects() {
        try {
            const response = await fetch(`${API_BASE_URL}/projects/`);
            if (!response.ok) throw new Error(`Error al cargar proyectos: ${response.statusText}`);
            
            const data = await response.json();
            projects = data.records || [];
            
            if (projectsListContainer) {
                if (projects.length > 0) {
                    projectsListContainer.innerHTML = projects.map(project => `
                        <a href="#" class="menu__item submenu__item" data-project="${project.id}">
                            <span>${project.nombre}</span>
                        </a>
                    `).join('');
                } else {
                    projectsListContainer.innerHTML = `<span class="submenu__item--empty">No hay proyectos</span>`;
                }
            }
        } catch (error) {
            console.error('Error en loadAndRenderProjects:', error);
            showNotification('No se pudieron cargar los proyectos.', 'error');
        }
    }

    async function updateDashboardMetrics(projectId) {
        if (!projectId) return;

        try {
            const [productsRes, movementsRes] = await Promise.all([
                fetch(`${API_BASE_URL}/products/?proyecto_id=${projectId}`),
                fetch(`${API_BASE_URL}/movements/?proyecto_id=${projectId}`)
            ]);

            const productsData = await productsRes.json();
            const movementsData = await movementsRes.json();

            const products = productsData.records || [];
            const movements = movementsData.records || [];

            const stockBajo = products.filter(p => (p.cantidad_actual || 0) <= (p.stock_minimo || 0)).length;
            const today = new Date().toISOString().split('T')[0];
            const movimientosHoy = movements.filter(m => m.fecha && m.fecha.startsWith(today)).length;
            
            document.getElementById('metricProductos').textContent = String(products.length);
            document.getElementById('metricStockBajo').textContent = String(stockBajo);
            document.getElementById('metricMovimientos').textContent = String(movimientosHoy);

        } catch (error) {
            console.error("Error al obtener métricas de la API:", error);
            showNotification('Error al cargar datos del proyecto.', 'error');
            document.getElementById('metricProductos').textContent = "Error";
            document.getElementById('metricStockBajo').textContent = "Error";
            document.getElementById('metricMovimientos').textContent = "Error";
        }
    }
    
    // =================================================================
    // CÁLCULO Y RENDERIZADO DEL DASHBOARD GENERAL
    // =================================================================
    async function updateGeneralDashboardMetrics() {
        try {
            const [productsRes, movementsRes] = await Promise.all([
                fetch(`${API_BASE_URL}/products/`),
                fetch(`${API_BASE_URL}/movements/`)
            ]);

            if (!productsRes.ok || !movementsRes.ok) {
                throw new Error('Error al obtener los datos generales.');
            }

            const productsData = await productsRes.json();
            const movementsData = await movementsRes.json();

            const allProducts = productsData.records || [];
            const allMovements = movementsData.records || [];

            const totalProyectos = projects.length;
            const totalProductos = allProducts.length;
            const totalAlertas = allProducts.filter(p => (p.cantidad_actual || 0) <= (p.stock_minimo || 0)).length;

            const today = new Date().toISOString().split('T')[0];
            const totalMovimientosHoy = allMovements.filter(m => m.fecha && m.fecha.startsWith(today)).length;
            
            document.getElementById('metricTotalProyectos').textContent = String(totalProyectos);
            document.getElementById('metricTotalProductos').textContent = String(totalProductos);
            document.getElementById('metricTotalMovimientos').textContent = String(totalMovimientosHoy);
            document.getElementById('metricTotalAlertas').textContent = String(totalAlertas);

        } catch (error) {
            console.error("Error al actualizar métricas generales:", error);
            showNotification('No se pudieron cargar las métricas generales.', 'error');
        }
    }

    // =================================================================
    // GESTIÓN DE PROYECTOS Y EVENTOS
    // =================================================================
    
    async function createNewProject() {
        const projectName = prompt('Ingresa el nombre del nuevo proyecto:');
        if (!projectName || projectName.trim() === '') return;
        
        try {
            const response = await fetch(`${API_BASE_URL}/projects/`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nombre: projectName.trim() })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message);
            
            showNotification(`Proyecto "${projectName}" creado exitosamente.`, 'success');
            await loadAndRenderProjects();
            await updateGeneralDashboardMetrics();
            const newProject = projects.find(p => p.nombre === projectName.trim());
            if (newProject) selectProject(newProject.id);

        } catch (error) {
            showNotification(`Error al crear el proyecto: ${error.message}`, 'error');
        }
    }

    async function editCurrentProject() {
        if (!currentProjectId) return;
        const project = projects.find(p => p.id === currentProjectId);
        if (!project) return;

        const newProjectName = prompt('Editar nombre del proyecto:', project.nombre);
        if (!newProjectName || newProjectName.trim() === '' || newProjectName.trim() === project.nombre) return;
        
        try {
            const response = await fetch(`${API_BASE_URL}/projects/`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: currentProjectId, nombre: newProjectName.trim() })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message);
            
            showNotification('Proyecto actualizado correctamente.', 'success');
            await loadAndRenderProjects();
            selectProject(currentProjectId);
        } catch (error) {
            showNotification(`Error al actualizar el proyecto: ${error.message}`, 'error');
        }
    }

    function setupEventListeners() {
        document.body.addEventListener('click', (e) => {
            const target = e.target;
            
            if (target.closest('#toggleSidebar')) { sidebar.classList.toggle('open'); }
            const menuGroupHeader = target.closest('.menu__group-header');
            if (menuGroupHeader) { e.preventDefault(); toggleAccordion(menuGroupHeader); return; }
            const menuItem = target.closest('.menu__item');
            if (menuItem) { e.preventDefault(); handleMenuItemClick(menuItem); return; }
            if (target.closest('.back-to-dashboard')) { e.preventDefault(); if(currentProjectId) selectProject(currentProjectId); }
            if (target.closest('#btn-edit-project')) { editCurrentProject(); }
        });
    }

    function handleMenuItemClick(link) {
        const projectId = link.dataset.project;
        const sectionId = link.dataset.target;
        const action = link.dataset.action;

        if (link.id === 'btn-nuevo-proyecto') { createNewProject(); return; }
        if (action === 'logout') { handleLogout(); return; }

        if (projectId) { selectProject(projectId); } 
        else if (sectionId) {
            if (sectionId === 'dashboard') { showGeneralDashboard(); } 
            else { handleSectionNavigation(sectionId, link); }
        }
        
        if (window.matchMedia('(max-width: 920px)').matches) {
            sidebar.classList.remove('open');
        }
    }
    
    function handleSectionNavigation(sectionId, link) {
        // Desactivar TODOS los elementos activos, tanto items como headers de grupo.
        menu.querySelectorAll('.menu__item.active').forEach(item => item.classList.remove('active'));
        menu.querySelectorAll('.menu__group-header.active').forEach(header => header.classList.remove('active'));

        // Activar el link clickeado
        link.classList.add('active');

        // Si es una sección principal (como Usuarios), oculta el submenú de proyecto y cierra los acordeones
        if (['usuarios', 'configuracion', 'ayuda'].includes(sectionId)) {
            document.getElementById('proyecto-submenus').style.display = 'none';
            document.querySelectorAll('.menu__submenu.open').forEach(submenu => submenu.classList.remove('open'));
        }
        
        showSection(sectionId);

        // Cargar datos de la sección
        if (sectionId === 'usuarios' && window.userManager) {
            window.userManager.loadUsers();
        }
        if (currentProjectId) {
            if (sectionId === 'productos' && window.productManager) window.productManager.loadProducts();
            if (sectionId === 'categorias' && window.categoryManager) window.categoryManager.loadCategories();
        }
    }
    
    function toggleAccordion(header) {
        const submenu = header.nextElementSibling;
        submenu.classList.toggle('open');
        header.classList.toggle('active');
    }

    function showSection(sectionId) {
        document.querySelectorAll('.section').forEach(sec => sec.classList.remove('visible'));
        const sectionEl = document.getElementById(sectionId);
        if (sectionEl) {
            sectionEl.classList.add('visible');
        } else {
            console.warn(`La sección con id "${sectionId}" no fue encontrada.`);
        }
    }

    function handleLogout() {
        if (confirm('¿Estás seguro de que quieres cerrar sesión?')) {
            localStorage.removeItem('user');
            showNotification('Sesión cerrada. Redirigiendo...', 'info');
            setTimeout(() => {
                window.location.href = 'login.html';
            }, 1500);
        }
    }
    
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        document.body.appendChild(notification);
        setTimeout(() => notification.classList.add('show'), 10);
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 500);
        }, 3000);
    }

    initializeApp();
});