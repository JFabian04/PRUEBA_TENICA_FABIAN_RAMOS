/**
 * Dashboard de Usuario - Gestión de Archivos
 * 
 * Maneja la interfaz de usuario para:
 * - Subida de archivos con drag & drop
 * - Visualización de archivos subidos
 * - Gestión de cuota de almacenamiento
 * - Descarga y eliminación de archivos
 */

// ========================================
// CONFIGURACIÓN Y VARIABLES GLOBALES
// ========================================

const API_URL = 'http://localhost:8000/api';
let token = localStorage.getItem('auth_token');
let user = JSON.parse(localStorage.getItem('user') || '{}');

// ========================================
// INICIALIZACIÓN
// ========================================

/**☺
 * Verifica autenticación y inicializa la aplicación
 */
function initDashboard() { 
    // Verificar que el usuario esté autenticado
    if (!token) {
        window.location.href = '/login';
        return;
    }

    // Mostrar nombre del usuario en el header
    const userNameEl = document.getElementById('userName');
    if (userNameEl) {
        userNameEl.textContent = user.name || 'Usuario';
    }

    // Configurar botón de logout
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', logout);
    }

    // Configurar botón de limpiar archivo (event delegation porque está oculto inicialmente)
    document.addEventListener('click', (e) => {
        if (e.target.closest('#clearFileBtn')) {
            clearFile();
        }
    });

    // Configurar acciones de archivos (event delegation)
    setupFileActions();

    // Cargar datos iniciales
    loadStorageInfo();
    loadFiles();

    // Configurar drag & drop
    setupDragAndDrop();

    // Configurar formulario de subida
    setupUploadForm();
}

/**
 * Configura la funcionalidad de arrastrar y soltar archivos
 */
function setupDragAndDrop() {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');

    // Click para abrir selector de archivos
    dropZone.addEventListener('click', () => fileInput.click());

    // Evento cuando se arrastra un archivo sobre la zona
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-indigo-500', 'bg-indigo-50');
    });

    // Evento cuando el archivo sale de la zona
    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-indigo-500', 'bg-indigo-50');
    });

    // Evento cuando se suelta el archivo
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-indigo-500', 'bg-indigo-50');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            showFileInfo(files[0]);
        }
    });

    // Evento cuando se selecciona archivo manualmente
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            showFileInfo(e.target.files[0]);
        }
    });
}

/**
 * Muestra la información del archivo seleccionado
 * @param {File} file - Archivo seleccionado
 */
function showFileInfo(file) {
    document.getElementById('fileInfo').classList.remove('hidden');
    document.getElementById('fileName').textContent = file.name;
    document.getElementById('fileSize').textContent = formatBytes(file.size);
    document.getElementById('uploadBtn').disabled = false;
}

/**
 * Limpia el archivo seleccionado
 */
function clearFile() {
    document.getElementById('fileInput').value = '';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('uploadBtn').disabled = true;
}

/**
 * Configura el formulario de subida de archivos
 */
function setupUploadForm() {
    document.getElementById('uploadForm').addEventListener('submit', handleFileUpload);
}

/**
 * Maneja la subida de archivos al servidor
 * @param {Event} e - Evento del formulario
 */
async function handleFileUpload(e) {
    e.preventDefault();
    
    const fileInput = document.getElementById('fileInput');
    const file = fileInput.files[0];
    
    if (!file) {
        showAlert('Por favor selecciona un archivo', 'error');
        return;
    }

    // Limpiar errores previos de subida
    clearUploadErrors();

    // Preparar FormData
    const formData = new FormData();
    formData.append('file', file);

    // Referencias a elementos UI
    const uploadBtn = document.getElementById('uploadBtn');
    const uploadProgress = document.getElementById('uploadProgress');
    const progressBar = document.getElementById('progressBar');
    const progressPercent = document.getElementById('progressPercent');

    // Deshabilitar botón y mostrar progreso
    uploadBtn.disabled = true;
    uploadProgress.classList.remove('hidden');

    try {
        await uploadFileWithProgress(formData, {
            onProgress: (percent) => {
                progressBar.style.width = percent + '%';
                progressPercent.textContent = percent + '%';
            },
            onSuccess: (data) => {
                showAlert('' + data.message, 'success');
                clearFile();
                loadFiles();
                loadStorageInfo();
            },
            onError: (error) => {
                showAlert('' + error, 'error');
            },
            onValidationErrors: (errors) => {
                // Mostrar errores inline en el formulario de subida
                showUploadErrors(errors);
            },
            onComplete: (success) => {
                if (!success) {
                    uploadBtn.disabled = false;
                }
                uploadProgress.classList.add('hidden');
                progressBar.style.width = '0%';
            }
        });
    } catch (error) {
        showAlert('Error: ' + error.message, 'error');
        uploadBtn.disabled = false;
        uploadProgress.classList.add('hidden');
    }
}

/**
 * Sube un archivo con seguimiento de progreso
 * @param {FormData} formData - Datos del formulario con el archivo
 * @param {Object} callbacks - Callbacks para eventos de progreso
 */
function uploadFileWithProgress(formData, callbacks) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();

        // Progreso de subida
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                callbacks.onProgress(percent);
            }
        });

        // Respuesta del servidor
        xhr.addEventListener('load', () => {
            let data = {};
            try {
                data = JSON.parse(xhr.responseText || '{}');
            } catch (err) {
                // respuesta no JSON
            }

            if (xhr.status === 201 && data.success) {
                callbacks.onSuccess(data);
                callbacks.onComplete(true); // success
                resolve(data);
                return;
            }

            // Si el backend devuelve errores de validación como objeto `errors`, notificarlo
            if (data && data.errors && typeof callbacks.onValidationErrors === 'function') {
                callbacks.onValidationErrors(data.errors);
            }

            const error = data.error || 'Error al subir archivo';
            callbacks.onError(error);
            callbacks.onComplete(false); // error
            reject(new Error(error));
        });

        // Error de conexión
        xhr.addEventListener('error', () => {
            callbacks.onError('Error de conexión');
            callbacks.onComplete(false); // error
            reject(new Error('Error de conexión'));
        });

        // Enviar petición
        xhr.open('POST', `${API_URL}/files/upload`);
        xhr.setRequestHeader('Authorization', `Bearer ${token}`);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.send(formData);
    });
}

/**
 * Limpia errores visibles en el formulario de subida
 */
function clearUploadErrors() {
    const form = document.getElementById('uploadForm');
    if (!form) return;
    // eliminar nodos de error previos
    form.querySelectorAll('.upload-form-error').forEach(n => n.remove());
    const fileInput = document.getElementById('fileInput');
    fileInput?.classList.remove('border-red-500');
}

/**
 * Muestra errores de validación inline para el formulario de subida
 * errors: { fieldName: [msg1, msg2] }
 */
function showUploadErrors(errors) {
    const form = document.getElementById('uploadForm');
    if (!form || !errors) return;
    clearUploadErrors();

    let firstEl = null;

    for (const key in errors) {
        const messages = errors[key];
        // El campo de subida normalmente se llama 'file'
        const field = form.querySelector(`[name="${key}"]`) || document.getElementById(key) || document.getElementById('fileInput');
        if (field) {
            field.classList.add('border-red-500');
            const err = document.createElement('p');
            err.className = 'text-sm text-red-600 mt-1 upload-form-error';
            err.textContent = messages.join(' ');
            if (field.parentNode) {
                field.parentNode.insertBefore(err, field.nextSibling);
            } else {
                field.insertAdjacentElement('afterend', err);
            }

            if (!firstEl) firstEl = field;
        } else {
            // fallback global
            showAlert(messages.join(' '), 'error');
        }
    }

    if (firstEl) {
        firstEl.focus?.();
        firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

/**
 * Carga la información de cuota de almacenamiento del usuario
 */
async function loadStorageInfo() {
    try {
        const response = await fetch(`${API_URL}/storage-info`, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });

        const data = await response.json();
        
        if (data.success) {
            updateStorageUI(data.data);
        }
    } catch (error) {
        console.error('Error loading storage info:', error);
    }
}

/**
 * Actualiza la interfaz con la información de almacenamiento
 * @param {Object} storageData - Datos de almacenamiento (used_bytes, quota_bytes, percentage)
 */
function updateStorageUI(storageData) {
    const { used_bytes, quota_bytes, percentage } = storageData;
    
    // Actualizar textos
    document.getElementById('storageUsedText').textContent = formatBytes(used_bytes);
    document.getElementById('storageQuotaText').textContent = formatBytes(quota_bytes);
    document.getElementById('storagePercentage').textContent = percentage.toFixed(1) + '%';
    
    // Actualizar barra de progreso
    const bar = document.getElementById('storageBar');
    bar.style.width = percentage + '%';
    
    // Cambiar color según el porcentaje usado
    bar.classList.remove('bg-white', 'bg-yellow-500', 'bg-red-500');
    
    if (percentage > 90) {
        bar.classList.add('bg-red-500');
    } else if (percentage > 70) {
        bar.classList.add('bg-yellow-500');
    } else {
        bar.classList.add('bg-white');
    }
}

/**
 * Carga la lista de archivos del usuario
 */
async function loadFiles() {
    const container = document.getElementById('filesContainer');
    
    try {
        const response = await fetch(`${API_URL}/files`, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });

        const data = await response.json();
        
        if (data.success && data.data?.files.length > 0) {
            renderFilesTable(data.data?.files);
        } else {
            renderEmptyState();
        }
    } catch (error) {
        renderErrorState();
    }
}

/**
 * Renderiza la tabla de archivos
 * @param {Array} files - Lista de archivos
 */
function renderFilesTable(files) {
    const container = document.getElementById('filesContainer');
    
    // Actualizar contador
    document.getElementById('filesCount').textContent = 
        `${files.length} archivo${files.length > 1 ? 's' : ''}`;
    
    // Renderizar tabla
    container.innerHTML = `
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Archivo</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Tamaño</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Fecha</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-gray-700">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${files.map(file => renderFileRow(file)).join('')}
                </tbody>
            </table>
        </div>
    `;
}

/**
 * Renderiza una fila de archivo en la tabla
 * @param {Object} file - Datos del archivo
 * @returns {string} HTML de la fila
 */
function renderFileRow(file) {
    return `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
            <td class="py-3 px-4">
                <div class="flex items-center">
                    <i class="fas fa-${getFileIcon(file.extension)} text-${getFileColor(file.extension)}-500 text-xl mr-3"></i>
                    <div>
                        <p class="font-medium text-gray-800">${file.original_name}</p>
                        ${file.is_zip ? '<span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded">ZIP</span>' : ''}
                    </div>
                </div>
            </td>
            <td class="py-3 px-4 text-gray-600">${formatBytes(file.size_bytes)}</td>
            <td class="py-3 px-4 text-gray-600 text-sm">${new Date(file.created_at).toLocaleDateString('es-ES')}</td>
            <td class="py-3 px-4 text-right">
                <button data-action="download" data-file-id="${file.id}" class="text-indigo-600 hover:text-indigo-800 mr-3" title="Descargar">
                    <i class="fas fa-download"></i>
                </button>
                <button data-action="delete" data-file-id="${file.id}" class="text-red-600 hover:text-red-800" title="Eliminar">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
}

/**
 * Renderiza el estado cuando no hay archivos
 */
function renderEmptyState() {
    document.getElementById('filesCount').textContent = '0 archivos';
    document.getElementById('filesContainer').innerHTML = `
        <div class="text-center py-12">
            <i class="fas fa-folder-open text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">No hay archivos subidos</p>
            <p class="text-gray-400 text-sm mt-2">Sube tu primer archivo usando el formulario arriba</p>
        </div>
    `;
}

/**
 * Renderiza el estado de error
 */
function renderErrorState() {
    document.getElementById('filesContainer').innerHTML = `
        <div class="text-center py-12 text-red-500">
            <i class="fas fa-exclamation-circle text-4xl mb-4"></i>
            <p>Error al cargar archivos</p>
        </div>
    `;
}

/**
 * Descarga un archivo
 * @param {number} fileId - ID del archivo
 */
async function downloadFile(fileId) {
    try {
        const response = await fetch(`${API_URL}/files/${fileId}/download`, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/octet-stream'
            }
        });

        if (!response.ok) {
            showAlert('Error al descargar archivo', 'error');
            return;
        }

        // Obtener el nombre del archivo del header Content-Disposition
        const contentDisposition = response.headers.get('Content-Disposition');
        let filename = 'archivo';
        
        if (contentDisposition) {
            // Intentar diferentes formatos: filename="test.pdf" o filename=test.pdf o filename*=UTF-8''test.pdf
            const filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
            const matches = filenameRegex.exec(contentDisposition);
            if (matches && matches[1]) {
                filename = matches[1].replace(/['"]/g, '').trim();
            }
        }

        // Descargar el blob
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
        
    } catch (error) {
        console.error('Error downloading file:', error);
        showAlert('Error al descargar archivo', 'error');
    }
}

/**
 * Elimina un archivo
 * @param {number} fileId - ID del archivo
 */
async function deleteFile(fileId) {
    const ok = await confirmDialog({ 
        title: 'Eliminar archivo', 
        text: '¿Estás seguro de eliminar este archivo?', 
        confirmText: 'Sí, eliminar', 
        cancelText: 'Cancelar' 
    });

    if (!ok) return;

    try {
        const response = await fetch(`${API_URL}/files/${fileId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });

        const data = await response.json();
        
        if (data.success) {
            showAlert('Archivo eliminado exitosamente', 'success');
            loadFiles();
            loadStorageInfo();
        } else {
            showAlert(' ' + data.error, 'error');
        }
    } catch (error) {
        showAlert('Error al eliminar archivo', 'error');
    }
}

/**
 * Configura los event listeners para las acciones de archivos
 */
function setupFileActions() {
    const container = document.getElementById('filesContainer');
    
    // Event delegation para los botones de acción
    container.addEventListener('click', (e) => {
        const button = e.target.closest('button[data-action]');
        if (!button) return;
        
        const action = button.dataset.action;
        const fileId = button.dataset.fileId;
        
        if (action === 'download') {
            downloadFile(fileId);
        } else if (action === 'delete') {
            deleteFile(fileId);
        }
    });
}

/**
 * Cierra la sesión del usuario
 */
function logout() {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    window.location.href = '/login';
}

/**
 * Muestra una alerta en pantalla
 * @param {string} message - Mensaje a mostrar
 * @param {string} type - Tipo de alerta (success o error)
 */
function showAlert(message, type) {
    if (typeof Swal !== 'undefined') {
        const icon = type === 'success' ? 'success' : 'error';
        Swal.fire({
            icon: icon,
            title: type === 'success' ? 'Éxito' : 'Error',
            text: message,
            timer: 5000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });
        return;
    }

    // Fallback a alerta en el DOM
    const alertDiv = document.getElementById('alert');
    const bgColor = type === 'success' ? 'bg-green-100 text-green-800 border-green-200' : 'bg-red-100 text-red-800 border-red-200';
    
    alertDiv.className = `mb-6 p-4 rounded-lg border ${bgColor}`;
    alertDiv.innerHTML = message;
    alertDiv.classList.remove('hidden');
    
    // Auto-ocultar después de 5 segundos
    setTimeout(() => {
        alertDiv.classList.add('hidden');
    }, 5000);
}

/**
 * Muestra un diálogo de confirmación usando SweetAlert2
 * @param {Object} options - Opciones del diálogo
 * @param {string} options.title - Título del diálogo
 * @param {string} options.text - Texto del diálogo
 * @param {string} options.confirmText - Texto del botón de confirmar
 * @param {string} options.cancelText - Texto del botón de cancelar
 * @returns {Promise<boolean>} true si el usuario confirma, false si cancela
 */
async function confirmDialog({ title, text, confirmText = 'Confirmar', cancelText = 'Cancelar' }) {
    if (typeof Swal !== 'undefined') {
        const result = await Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true
        });
        return !!result.isConfirmed;
    }

    // Fallback a confirm nativo
    return Promise.resolve(window.confirm(text || title));
}

window.confirmDialog = confirmDialog;

/**
 * Formatea bytes a una unidad legible
 * @param {number} bytes - Cantidad de bytes
 * @returns {string} Tamaño formateado (ej: "2.5 MB")
 */
function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

/**
 * Obtiene el icono de Font Awesome según la extensión
 * @param {string} ext - Extensión del archivo
 * @returns {string} Clase de icono
 */
function getFileIcon(ext) {
    const icons = {
        pdf: 'file-pdf',
        doc: 'file-word', docx: 'file-word',
        xls: 'file-excel', xlsx: 'file-excel',
        ppt: 'file-powerpoint', pptx: 'file-powerpoint',
        jpg: 'file-image', jpeg: 'file-image', png: 'file-image', gif: 'file-image',
        zip: 'file-archive', rar: 'file-archive',
        mp4: 'file-video', avi: 'file-video',
        mp3: 'file-audio',
    };
    return icons[ext] || 'file';
}

/**
 * Obtiene el color según la extensión del archivo
 * @param {string} ext - Extensión del archivo
 * @returns {string} Nombre del color (para clases Tailwind)
 */
function getFileColor(ext) {
    const colors = {
        pdf: 'red',
        doc: 'blue', docx: 'blue',
        xls: 'green', xlsx: 'green',
        ppt: 'orange', pptx: 'orange',
        jpg: 'purple', jpeg: 'purple', png: 'purple', gif: 'purple',
        zip: 'yellow', rar: 'yellow',
    };
    return colors[ext] || 'gray';
}

// Esperar a que el DOM esté completamente cargado
document.addEventListener('DOMContentLoaded', initDashboard);
