<div class="grid grid-cols-8 gap-6">

    <!-- Ocupa 2 de 8: Árvore de Categorias -->
    <div class="col-span-2">

        <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">

            {{-- Cabeçalho da árvore --}}
            <div class="flex items-center justify-between border-b border-gray-200 px-3 py-2 dark:border-gray-700">
                <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                    Categorias
                </span>

                <button
                    type="button"
                    wire:click="newCategory"
                    class="inline-flex items-center gap-1 rounded-md bg-amber-500 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                >
                    + Nova
                </button>
            </div>

            {{-- Árvore com rolagem --}}
            <div class="max-h-[70vh] overflow-y-auto p-2">
                <livewire:catalog::categories.categories-tree />
            </div>

        </div>

    </div>

    <!-- Ocupa as 6 restantes (2 + 6 = 8) -->
    <div class="col-span-6">

        <livewire:catalog::categories.categories-form
            :params="[
                'categoryId' => $categoryId,
                'parentId' => $parentId,
            ]"
            :wire:key="'category-form-'.$categoryId.'-'.$parentId"
        />

    </div>

</div>
