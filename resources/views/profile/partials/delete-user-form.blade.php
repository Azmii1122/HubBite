<section class="space-y-4" x-data="{ confirmingDeletion: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
    <header class="flex items-start justify-between gap-4 border-b border-red-100 pb-4">
        <div>
            <h2 class="text-lg font-extrabold text-red-600">Hapus Akun</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Setelah akun dihapus, seluruh data profil dan akses akun kamu akan dihapus secara permanen.
            </p>
        </div>
        <span class="w-10 h-10 rounded-2xl bg-red-50 text-red-500 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </span>
    </header>

    <div x-show="!confirmingDeletion">
        <button type="button"
                @click="confirmingDeletion = true"
                class="border border-red-500 text-red-600 hover:bg-red-500 hover:text-white font-bold text-xs px-5 py-2.5 rounded-xl transition">
            Hapus Akun Saya
        </button>
    </div>

    <form x-show="confirmingDeletion"
          x-cloak
          method="post"
          action="{{ route('profile.destroy') }}"
          class="rounded-2xl bg-red-50/70 border border-red-200 p-5 space-y-4">
        @csrf
        @method('delete')

        <div>
            <h3 class="text-sm font-extrabold text-red-700">Konfirmasi Penghapusan Akun</h3>
            <p class="text-xs text-red-600 mt-1">
                Masukkan kata sandi akunmu untuk mengonfirmasi penghapusan permanen.
            </p>
        </div>

        <div class="space-y-1.5">
            <label for="delete_account_password" class="block text-xs font-bold text-gray-700">Kata Sandi</label>
            <input id="delete_account_password"
                   name="password"
                   type="password"
                   placeholder="Masukkan kata sandi"
                   class="block w-full rounded-xl border-red-200 bg-white px-4 py-2.5 text-sm text-gray-900 focus:border-red-500 focus:ring-red-500">
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1" />
        </div>

        <div class="flex items-center justify-end gap-2">
            <button type="button"
                    @click="confirmingDeletion = false"
                    class="px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50 transition">
                Batal
            </button>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition">
                Ya, Hapus Akun
            </button>
        </div>
    </form>
</section>
