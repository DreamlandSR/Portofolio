<x-layouts.auth title="Masuk">
    <h1 class="text-xl font-bold">Masuk ke panel admin</h1>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <x-form.field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-form.field name="password" label="Password" type="password" autocomplete="current-password" required />
        <x-form.button class="w-full">Masuk</x-form.button>
    </form>
</x-layouts.auth>
