/**
 * ============================================
 * GROUPS MODULE - Gestión de Grupos
 * ============================================
 * 
 * Funcionalidades:
 * - Listar grupos de usuarios
 * - Crear nuevos grupos
 * - Editar grupos existentes
 * - Eliminar grupos
 * - Ver miembros de cada grupo
 * 
 * @module admin/groups
 * @version 1.0.0
 */

// Variables globales
const API_URL = window.API_URL;
const appData = window.appData;
const showAlert = window.showAlert;

/**
 * Inicializar Modulo
 */
export async function initGroupsModule() {
    await loadGroups();
    setupEventListeners();
    
    window.addEventListener('tab-changed', (e) => {
        if (e.detail.tab === 'groups') {
            loadGroups();
        }
    });
}

/**
 * Cargar eventos
 */
function setupEventListeners() {
    // Botón "Nuevo Grupo"
    document.querySelector('[data-modal="group"]')?.addEventListener('click', () => {
        openGroupModal();
    });
    
    // Acciones en grupos (delegación de eventos)
    document.getElementById('groupsContainer')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-group-action]');
        if (!btn) return;

        const action = btn.dataset.groupAction;
        const groupId = parseInt(btn.dataset.groupId);

        if (action === 'edit') {
            const groupData = JSON.parse(btn.dataset.groupData);
            editGroup(groupData);
        } else if (action === 'delete') {
            await deleteGroup(groupId);
        }
    });
    
    // Formulario de grupo
    document.getElementById('groupForm')?.addEventListener('submit', handleGroupFormSubmit);
    
    // Cerrar modal
    document.querySelectorAll('[data-close-modal="group"]').forEach(btn => {
        btn.addEventListener('click', closeGroupModal);
    });
}

/**
 * Carga la lista de grupos desde el backend
 */
async function loadGroups() {
    const container = document.getElementById('groupsContainer');
    if (!container) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/groups`, {
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        appData.groups = data.data || [];
        
        if (data.success && data.data.length > 0) {
            container.innerHTML = renderGroupsGrid(data.data);
        } else {
            container.innerHTML = renderEmptyState();
        }
    } catch (error) {
        console.error('Error al cargar grupos:', error);
        showAlert('Error al cargar grupos', 'error');
    }
}

/**
 * Renderiza la cuadrícula de grupos
 */
function renderGroupsGrid(groups) {
    return `
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            ${groups.map(group => renderGroupCard(group)).join('')}
        </div>
    `;
}

/**
 * Renderiza una tarjeta de grupo
 */
function renderGroupCard(group) {
    return `
        <div class="bg-white border-2 border-purple-200 rounded-xl p-6 hover:shadow-lg transition">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-users text-purple-600 text-xl"></i>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-semibold ${group.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                    ${group.is_active ? 'Activo' : 'Inactivo'}
                </span>
            </div>
            
            <h3 class="text-xl font-bold text-gray-800 mb-2">${group.name}</h3>
            
            <p class="text-sm text-gray-600 mb-4 min-h-[40px]">
                ${group.description || '<em class="text-gray-400">Sin descripción</em>'}
            </p>
            
            <div class="flex items-center text-sm text-gray-500 mb-4">
                <i class="fas fa-user mr-2"></i>
                <span>${group.users_count || 0} miembros</span>
            </div>
            
            <div class="flex gap-2">
                <button data-group-action="edit" data-group-id="${group.id}" data-group-data='${JSON.stringify(group)}'
                    class="flex-1 bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                    <i class="fas fa-edit mr-2"></i>Editar
                </button>
                <button data-group-action="delete" data-group-id="${group.id}"
                    class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm transition">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `;
}

/**
 * Renderiza el estado vacío
 */
function renderEmptyState() {
    return `
        <div class="text-center py-12">
            <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">No hay grupos registrados</p>
        </div>
    `;
}

/**
 * Abre el modal para crear/editar grupo
 */
function openGroupModal(groupData = null) {
    const modal = document.getElementById('groupModal');
    const form = document.getElementById('groupForm');
    
    if (!modal || !form) return;
    
    modal.classList.remove('hidden');
    form.reset();
    
    if (groupData) {
        document.getElementById('groupModalTitle').textContent = 'Editar Grupo';
        document.getElementById('groupId').value = groupData.id;
        document.getElementById('groupName').value = groupData.name;
        document.getElementById('groupDescription').value = groupData.description || '';
        document.getElementById('groupActive').checked = groupData.is_active;
    } else {
        document.getElementById('groupModalTitle').textContent = 'Nuevo Grupo';
        document.getElementById('groupId').value = '';
    }
}

/**
 * Cierra el modal de grupo
 */
function closeGroupModal() {
    document.getElementById('groupModal')?.classList.add('hidden');
}

/**
 * Abre el modal para editar grupo
 */
function editGroup(groupData) {
    openGroupModal(groupData);
}

// ============================================
// OPERACIONES CRUD
// ============================================

/**
 * Maneja el envío del formulario de grupo
 */
async function handleGroupFormSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('groupForm');
    window.clearFormErrors(form);
    
    const groupId = document.getElementById('groupId').value;
    const payload = {
        name: document.getElementById('groupName').value,
        description: document.getElementById('groupDescription').value,
        is_active: document.getElementById('groupActive').checked
    };
    
    try {
        const url = groupId ? `${API_URL}/admin/groups/${groupId}` : `${API_URL}/admin/groups`;
        const method = groupId ? 'PUT' : 'POST';
        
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

        // Manejar errores de validación 422 o respuestas 200 con `errors`
        if (response.status === 422 || (response.status === 200 && data && data.errors)) {
            window.showFormErrors(form, data.errors || {});
            return;
        }

        if (data.success) {
            showAlert(data.message, 'success');
            closeGroupModal();
            await loadGroups();
        } else {
            showAlert(data.error || 'Error al guardar grupo', 'error');
        }
    } catch (error) {
        console.error('Error al guardar grupo:', error);
        showAlert('Error de conexión', 'error');
    }
}

/**
 * Elimina un grupo
 */
async function deleteGroup(groupId) {
    const ok = await window.confirmDialog({
        title: 'Eliminar grupo',
        text: '¿Eliminar este grupo? Los usuarios perderán su asociación.',
        confirmText: 'Sí, eliminar',
        cancelText: 'Cancelar'
    });

    if (!ok) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/groups/${groupId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message, 'success');
            await loadGroups();
        } else {
            showAlert(data.error || 'Error al eliminar grupo', 'error');
        }
    } catch (error) {
        console.error('Error al eliminar grupo:', error);
        showAlert('Error de conexión', 'error');
    }
}
