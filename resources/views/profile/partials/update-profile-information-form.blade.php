<section class="space-y-5">
    <header class="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
        <div>
            <h2 class="text-lg font-extrabold text-gray-900">Informasi Profil</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Perbarui nama tampilan dan alamat email akun HubBite kamu.
            </p>
        </div>
        <span class="w-10 h-10 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-user"></i>
        </span>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-bold text-gray-700">Nama Lengkap / Username</label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name', $user->name) }}"
                       required
                       autofocus
                       autocomplete="name"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/70 px-4 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error class="mt-1" :messages="$errors->get('name')" />
            </div>

            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-bold text-gray-700">Alamat Email</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email', $user->email) }}"
                       required
                       autocomplete="username"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/70 px-4 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error class="mt-1" :messages="$errors->get('email')" />
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-800 space-y-2">
                <p>Alamat email kamu belum terverifikasi.</p>
                <button form="send-verification" class="font-bold underline text-amber-900 hover:text-brand-600">
                    Klik di sini untuk mengirim ulang email verifikasi.
                </button>

                @if (session('status') === 'verification-link-sent')
                    <p class="font-semibold text-emerald-700">
                        Tautan verifikasi baru telah dikirim ke alamat email kamu.
                    </p>
                @endif
            </div>
        @endif

        <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 3000)"
                   class="text-xs font-bold text-emerald-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i> Perubahan profil berhasil disimpan.
                </p>
            @else
                <span></span>
            @endif

            <button type="submit"
                    class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-6 py-3 rounded-xl transition">
                Simpan Profil
            </button>
        </div>
    </form>
</section>
