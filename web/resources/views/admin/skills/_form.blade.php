@php
    /** @var \App\Models\Skill $keahlian */
    $pilihanKelompok = collect(\App\Enums\SkillGroup::cases())->mapWithKeys(fn ($grup) => [$grup->value => $grup->label()])->all();
    $pilihanLevel = collect(range(1, 5))->mapWithKeys(fn ($n) => [$n => $n.' dari 5'])->all();
@endphp
<x-form.field name="name" label="Nama" :value="$keahlian->name" maxlength="80" required />
<x-form.field name="slug" label="Slug" :value="$keahlian->slug" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" hint="Huruf kecil, angka, dan tanda hubung. Kosongkan untuk dibuat dari nama." />
<x-form.select name="group" label="Kelompok" :options="$pilihanKelompok" :value="$keahlian->group?->value" required />
<x-form.select name="level" label="Tingkat" :options="$pilihanLevel" :value="$keahlian->level" placeholder="Tidak ditampilkan" />
<x-form.field name="sort_order" label="Urutan" type="number" :value="$keahlian->sort_order" min="0" max="65535" inputmode="numeric" hint="Angka kecil tampil lebih dulu." />
<x-form.checkbox name="is_primary" label="Keahlian utama (tampil di Beranda)" :checked="$keahlian->is_primary" />
