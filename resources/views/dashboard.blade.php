<x-app-layout>
    <x-slot name="title">Mengarahkan - HubBite</x-slot>

    <div class="min-h-[60vh] flex items-center justify-center" x-data x-init="(async () => { const user = await HubBiteApi.requireAuth(); if (user) HubBiteApi.redirectByRole(user); })()">
        <div class="text-center space-y-2">
            <div class="w-10 h-10 border-4 border-brand-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
            <p class="text-sm font-semibold text-gray-500">Memuat dashboard sesuai role akun...</p>
        </div>
    </div>
</x-app-layout>
