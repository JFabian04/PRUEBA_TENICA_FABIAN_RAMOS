<!-- QUOTA MODAL -->
<div id="quotaModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4">
        <div class="bg-indigo-600 text-white p-6 rounded-t-xl">
            <h3 class="text-xl font-bold" id="quotaModalTitle">Editar Cuota de Almacenamiento</h3>
        </div>
        <form id="quotaForm" class="p-6 space-y-4">
            <input type="hidden" id="quotaId" name="id">
            <div id="quotaInfoField" class="p-4 bg-gray-50 rounded-lg mb-4">
                <p class="text-sm text-gray-700">
                    <strong>Tipo:</strong> <span id="quotaTypeDisplay"></span>
                </p>
                <p class="text-sm text-gray-700" id="quotaEntityDisplay"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Cuota en MB</label>
                <input type="number" id="quotaMb" name="quota_mb"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" required
                    min="1" step="0.01">
                <p class="text-xs text-gray-500 mt-1">Ejemplo: 10 MB, 50 MB, 100 MB</p>
            </div>
            <div>
                <label class="flex items-center">
                    <input type="checkbox" id="quotaActive" name="is_active" class="mr-2">
                    <span class="text-sm font-medium text-gray-700">Cuota activa</span>
                </label>
                <p class="text-xs text-gray-500 mt-1">Si está desactivada, se usará la cuota de menor prioridad
                    disponible</p>
            </div>
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" data-close-modal="quota"
                    class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
