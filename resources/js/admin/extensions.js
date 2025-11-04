/**
 * ============================================
 * EXTENSIONS MODULE - Gestión de Extensiones Bloqueadas
 * ============================================
 * 
 * Funcionalidades:
 * - Listar extensiones bloqueadas
 * - Crear nuevas extensiones bloqueadas
 * - Editar extensiones existentes
 * - Eliminar extensiones
 * - Activar/desactivar bloqueos
 * 
 * @module admin/extensions
 * @version 1.0.0
 */

// Inyección de variable globales desde index.js
const API_URL = window.API_URL;
const appData = window.appData;
const showAlert = window.showAlert;

/**
 * Inicializar Modulo
 */
export async function initExtensionsModule() {
    await loadExtensions();
    setupEventListeners();
    
    window.addEventListener('tab-changed', (e) => {
        if (e.detail.tab === 'extensions') {
            loadExtensions();
        }
    });
}

/**
 * Función para configurar los eventListeners
 */
function setupEventListeners() {
    // Botón "Nueva Extensión"
    document.querySelector('[data-modal="extension"]')?.addEventListener('click', () => {
        openExtensionModal();
    });
    
    // Acciones en extensiones (delegación de eventos)
    document.getElementById('extensionsContainer')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-extension-action]');
        if (!btn) return;

        const action = btn.dataset.extensionAction;
        const extId = parseInt(btn.dataset.extensionId);

        if (action === 'edit') {
            const extData = JSON.parse(btn.dataset.extensionData);
            editExtension(extData);
        } else if (action === 'delete') {
            await deleteExtension(extId);
        }
    });
    
    // Formulario de extensión
    document.getElementById('extensionForm')?.addEventListener('submit', handleExtensionFormSubmit);
    
    // Cerrar modal
    document.querySelectorAll('[data-close-modal="extension"]').forEach(btn => {
        btn.addEventListener('click', closeExtensionModal);
    });
}

/**
 * Carga las extensiones bloqueadas desde el backend
 */
async function loadExtensions() {
    const container = document.getElementById('extensionsContainer');
    if (!container) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/blocked-extensions`, {
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        appData.extensions = data.data || [];
        
        if (data.success && data.data.length > 0) {
            container.innerHTML = renderExtensionsGrid(data.data);
        } else {
            container.innerHTML = renderEmptyState();
        }
    } catch (error) {
        console.error('Error al cargar extensiones:', error);
        showAlert('Error al cargar extensiones', 'error');
    }
}

/**
 * Renderiza la cuadrícula de extensiones
 */
function renderExtensionsGrid(extensions) {
    return `
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            ${extensions.map(ext => renderExtensionCard(ext)).join('')}
        </div>
    `;
}

/**
 * Renderiza una tarjeta de extensión
 */
function renderExtensionCard(ext) {
    return `
        <div class="bg-white border-2 border-red-200 rounded-lg p-4 hover:shadow-lg transition">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-3">
                        <i class="fas fa-file-alt text-red-600"></i>
                    </div>
                    <span class="font-bold text-gray-800">.${ext.extension}</span>
                </div>
                <span class="px-2 py-1 rounded-full text-xs font-semibold ${ext.is_active ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-600'}">
                    ${ext.is_active ? 'Bloqueada' : 'Inactiva'}
                </span>
            </div>
            
            ${ext.reason ? `
                <p class="text-xs text-gray-600 mb-3 italic">"${ext.reason}"</p>
            ` : ''}
            
            <div class="flex gap-2">
                <button data-extension-action="edit" data-extension-id="${ext.id}" data-extension-data='${JSON.stringify(ext)}'
                    class="flex-1 bg-orange-500 hover:bg-orange-600 text-white px-3 py-2 rounded-lg text-xs font-medium transition">
                    <i class="fas fa-edit mr-1"></i>Editar
                </button>
                <button data-extension-action="delete" data-extension-id="${ext.id}"
                    class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-lg text-xs transition">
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
            <i class="fas fa-file-excel text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">No hay extensiones bloqueadas</p>
        </div>
    `;
}

/**
 * Abre el modal para crear/editar extensión
 */
function openExtensionModal(extData = null) {
    const modal = document.getElementById('extensionModal');
    const form = document.getElementById('extensionForm');
    
    if (!modal || !form) return;
    
    modal.classList.remove('hidden');
    form.reset();
    
    if (extData) {
        document.getElementById('extensionModalTitle').textContent = 'Editar Extensión Bloqueada';
        document.getElementById('extensionId').value = extData.id;
        document.getElementById('extensionName').value = extData.extension;
        document.getElementById('extensionReason').value = extData.reason || '';
        document.getElementById('extensionActive').checked = extData.is_active;
    } else {
        document.getElementById('extensionModalTitle').textContent = 'Nueva Extensión Bloqueada';
        document.getElementById('extensionId').value = '';
        document.getElementById('extensionActive').checked = true;
    }
}

/**
 * Cierra el modal de extensión
 */
function closeExtensionModal() {
    document.getElementById('extensionModal')?.classList.add('hidden');
}

/**
 * Abre el modal para editar extensión
 */
function editExtension(extData) {
    openExtensionModal(extData);
}

// ============================================
// OPERACIONES CRUD
// ============================================

/**
 * Manejar el envío del formulario de extensión
 */
async function handleExtensionFormSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('extensionForm');
    window.clearFormErrors(form);
    
    const extId = document.getElementById('extensionId').value;
    let extension = document.getElementById('extensionName').value.trim();
    
    // Remover punto inicial si existe
    extension = extension.replace(/^\.+/, '');
    
    const payload = {
        extension,
        reason: document.getElementById('extensionReason').value,
        is_active: document.getElementById('extensionActive').checked
    };
    
    try {
        const url = extId ? `${API_URL}/admin/blocked-extensions/${extId}` : `${API_URL}/admin/blocked-extensions`;
        const method = extId ? 'PUT' : 'POST';
        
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

        // Mostrar errores inline si vienen como 422 o si la respuesta 200 incluye `errors`
        if (response.status === 422 || (response.status === 200 && data && data.errors)) {
            window.showFormErrors(form, data.errors || {});
            return;
        }

        if (data.success) {
            showAlert(data.message, 'success');
            closeExtensionModal();
            await loadExtensions();
        } else {
            showAlert(data.error || 'Error al guardar extensión', 'error');
        }
    } catch (error) {
        console.error('Error al guardar extensión:', error);
        showAlert('Error de conexión', 'error');
    }
}

/**
 * Elimina una extensión bloqueada
 */
async function deleteExtension(extId) {
    const ok = await window.confirmDialog({
        title: 'Eliminar extensión',
        text: '¿Eliminar esta extensión de la lista de bloqueados?',
        confirmText: 'Sí, eliminar',
        cancelText: 'Cancelar'
    });

    if (!ok) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/blocked-extensions/${extId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message, 'success');
            await loadExtensions();
        } else {
            showAlert(data.error || 'Error al eliminar extensión', 'error');
        }
    } catch (error) {
        console.error('Error al eliminar extensión:', error);
        showAlert('Error de conexión', 'error');
    }
}
