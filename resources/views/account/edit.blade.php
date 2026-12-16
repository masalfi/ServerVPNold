<x-layout title="Akun">
    <h1 class="text-2xl font-semibold">Akun</h1>
    <p class="mt-1 text-sm text-muted">Masuk sebagai {{ $user->email }}</p>

    <x-card title="Ganti password" class="mt-6 max-w-xl">
        <form method="POST" action="{{ route('account.update') }}" class="space-y-5">
            @csrf @method('PUT')
            <x-field name="current_password" label="Password saat ini" type="password" autocomplete="current-password" required />
            <x-field name="password" label="Password baru" type="password" autocomplete="new-password" required minlength="8" hint="Minimal 8 karakter." />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
            <x-button data-busy="Menyimpan…">Ganti password</x-button>
        </form>
    </x-card>
</x-layout>
