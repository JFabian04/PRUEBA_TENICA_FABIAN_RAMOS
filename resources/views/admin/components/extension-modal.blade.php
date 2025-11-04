<!-- EXTENSION MODAL -->
<div id="extensionModal"
    class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4">
        <div class="bg-red-600 text-white p-6 rounded-t-xl">
            <h3 class="text-xl font-bold" id="extensionModalTitle">Bloquear Nueva Extensión</h3>
        </div>
        <form id="extensionForm" class="p-6 space-y-4">
            <input type="hidden" id="extensionId" name="id">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Extensión</label>
                <input type="text" id="extensionName" name="extension"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500" placeholder="exe"
                    required>
                <p class="text-xs text-gray-500 mt-1">Sin punto. Ejemplo: exe, bat, sh</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Razón del Bloqueo</label>
                <textarea id="extensionReason" name="reason" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                    rows="3" placeholder="Archivo ejecutable potencialmente peligroso"></textarea>
            </div>
            <div>
                <label class="flex items-center">
                    <input type="checkbox" id="extensionActive" name="is_active" class="mr-2" checked>
                    <span class="text-sm font-medium text-gray-700">Bloqueo activo</span>
                </label>
            </div>
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" data-close-modal="extension"
                    class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>
