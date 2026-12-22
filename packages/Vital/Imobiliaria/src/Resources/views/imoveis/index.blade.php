<x-admin::layouts>
    <x-slot:title>Imóveis</x-slot>
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="text-xl font-bold dark:text-white">Imóveis</div>
            @if (bouncer()->hasPermission('imoveis.create'))
                <a href="{{ route('admin.imobiliaria.imoveis.create') }}" class="primary-button">Cadastrar imóvel</a>
            @endif
        </div>
        <x-admin::datagrid :src="route('admin.imobiliaria.imoveis.index')"><x-admin::shimmer.datagrid /></x-admin::datagrid>
    </div>
</x-admin::layouts>
