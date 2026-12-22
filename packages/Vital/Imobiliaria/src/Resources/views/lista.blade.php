<x-admin::layouts>
    <x-slot:title>{{ $titulo }}</x-slot>
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="text-xl font-bold dark:text-white">{{ $titulo }}</div>
            {{ $acoes ?? '' }}
        </div>
        <x-admin::datagrid :src="route($rota)"><x-admin::shimmer.datagrid /></x-admin::datagrid>
    </div>
</x-admin::layouts>
