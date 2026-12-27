<section class="space-y-5">
    <header class="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
        <div>
            <h2 class="text-lg font-extrabold text-gray-900">Ubah Kata Sandi</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Gunakan kata sandi yang kuat dan unik untuk menjaga keamanan akunmu.
            </p>
        </div>
        <span class="w-10 h-10 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-lock"></i>
        </span>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div class="space-y-1.5">
            <label for="update_password_current_password" class="block text-xs font-bold text-gray-700">Kata Sandi Saat Ini</label>
            <input id="update_password_current_password"
                   name="current_password"
                   type="password"
                   autocomplete="current-password"
                   placeholder="Masukkan kata sandi saat ini"
                   class="block w-full rounded-xl border-gray-200 bg-gray-50/70 px-4 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="update_password_password" class="block text-xs font-bold text-gray-700">Kata Sandi Baru</label>
                <input id="update_password_password"
                       name="password"
                       type="password"
                       autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/70 px-4 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
            </div>

            <div class="space-y-1.5">
                <label for="update_password_password_confirmation" class="block text-xs font-bold text-gray-700">Konfirmasi Kata Sandi Baru</label>
                <input id="update_password_password_confirmation"
                       name="password_confirmation"
                       type="password"
                       autocomplete="new-password"
                       placeholder="Ulangi kata sandi baru"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/70 px-4 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
            </div>
        </div>

        <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 3000)"
                   class="text-xs font-bold text-emerald-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i> Kata sandi berhasil diperbarui.
                </p>
            @else
                <span></span>
            @endif

            <button type="submit"
                    class="bg-gray-900 hover:bg-gray-800 text-white font-bold text-xs px-6 py-3 rounded-xl transition">
                Perbarui Kata Sandi
            </button>
        </div>
    </form>
</section>
