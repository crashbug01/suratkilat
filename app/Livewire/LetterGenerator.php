<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\LetterType;
use App\Services\Letter\FieldDefinition;
use App\Services\Letter\FieldSchemaBuilder;
use App\Services\Letter\LetterRenderer;
use App\Services\Letter\RenderedLetter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Formulir dinamis dan pratinjau langsung (UC-04, UC-05, UC-07; FR-02, FR-03, FR-04, FR-06).
 *
 * Seluruh isian hidup hanya di state komponen (halaman) dan permintaan; tidak ada yang
 * ditulis ke database atau disk (PRD 9, privasi tanpa akun). Unduhan PDF memakai form POST biasa
 * ke LetterPdfController (bukan lewat komponen) agar validasi ulang dan pembatasan laju ada di rute.
 *
 * Catatan nama: Livewire memanggil method rules(), messages(), dan validationAttributes()
 * secara otomatis bila ada, jadi helper di sini sengaja diberi nama lain.
 *
 * @property-read LetterType $letterType
 * @property-read list<FieldDefinition> $fields
 * @property-read RenderedLetter|null $previewLetter
 * @property-read bool $isComplete
 * @property-read string $copyText
 */
class LetterGenerator extends Component
{
    #[Locked]
    public int $letterTypeId;

    /**
     * Isian pengguna, key = key field di field_schema.
     *
     * @var array<string, mixed>
     */
    public array $data = [];

    /**
     * Field yang sudah disentuh pengguna; galat hanya ditampilkan untuk field ini
     * sehingga formulir tidak langsung penuh pesan merah saat pertama dibuka.
     *
     * @var array<string, bool>
     */
    #[Locked]
    public array $touched = [];

    public function mount(LetterType $letterType): void
    {
        $this->letterTypeId = (int) $letterType->getKey();
        $this->data = app(FieldSchemaBuilder::class)->defaults($letterType->field_schema ?? []);

        // Setelah unduhan PDF ditolak server (validasi gagal) atau gagal dibuat, controller mengembalikan
        // pengguna ke halaman ini dengan isian lama. Pulihkan isian dan tampilkan galatnya (UC-06 alur alternatif).
        $old = old('data');
        if (is_array($old)) {
            foreach (array_keys($this->data) as $key) {
                if (isset($old[$key]) && is_scalar($old[$key])) {
                    $this->data[$key] = (string) $old[$key];
                }
            }
            $this->showMissing();
        }
    }

    /** Dipanggil Livewire setiap properti berubah, mis. "data.nama". */
    public function updated(string $name): void
    {
        if (! str_starts_with($name, 'data.')) {
            return;
        }

        $this->touched[$name] = true;
        $this->refreshErrors();
    }

    /** Dipanggil tombol Salin/Unduh saat isian belum lengkap: tampilkan semua galat. */
    public function showMissing(): void
    {
        foreach ($this->fields as $field) {
            $this->touched['data.'.$field->key] = true;
        }

        $this->refreshErrors();
    }

    #[Computed]
    public function letterType(): LetterType
    {
        return LetterType::query()->published()->findOrFail($this->letterTypeId);
    }

    /** @return list<FieldDefinition> */
    #[Computed]
    public function fields(): array
    {
        return app(FieldSchemaBuilder::class)->fields($this->schema());
    }

    /** Surat untuk pratinjau; field wajib yang kosong tampil sebagai "[Label]". */
    #[Computed]
    public function previewLetter(): ?RenderedLetter
    {
        try {
            return app(LetterRenderer::class)->renderFor($this->letterType, $this->data, preview: true);
        } catch (InvalidArgumentException $e) {
            report($e);

            return null;
        }
    }

    /** True bila semua isian lolos validasi (syarat salin dan, di hari 4, unduh PDF). */
    #[Computed]
    public function isComplete(): bool
    {
        return Validator::make(['data' => $this->data], $this->schemaRules())->passes();
    }

    /** Teks polos surat final untuk tombol Salin; kosong bila isian belum lengkap. */
    #[Computed]
    public function copyText(): string
    {
        if (! $this->isComplete) {
            return '';
        }

        try {
            return app(LetterRenderer::class)->renderFor($this->letterType, $this->data)->toText();
        } catch (InvalidArgumentException $e) {
            report($e);

            return '';
        }
    }

    public function render(): View
    {
        return view('livewire.letter-generator');
    }

    /** @return array<string, mixed> */
    private function schema(): array
    {
        return $this->letterType->field_schema ?? [];
    }

    /** @return array<string, list<string>> */
    private function schemaRules(): array
    {
        return app(FieldSchemaBuilder::class)->rules($this->schema(), 'data');
    }

    /** @return array<string, string> */
    private function schemaAttributes(): array
    {
        return app(FieldSchemaBuilder::class)->attributes($this->schema(), 'data');
    }

    /**
     * Validasi seluruh isian, tetapi hanya tampilkan galat untuk field yang sudah disentuh.
     * Karena semua field dievaluasi ulang, galat yang bergantung pada field lain
     * (mis. tanggal selesai terhadap tanggal mulai) ikut diperbarui.
     */
    private function refreshErrors(): void
    {
        $validator = Validator::make(
            ['data' => $this->data],
            $this->schemaRules(),
            [],
            $this->schemaAttributes(),
        );

        $this->resetErrorBag();

        foreach ($validator->errors()->messages() as $field => $messages) {
            if (! isset($this->touched[$field])) {
                continue;
            }
            foreach ($messages as $message) {
                $this->addError($field, $message);
            }
        }
    }
}
