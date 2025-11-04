/**
 * ============================================
 * QUOTAS MODULE - Gestión de Cuotas de Almacenamiento
 * ============================================
 * 
 * Funcionalidades:
 * - Listar cuotas (global y por grupo)
 * - Editar cuotas existentes
 * - Activar/desactivar cuotas
 * - Sincronizar cuotas faltantes
 * 
 * Nota: Las cuotas de usuario se gestionan desde el módulo de usuarios
 * 
 * @module admin/quotas
 * @version 1.0.0
 */

// variables globales
const API_URL = window.API_URL;
const appData = window.appData;
const showAlert = window.showAlert;
const formatBytes = window.formatBytes;


export async function initQuotasModule() {  
    await loadQuotas();
    setupEventListeners();
    
    window.addEventListener('tab-changed', (e) => {
        if (e.detail.tab === 'quotas') {
            loadQuotas();
        }
    });
}

/**
 * Configurar eventos
 */
function setupEventListeners() {
    // Botón "Sincronizar Cuotas" en el header
    document.querySelector('[data-action="sync-quotas"]')?.addEventListener('click', syncQuotas);
    
    // Acciones en cuotas (delegación de eventos)
    document.getElementById('quotasContainer')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-quota-action]');
        const syncBtn = e.target.closest('[data-action="sync-quotas"]');
        
        if (syncBtn) {
            await syncQuotas();
            return;
        }
        
        if (!btn) return;

        const action = btn.dataset.quotaAction;
        const quotaId = parseInt(btn.dataset.quotaId);

        if (action === 'edit') {
            const quotaData = appData.quotas.find(q => q.id === quotaId);
            if (quotaData) openQuotaModal(quotaData);
        } else if (action === 'toggle') {
            await toggleQuotaStatus(quotaId, btn.checked);
        }
    });
    
    // Formulario de cuota
    document.getElementById('quotaForm')?.addEventListener('submit', handleQuotaFormSubmit);
    
    // Cerrar modal
    document.querySelectorAll('[data-close-modal="quota"]').forEach(btn => {
        btn.addEventListener('click', closeQuotaModal);
    });
}

/**
 * Carga las cuotas desde el backend (solo global y grupos)
 */
async function loadQuotas() {
    const container = document.getElementById('quotasContainer');
    if (!container) return;
    
    try {
        const response = await fetch(`${API_URL}/admin/storage-quotas`, {
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            appData.quotas = data.data;
            
            // Separar por tipo
            const global = data.data.filter(q => q.quota_type === 'global');
            const groupQuotas = data.data.filter(q => q.quota_type === 'group');
            
            container.innerHTML = `
                ${renderQuotaSection('Cuota Global', global, 'indigo')}
                ${renderQuotaSection('Cuotas por Grupo', groupQuotas, 'purple')}
            `;
        } else {
            container.innerHTML = renderEmptyState();
        }
    } catch (error) {
        console.error('Error al cargar cuotas:', error);
        showAlert('Error al cargar cuotas', 'error');
    }
}

/**
 * Renderiza una sección de cuotas
 * @param {string} title - Título de la sección
 * @param {Array} quotas - Lista de cuotas
 * @param {string} color - Color del tema (indigo | purple)
 */
function renderQuotaSection(title, quotas, color) {
    if (quotas.length === 0) return '';
    
    // Mapeo de colores a clases completas de Tailwind
    const colorClasses = {
        indigo: {
            text: 'text-indigo-600',
            border: 'border-indigo-200',
            bg: 'bg-indigo-600',
            bgHover: 'hover:bg-indigo-700',
            iconColor: 'text-indigo-500',
            toggleBg: 'peer-checked:bg-indigo-600',
            focusRing: 'peer-focus:ring-indigo-300'
        },
        purple: {
            text: 'text-purple-600',
            border: 'border-purple-200',
            bg: 'bg-purple-600',
            bgHover: 'hover:bg-purple-700',
            iconColor: 'text-purple-500',
            toggleBg: 'peer-checked:bg-purple-600',
            focusRing: 'peer-focus:ring-purple-300'
        }
    };
    
    const colors = colorClasses[color] || colorClasses.indigo;
    
    return `
        <div class="mb-6">
            <h3 class="text-lg font-bold text-gray-700 mb-3">
                <i class="fas fa-tag ${colors.text} mr-2"></i>${title}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                ${quotas.map(quota => renderQuotaCard(quota, colors)).join('')}
            </div>
        </div>
    `;
}

/**
 * Renderiza una tarjeta de cuota
 */
function renderQuotaCard(quota, colors) {
    return `
        <div class="bg-white border-2 ${colors.border} rounded-lg p-4 hover:shadow-lg transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-2xl font-bold ${colors.text}">${quota.quota_mb} MB</span>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" data-quota-action="toggle" data-quota-id="${quota.id}" 
                        ${quota.is_active ? 'checked' : ''} class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 ${colors.focusRing} peer-focus:outline-none peer-focus:ring-4 rounded-full peer ${colors.toggleBg} peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                </label>
            </div>
            ${quota.group ? `
                <p class="text-sm text-gray-700 mb-3 font-medium">
                    <i class="fas fa-users mr-1 ${colors.iconColor}"></i>${quota.group.name}
                </p>
            ` : `
                <p class="text-sm text-gray-500 mb-3 italic">Aplica a todos los usuarios</p>
            `}
            <button data-quota-action="edit" data-quota-id="${quota.id}" 
                class="w-full ${colors.bg} ${colors.bgHover} text-white px-3 py-2 rounded-lg text-sm font-medium transition">
                <i class="fas fa-edit mr-2"></i>Editar Cuota
            </button>
        </div>
    `;
}

/**
 * Renderiza el estado vacío con botón de sincronización
 */
function renderEmptyState() {
    return `
        <div class="text-center py-12">
            <i class="fas fa-database text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 mb-4">No hay cuotas configuradas</p>
            <button data-action="sync-quotas" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                <i class="fas fa-sync-alt mr-2"></i>Sincronizar Cuotas
            </button>
        </div>
    `;
}

/**
 * Abre el modal para editar una cuota
 * @param {Object} quotaData - Datos de la cuota a editar
 */
function openQuotaModal(quotaData) {
    const modal = document.getElementById('quotaModal');
    const form = document.getElementById('quotaForm');
    
    if (!modal || !form) return;
    
    modal.classList.remove('hidden');
    form.reset();
    
    document.getElementById('quotaId').value = quotaData.id;
    document.getElementById('quotaMb').value = quotaData.quota_mb;
    document.getElementById('quotaActive').checked = quotaData.is_active;
    
    // Mostrar información de la cuota
    const typeText = quotaData.quota_type === 'global' 
        ? 'Cuota Global' 
        : `Grupo: ${quotaData.group.name}`;
    
    document.getElementById('quotaTypeDisplay').textContent = typeText;
    
    if (quotaData.quota_type === 'global') {
        document.getElementById('quotaEntityDisplay').innerHTML = 
            '<small class="text-gray-500">Aplica a todos los usuarios por defecto</small>';
    } else {
        document.getElementById('quotaEntityDisplay').textContent = '';
    }
}

/**
 * Cierra el modal de cuota
 */
function closeQuotaModal() {
    document.getElementById('quotaModal')?.classList.add('hidden');
}

/**
 * Maneja el envío del formulario de cuota
 */
async function handleQuotaFormSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('quotaForm');
    window.clearFormErrors(form);

    const quotaId = document.getElementById('quotaId').value;
    const payload = {
        quota_mb: parseFloat(document.getElementById('quotaMb').value),
        is_active: document.getElementById('quotaActive').checked
    };
    
    try {
        const response = await fetch(`${API_URL}/admin/storage-quotas/${quotaId}`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        
        const data = await response.json();

        // Si el backend retorna 422 o retorna 200 con un objeto `errors`, mostrar inline
        if (response.status === 422 || (response.status === 200 && data && data.errors)) {
            window.showFormErrors(form, data.errors || {});
            return;
        }

        if (data.success) {
            showAlert(data.message, 'success');
            closeQuotaModal();
            await loadQuotas();
        } else {
            showAlert(data.error || 'Error al actualizar cuota', 'error');
        }
    } catch (error) {
        console.error('Error al actualizar cuota:', error);
        showAlert('Error de conexión', 'error');
    }
}

/**
 * Activa o desactiva una cuota mediante toggle
 * @param {number} quotaId - ID de la cuota
 * @param {boolean} isActive - Estado activo/inactivo
 */
async function toggleQuotaStatus(quotaId, isActive) {
    try {
        const response = await fetch(`${API_URL}/admin/storage-quotas/${quotaId}`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ is_active: isActive })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(`Cuota ${isActive ? 'activada' : 'desactivada'}`, 'success');
            await loadQuotas();
        } else {
            showAlert('Error al cambiar estado de cuota', 'error');
            await loadQuotas(); // Recargar para revertir el cambio visual
        }
    } catch (error) {
        console.error('Error al cambiar estado de cuota:', error);
        showAlert('Error de conexión', 'error');
        await loadQuotas();
    }
}

/**
 * Sincroniza cuotas 
 */
async function syncQuotas() {
    try {
        const response = await fetch(`${API_URL}/admin/storage-quotas/sync`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${appData.token}`,
                'Accept': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message, 'success');
            await loadQuotas();
        } else {
            showAlert('Error al sincronizar cuotas', 'error');
        }
    } catch (error) {
        console.error('Error al sincronizar cuotas:', error);
        showAlert('Error de conexión', 'error');
    }
}
