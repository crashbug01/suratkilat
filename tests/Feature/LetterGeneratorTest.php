<?php

declare(strict_types=1);

use App\Livewire\LetterGenerator;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Letters\SuratIzinSakit;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();
});

function letterGenerator(LetterType $type)
{
    return Livewire::test(LetterGenerator::class, ['letterType' => $type]);
}

it('menampilkan semua field dari skema', function () {
    letterGenerator($this->type)
        ->assertSee('Kota tempat surat dibuat')
        ->assertSee('Ditujukan kepada')
        ->assertSee('Nama lengkap')
        ->assertSee('Surat keterangan dokter')
        ->assertSee('Boleh dikosongkan.');
});

it('mengisi nilai awal dari skema', function () {
    letterGenerator($this->type)
        ->assertSet('data.surat_dokter', 'tidak')
        ->assertSet('data.nama', '')
        ->assertSet('data.tanggal_surat', fn ($value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1);
});

it('menampilkan penanda label pada pratinjau awal', function () {
    letterGenerator($this->type)
        ->assertSee('[Nama lengkap]')
        ->assertSee('Hal')
        ->assertSee('Izin sakit');
});

it('memperbarui pratinjau saat formulir diisi', function () {
    letterGenerator($this->type)
        ->set('data.nama', 'Rina Maharani')
        ->assertSee('Rina Maharani')
        ->assertDontSee('[Nama lengkap]');
});

it('meng-escape isian pengguna di pratinjau', function () {
    letterGenerator($this->type)
        ->set('data.nama', '<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

it('tidak menampilkan galat pada field yang belum disentuh', function () {
    letterGenerator($this->type)
        ->set('data.nama', 'Rina')
        ->assertHasNoErrors(['data.kota', 'data.tujuan_jabatan']);
});

it('menampilkan galat berbahasa Indonesia saat field wajib dikosongkan', function () {
    letterGenerator($this->type)
        ->set('data.nama', 'Rina')
        ->set('data.nama', '')
        ->assertHasErrors(['data.nama'])
        ->assertSee('Nama lengkap wajib diisi.');
});

it('menghapus galat setelah field diperbaiki', function () {
    letterGenerator($this->type)
        ->set('data.nama', 'Rina')
        ->set('data.nama', '')
        ->assertHasErrors(['data.nama'])
        ->set('data.nama', 'Rina Maharani')
        ->assertHasNoErrors(['data.nama']);
});

it('memvalidasi tanggal selesai terhadap tanggal mulai', function () {
    letterGenerator($this->type)
        ->set('data.tanggal_mulai', '2026-11-20')
        ->set('data.tanggal_selesai', '2026-11-19')
        ->assertHasErrors(['data.tanggal_selesai'])
        ->assertSee('harus sama dengan atau setelah Tidak hadir mulai tanggal')
        ->set('data.tanggal_mulai', '2026-11-18')
        ->assertHasNoErrors(['data.tanggal_selesai']);
});

it('menampilkan semua galat wajib saat showMissing dipanggil', function () {
    letterGenerator($this->type)
        ->call('showMissing')
        ->assertHasErrors(['data.kota', 'data.tujuan_jabatan', 'data.nama'])
        ->assertSee('wajib diisi');
});

it('mengosongkan teks salin selama isian belum lengkap', function () {
    letterGenerator($this->type)
        ->assertSee('data-text=""', false)
        ->assertSee('Lengkapi kolom wajib');
});

it('menyediakan teks salin setelah isian lengkap', function () {
    letterGenerator($this->type)
        ->set('data', SuratIzinSakit::sample())
        ->assertSee('data-text="Bandung, 18 November 2026', false)
        ->assertSee('Surat siap disalin atau diunduh.')
        ->assertDontSee('Lengkapi kolom wajib');
});

it('tidak membolehkan klien mengubah jenis surat', function () {
    expect(fn () => letterGenerator($this->type)->set('letterTypeId', 999))->toThrow(Exception::class);
});
