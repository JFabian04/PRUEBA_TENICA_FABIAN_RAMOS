/**
 * ============================================
 * ADMIN PANEL - MAIN MODULE
 * ============================================
 * 
 * Sistema de gestión administrativa para:
 * - Usuarios y roles
 * - Grupos de usuarios
 * - Cuotas de almacenamiento
 * - Extensiones bloqueadas
 * 
 * @author Colsubsidio
 * @version 1.0.0
 */

// ============================================
// CONFIGURACIÓN GLOBAL
// ============================================

const API_URL = 'http://localhost:8000/api';
const token = localStorage.getItem('auth_token');

// Verificar autenticación
if (!token) {
    window.location.href = '/login';
}

// ============================================
// DATOS GLOBALES COMPARTIDOS
// ============================================

const appData = {
    token,
    users: [],
    roles: [],
    groups: [],
    quotas: [],
    extensions: []
};

// Exportar para que los módulos puedan usarlos
window.API_URL = API_URL;
window.appData = appData;

// ============================================
// UTILIDADES COMPARTIDAS
// ============================================

/**
 * Muestra un mensaje de alerta temporal
 * @param {string} message - Mensaje a mostrar
 * @param {string} type - Tipo de alerta: 'success' | 'error' | 'warning' | 'info'
 */
function showAlert(message, type = 'info') {
    // Use SweetAlert2 if available for nicer toasts
    try {
        const iconMap = {
            success: 'success',
            error: 'error',
            warning: 'warning',
            info: 'info'
        };

        if (window.Swal || window.Sweetalert2 || window.swal) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                icon: iconMap[type] || 'info',
                title: message
            });
            return;
        }
    } catch (err) {
        // fall through to DOM fallback
        console.warn('SweetAlert2 not available, falling back to DOM alerts', err);
    }

    // Fallback: simple DOM alert (keeps previous behavior)
    const alertDiv = document.createElement('div');
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };
    
    alertDiv.className = `fixed top-4 right-4 ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-fade-in`;
    alertDiv.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.classList.add('animate-fade-out');
        setTimeout(() => alertDiv.remove(), 300);
    }, 3000);
}

// Exportar globalmente
window.showAlert = showAlert;

/**
 * Mostrar errores de validación inline en un formulario.
 * errors: { fieldName: [msg1, msg2] }
 */
function clearFormErrors(form) {
    if (!form) return;
    form.querySelectorAll('.form-error').forEach(n => n.remove());
    form.querySelectorAll('.border-red-500').forEach(el => el.classList.remove('border-red-500'));
}

function showFormErrors(form, errors) {
    if (!form || !errors) return;
    clearFormErrors(form);

    const firstField = Object.keys(errors)[0];
    let firstEl = null;

    for (const key in errors) {
        const messages = errors[key];
        // Try by name, then by id
        const field = form.querySelector(`[name="${key}"]`) || form.querySelector(`#${key}`) || form.querySelector(`[name="${key}[]"]`);
        if (field) {
            field.classList.add('border-red-500');
            const err = document.createElement('p');
            err.className = 'text-sm text-red-600 mt-1 form-error';
            err.textContent = messages.join(' ');
            // place after field's parent if input is wrapped
            if (field.parentNode) {
                field.parentNode.insertBefore(err, field.nextSibling);
            } else {
                field.insertAdjacentElement('afterend', err);
            }

            if (!firstEl) firstEl = field;
        } else {
            // If no matching field, fallback to a toast
            showAlert(messages.join(' '), 'error');
        }
    }

    // Focus / scroll to first error field
    if (firstEl) {
        firstEl.focus();
        firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

window.showFormErrors = showFormErrors;
window.clearFormErrors = clearFormErrors;

/**
 * Diálogo de confirmación reutilizable.
 * Usa SweetAlert2 si está disponible, o window.confirm como fallback.
 * @param {Object} opts - { title, text, confirmText, cancelText, icon }
 * @returns {Promise<boolean>} true si el usuario confirmó
 */
async function confirmDialog(opts = {}) {
    const { title = 'Confirmar', text = '', confirmText = 'Sí', cancelText = 'Cancelar', icon = 'warning' } = opts;

    if (window.Swal) {
        const res = await Swal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true
        });
        return !!res.isConfirmed;
    }

    // Fallback síncrono convertido a Promise
    return Promise.resolve(window.confirm(text || title));
}

window.confirmDialog = confirmDialog;

/**
 * Formatea bytes a formato legible (KB, MB, GB)
 * @param {number} bytes - Cantidad de bytes
 * @returns {string} Formato legible
 */
function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

// Exportar globalmente
window.formatBytes = formatBytes;


/**
 * Inicializa la modulo admin
 * @returns 
 */
async function initApp() {
    if (!token) {
        console.error('No hay token');
        window.location.href = '/login';
        return;
    }
    
    
    // Configurar logout inmediatamente (no depende del DOM)
    setupLogout();
    
    // Configurar tabs
    setupTabs();
    
    // Inicializar cada módulo
    try {
        const { initUsersModule } = await import('./users.js');
        await initUsersModule();
    } catch (e) {
        console.error('Error cargando módulo users:', e);
    }
    
    try {
        const { initGroupsModule } = await import('./groups.js');
        await initGroupsModule();
    } catch (e) {
        console.error('Error cargando módulo groups:', e);
    }
    
    try {
        const { initQuotasModule } = await import('./quotas.js');
        await initQuotasModule();
    } catch (e) {
        console.error('Error cargando módulo quotas:', e);
    }
    
    try {
        const { initExtensionsModule } = await import('./extensions.js');
        await initExtensionsModule();
    } catch (e) {
        console.error('Error cargando módulo extensions:', e);
    }
}

// Iniciar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp);
} else {
    initApp();
}

/**
 * Gestión de pestañas del panel admin
 */
function setupTabs() {
    const tabButtons = document.querySelectorAll('[data-tab]');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const tabName = button.dataset.tab;     
            // Actualizar botones activos
            tabButtons.forEach(btn => {
                btn.classList.remove('border-indigo-600', 'text-indigo-600');
                btn.classList.add('border-transparent', 'text-gray-500');
            });
            button.classList.remove('border-transparent', 'text-gray-500');
            button.classList.add('border-indigo-600', 'text-indigo-600');
            
            // Mostrar contenido correcto
            tabContents.forEach(content => {
                content.classList.add('hidden');
            });
            const tabId = tabName + 'Tab';
            const targetTab = document.getElementById(tabId);
            targetTab?.classList.remove('hidden');
       
            window.dispatchEvent(new CustomEvent('tab-changed', { detail: { tab: tabName } }));
        });
    });
}

// Cerrar sesión
function setupLogout() {
    document.body.addEventListener('click', async (e) => {
        const logoutBtn = e.target.closest('#logoutBtn, [data-action="logout"]');
        
        if (logoutBtn) {
            e.preventDefault();
            try {
                await fetch(`${API_URL}/logout`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Accept': 'application/json'
                    }
                });
            } catch (error) {
                console.error('Error al cerrar sesión:', error);
            }
            
            localStorage.removeItem('auth_token');
            window.location.href = '/login';
        }
    });
}
