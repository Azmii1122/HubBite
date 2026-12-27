<x-guest-layout>
    <x-slot name="title">Verifikasi Email - HubBite</x-slot>

    <div class="space-y-6">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Verifikasi Email
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Periksa Kotak Masukmu
            </h2>
            <p class="text-sm text-gray-500">
                Terima kasih telah mendaftar! Klik tautan verifikasi yang baru saja kami kirim ke alamat email kamu sebelum melanjutkan.
            </p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-700">
                Tautan verifikasi baru telah dikirim ke alamat email yang kamu daftarkan.
            </div>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                @csrf
                <button type="submit"
                        class="w-full sm:w-auto bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-sm py-3 px-6 rounded-xl transition">
                    Kirim Ulang Email Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm font-bold text-gray-500 hover:text-gray-800 transition">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
