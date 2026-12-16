<!DOCTYPE html>
<html lang="id">
<x-head title="Masuk" />
<body class="grid min-h-dvh place-items-center bg-bar p-4 font-sans text-ink antialiased">
    <main class="w-full max-w-sm">
        <div class="mb-6 text-white">
            <h1 class="text-2xl font-semibold break-words">{{ config('app.name') }}</h1>
            <p class="mt-1 text-sm">Masuk untuk mengelola server</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-5 rounded-card bg-surface p-6">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input type="checkbox" name="remember" value="1" class="size-5 accent-brand">
                Tetap masuk di perangkat ini
            </label>
            <x-button class="w-full" data-busy="Memeriksa…">Masuk</x-button>
        </form>
    </main>
</body>
</html>
