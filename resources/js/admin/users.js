/**
 * ============================================
 * USERS MODULE - Gestión de Usuarios
 * ============================================
 * 
 * Funcionalidades:
 * - Listar usuarios con filtros
 * - Crear nuevos usuarios
 * - Editar usuarios existentes
 * - Eliminar usuarios
 * - Asignar grupos a usuarios
 * - Gestionar cuotas personalizadas de almacenamiento
 * 
 * @module admin/users
 * @version 1.0.0
 */

// Variables globales
const API_URL = window.API_URL;
const appData = window.appData;
const showAlert = window.showAlert;
const formatBytes = window.formatBytes;

/**
 * Inicializar el módulo
 */
export async function initUsersModule() {
    // Cargar datos iniciales
    await loadRoles();
    await loadUsers();
    
    // Configurar event listeners
    setupEventListeners();
    
    // Escuchar cambios de pestaña
    window.addEventListener('tab-changed', (e) => {
        if (e.detail.tab === 'users') {
            loadUsers();
        }
    });
}

/**
 * Configuración de eventos
 */
function setupEventListeners() {
    // Botón "Nuevo Usuario"
    document.querySelector('[data-modal="user"]')?.addEventListener('click', () => {
        openUserModal();
    });
    
    // Acciones en la tabla de usuarios (delegación de eventos)
    document.getElementById('usersContainer')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-user-action]');
        if (!btn) return;

        const action = btn.dataset.userAction;
        const userId = parseInt(btn.dataset.userId);

        switch (action) {
            case 'edit':
                const userData = JSON.parse(btn.dataset.userdata);
                editUser(userData);
                break;
            case 'assign-groups':
                openAssignGroupsModal(userId);
                break;
            case 'delete':
                await deleteUser(userId);
                break;
        }
    });
    
    // Formulario de usuario
    document.getElementById('userForm')?.addEventListener('submit', handleUserFormSubmit);
    
    // Cerrar modal
    document.querySelectorAll('[data-close-modal="user"]').forEach(btn => {
        btn.addEventListener('click', closeUserModal);
    });
    
    // Formulario de asignar grupos
    document.getElementById('assignGroupsForm')?.addEventListener('submit', handleAssignGroups);
    
    document.querySelectorAll('[data-close-modal="assignGroups"]').forEach(btn => {
        btn.addEventListener('click', closeAssignGroupsModal);
    });
}

/**
 * Carga los roles disponibles desde el backend
 */
async function loadRoles() {
    try {
        const response = await fetch(`${API_URL}/admin/users`, {
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            // Extraer roles únicos
            appData.roles = [...new Set(data.data.map(u => u.role))].map((role, index) => ({
                id: index + 1,
                name: role
            }));
            
            // Poblar select de roles
            const roleSelect = document.getElementById('userRole');
            if (roleSelect) {
                roleSelect.innerHTML = '<option value="">Seleccionar...</option>';
                appData.roles.forEach(role => {
                    roleSelect.innerHTML += `<option value="${role.id}">${role.name}</option>`;
                });
            }
        }
    } catch (error) {
        console.error('Error al cargar roles:', error);
    }
}

/**
 * Carga la lista de usuarios desde el backend
 */
async function loadUsers() {
    const container = document.getElementById('usersContainer');
    if (!container) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/users`, {
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        appData.users = data.data || [];
        
        if (data.success && data.data.length > 0) {
            container.innerHTML = renderUsersTable(data.data);
        } else {
            container.innerHTML = renderEmptyState();
        }
    } catch (error) {
        console.error('Error al cargar usuarios:', error);
        showAlert('Error al cargar usuarios', 'error');
    }
}

/**
 * Renderiza la tabla de usuarios
 * @param {Array} users - Lista de usuarios
 * @returns {string} HTML de la tabla
 */
function renderUsersTable(users) {
    return `
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b-2 border-gray-200">
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Usuario</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Email</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Rol</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Grupos</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Archivos</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Almacenamiento</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Estado</th>
                        <th class="text-right py-3 px-4 font-semibold text-gray-700">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${users.map(user => renderUserRow(user)).join('')}
                </tbody>
            </table>
        </div>
    `;
}

/**
 * Renderiza una fila de usuario
 * @param {Object} user - Datos del usuario
 * @returns {string} HTML de la fila
 */
function renderUserRow(user) {
    const groupsText = user.groups && user.groups.length > 0 
        ? user.groups.map(g => g.name || g).join(', ') 
        : '-';
    
    return `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
            <td class="py-3 px-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center mr-3">
                        <i class="fas fa-user text-indigo-600"></i>
                    </div>
                    <span class="font-medium text-gray-800">${user.name}</span>
                </div>
            </td>
            <td class="py-3 px-4 text-gray-600">${user.email}</td>
            <td class="py-3 px-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold ${user.role === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'}">
                    ${user.role}
                </span>
            </td>
            <td class="py-3 px-4 text-sm text-gray-600">${groupsText}</td>
            <td class="py-3 px-4 text-gray-600">${user.files_count}</td>
            <td class="py-3 px-4 text-sm text-gray-600">
                ${formatBytes(user.storage_used)} / ${formatBytes(user.storage_quota)}
            </td>
            <td class="py-3 px-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold ${user.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                    ${user.is_active ? 'Activo' : 'Inactivo'}
                </span>
            </td>
            <td class="py-3 px-4 text-right">
                <button data-user-action="edit" data-user-id="${user.id}" data-userdata='${JSON.stringify(user)}' 
                    class="text-indigo-600 hover:text-indigo-800 mr-2" title="Editar">
                    <i class="fas fa-edit"></i>
                </button>
                <button data-user-action="assign-groups" data-user-id="${user.id}" 
                    class="text-green-600 hover:text-green-800 mr-2" title="Asignar Grupos">
                    <i class="fas fa-users"></i>
                </button>
                <button data-user-action="delete" data-user-id="${user.id}" 
                    class="text-red-600 hover:text-red-800" title="Eliminar">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
}

/**
 * Renderiza el estado vacío cuando no hay usuarios
 * @returns {string} HTML del estado vacío
 */
function renderEmptyState() {
    return `
        <div class="text-center py-12">
            <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">No hay usuarios registrados</p>
        </div>
    `;
}

/**
 * Abre el modal para crear/editar usuario
 * @param {Object|null} userData - Datos del usuario a editar (null para crear nuevo)
 */
function openUserModal(userData = null) {
    const modal = document.getElementById('userModal');
    const form = document.getElementById('userForm');
    const quotaField = document.getElementById('userQuotaField');
    
    if (!modal || !form) return;
    
    modal.classList.remove('hidden');
    form.reset();
    
    if (userData) {
        // Modo edición
        document.getElementById('userModalTitle').textContent = 'Editar Usuario';
        document.getElementById('userId').value = userData.id;
        document.getElementById('userName').value = userData.name;
        document.getElementById('userEmail').value = userData.email;
        document.getElementById('userRole').value = userData.role_id;
        document.getElementById('userActive').checked = userData.is_active;
        
        document.getElementById('passwordField').innerHTML = `
            <label class="block text-sm font-medium text-gray-700 mb-2">Nueva Contraseña (opcional)</label>
            <input type="password" name="password" id="userPassword" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
        `;
        
        // Mostrar y cargar cuota personalizada
        quotaField?.classList.remove('hidden');
        if (userData.storage_quota) {
            document.getElementById('userQuotaMb').value = (userData.storage_quota / 1048576).toFixed(2);
            document.getElementById('userQuotaActive').checked = userData.quota_active || false;
        }
    } else {
        // Modo creación
        document.getElementById('userModalTitle').textContent = 'Nuevo Usuario';
        document.getElementById('userId').value = '';
        
        document.getElementById('passwordField').innerHTML = `
            <label class="block text-sm font-medium text-gray-700 mb-2">Contraseña</label>
            <input type="password"  name="password"  id="userPassword" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500" required>
        `;
        
        // Ocultar campo de cuota (se crea automáticamente)
        quotaField?.classList.add('hidden');
    }
}

/**
 * Cierra el modal de usuario
 */
function closeUserModal() {
    document.getElementById('userModal')?.classList.add('hidden');
}

/**
 * Abre el modal para editar usuario
 * @param {Object} userData - Datos del usuario
 */
function editUser(userData) {
    openUserModal(userData);
}

/**
 * Maneja el envío del formulario de usuario
 * @param {Event} e - Evento del formulario
 */
async function handleUserFormSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('userForm');
    window.clearFormErrors(form);
    
    const userId = document.getElementById('userId').value;
    const payload = {
        name: document.getElementById('userName').value,
        email: document.getElementById('userEmail').value,
        role_id: parseInt(document.getElementById('userRole').value),
        is_active: document.getElementById('userActive').checked
    };
    
    const password = document.getElementById('userPassword').value;
    if (password) {
        payload.password = password;
    }
    
    try {
        const url = userId ? `${API_URL}/admin/users/${userId}` : `${API_URL}/admin/users`;
        const method = userId ? 'PUT' : 'POST';
        
        const response = await fetch(url, {
            method,
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        
        const data = await response.json();

        // Manejar errores de validación: respuesta 422 estándar
        // O algunos endpoints que devuelven 200 con { errors: {...} }
        if (response.status === 422 || (response.status === 200 && data && data.errors)) {
            window.showFormErrors(form, data.errors || {});
            return;
        }

        if (data.success) {
            // Si está editando, actualizar cuota personalizada
            if (userId && !document.getElementById('userQuotaField').classList.contains('hidden')) {
                await updateUserQuota(userId);
            }
            
            showAlert(data.message, 'success');
            closeUserModal();
            await loadUsers();
        } else {
            showAlert(data.error || 'Error al guardar usuario', 'error');
        }
    } catch (error) {
        console.error('Error al guardar usuario:', error);
        showAlert('Error de conexión', 'error');
    }
}

/**
 * Actualiza la cuota personalizada de un usuario
 * @param {number} userId - ID del usuario
 */
async function updateUserQuota(userId) {
    const quotaMb = parseFloat(document.getElementById('userQuotaMb').value);
    const isActive = document.getElementById('userQuotaActive').checked;
    
    if (!quotaMb || quotaMb <= 0) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/users/${userId}/quota`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                quota_mb: quotaMb,
                is_active: isActive
            })
        });
        
        const data = await response.json();
        if (!data.success) {
            showAlert('Error al actualizar cuota del usuario', 'error');
        }
    } catch (error) {
        console.error('Error actualizando cuota:', error);
    }
}

/**
 * Elimina un usuario
 * @param {number} userId - ID del usuario a eliminar
 */
async function deleteUser(userId) {
    const ok = await window.confirmDialog({
        title: 'Eliminar usuario',
        text: '¿Estás seguro de eliminar este usuario? Esta acción no se puede deshacer.',
        confirmText: 'Sí, eliminar',
        cancelText: 'Cancelar'
    });

    if (!ok) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/users/${userId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message, 'success');
            await loadUsers();
        } else {
            showAlert(data.error || 'Error al eliminar usuario', 'error');
        }
    } catch (error) {
        console.error('Error al eliminar usuario:', error);
        showAlert('Error de conexión', 'error');
    }
}

/**
 * Abre el modal para asignar grupos a un usuario
 * @param {number} userId - ID del usuario
 */
async function openAssignGroupsModal(userId) {
    // Cargar grupos si no están cargados
    if (appData.groups.length === 0) {
        await loadGroups();
    }
    
    const userData = appData.users.find(u => u.id === userId);
    if (!userData) return;
    
    document.getElementById('assignUserId').value = userId;
    document.getElementById('assignUserName').value = userData.name;
    
    // Obtener IDs de grupos del usuario
    const userGroupIds = (userData.groups || []).map(g => g.id || g);
    
    // Renderizar checkboxes de grupos
    const container = document.getElementById('groupsCheckboxList');
    container.innerHTML = appData.groups.map(group => `
        <label class="flex items-center p-2 hover:bg-gray-50 rounded cursor-pointer">
            <input type="checkbox" name="groups[]" value="${group.id}" 
                ${userGroupIds.includes(group.id) ? 'checked' : ''} 
                class="mr-3 w-4 h-4 text-indigo-600">
            <span class="text-gray-700">${group.name}</span>
        </label>
    `).join('');
    
    document.getElementById('assignGroupsModal').classList.remove('hidden');
}

/**
 * Cierra el modal de asignación de grupos
 */
function closeAssignGroupsModal() {
    document.getElementById('assignGroupsModal')?.classList.add('hidden');
    document.getElementById('assignGroupsForm')?.reset();
}

/**
 * Maneja la asignación de grupos a un usuario
 * @param {Event} e - Evento del formulario
 */
async function handleAssignGroups(e) {
    e.preventDefault();
    
    const form = document.getElementById('assignGroupsForm');
    window.clearFormErrors(form);
    
    const userId = document.getElementById('assignUserId').value;
    const selectedGroups = Array.from(document.querySelectorAll('input[name="groups[]"]:checked'))
        .map(cb => parseInt(cb.value));
    
    try {
        const response = await fetch(`${API_URL}/admin/users/${userId}/groups`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ group_ids: selectedGroups })
        });
        
        const data = await response.json();
        
        // Manejar errores de validación inline
        if (response.status === 422 || (response.status === 200 && data && data.errors)) {
            window.showFormErrors(form, data.errors || {});
            return;
        }
        
        if (data.success) {
            showAlert('Grupos asignados exitosamente', 'success');
            closeAssignGroupsModal();
            await loadUsers();
        } else {
            showAlert(data.error || 'Error al asignar grupos', 'error');
        }
    } catch (error) {
        console.error('Error al asignar grupos:', error);
        showAlert('Error de conexión', 'error');
    }
}

/**
 * Carga los grupos disponibles (helper)
 */
async function loadGroups() {
    try {
        const response = await fetch(`${API_URL}/admin/groups`, {
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        if (data.success) {
            appData.groups = data.data || [];
        }
    } catch (error) {
        console.error('Error al cargar grupos:', error);
    }
}
