<x-layouts.admin title="Profil">
    <form method="POST" action="{{ route('admin.profil.update') }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @method('PUT')

        <x-form.field name="name" label="Nama" :value="$profil->name" maxlength="100" autocomplete="name" required />
        <x-form.field name="headline" label="Profesi / headline" :value="$profil->headline" maxlength="120" hint="Mis. Quality Assurance & IT Support." required />
        <x-form.textarea name="intro" label="Perkenalan singkat" :value="$profil->intro" rows="3" maxlength="500" hint="Tampil di Beranda. Maksimal 500 karakter." />
        <x-form.textarea name="bio_md" label="Bio lengkap (Markdown)" :value="$profil->bio_md" rows="12" class="font-mono text-sm" hint="Tampil di halaman Tentang. HTML mentah tidak didukung." />

        <fieldset class="space-y-4">
            <legend class="text-base font-semibold">Kontak & tautan sosial</legend>
            <x-form.field name="public_email" label="Email publik" type="email" :value="$profil->public_email" autocomplete="email" hint="Kosongkan bila tidak ingin ditampilkan." />
            <x-form.field name="linkedin_url" label="URL LinkedIn" type="url" :value="$profil->linkedin_url" placeholder="https://www.linkedin.com/in/…" />
            <x-form.field name="github_url" label="URL GitHub" type="url" :value="$profil->github_url" placeholder="https://github.com/…" />
        </fieldset>

        <x-form.button>Simpan profil</x-form.button>
    </form>
</x-layouts.admin>
