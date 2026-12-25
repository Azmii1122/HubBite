<x-app-layout>
    <x-slot name="title">Profil Akun - HubBite</x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-20 space-y-6">
        <!-- Profile Header Banner -->
        <div class="rounded-3xl bg-gradient-to-r from-orange-500 via-brand-500 to-amber-500 p-6 sm:p-8 text-white shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/20 backdrop-blur-sm border border-white/30 flex items-center justify-center text-2xl font-black text-white shrink-0">
                    {{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}
                </div>
                <div>
                    <span class="inline-block bg-white/20 px-3 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider">
                        {{ $user->isAdmin() ? 'Administrator' : ($user->isMerchant() ? 'Merchant / Seller' : 'Pembeli / Mahasiswa') }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black tracking-tight mt-1">{{ $user->name }}</h1>
                    <p class="text-xs sm:text-sm text-orange-50">{{ $user->email }}</p>
                </div>
            </div>

            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-2 bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2.5 rounded-xl text-xs font-bold text-white transition self-start sm:self-center">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>

        <!-- Section 1: Informasi Profil -->
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <!-- Section 2: Ubah Kata Sandi -->
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <!-- Section 3: Zona Berbahaya (Hapus Akun) -->
        <div class="bg-white rounded-3xl border border-red-100 shadow-sm p-6 sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
