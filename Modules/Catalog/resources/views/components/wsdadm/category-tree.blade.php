@props([
    'categories' => [],
    'level' => 0,
])

@if (!empty($categories))

    <ul class="flex flex-col gap-0.5 text-sm">
        @foreach($categories as $category)
            <li class="category-node level-{{ $level }}">
                @if(empty($category['children']))
                    <a href="#"
                       wire:click.prevent="dispatch('category-selected', { categoryId: {{ $category['id'] }} })"
                       class="block rounded px-2 py-1 text-gray-800 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ $category['name'] }}
                    </a>
                @else
                    <details>
                        <summary class="cursor-pointer rounded px-2 py-1 text-gray-800 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700">
                            <span wire:click.prevent="dispatch('category-selected', { categoryId: {{ $category['id'] }} })">{{ $category['name'] }}</span>
                        </summary>
                        <div class="ml-3 border-l border-gray-200 pl-2 dark:border-gray-700">
                            <x-catalog::wsdadm.category-tree
                                :categories="$category['children']"
                                :level="$level + 1"
                            />
                        </div>
                    </details>
                @endif
            </li>
        @endforeach
    </ul>

@endif
