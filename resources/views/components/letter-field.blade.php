@props(['field'])
@use('App\Enums\FieldType')
@php
    $id = 'field-'.$field->key;
    $path = 'data.'.$field->key;
    $hasError = $errors->has($path);
    $describedBy = trim(($field->help ? $id.'-help' : '').' '.($hasError ? $id.'-error' : ''));
@endphp
{{--
    Satu field formulir dari FieldDefinition. Nilai terhubung ke properti Livewire "data.{key}".
    Atribut name="data[key]" membuat browser ikut mengirim nilai terkini saat form unduh PDF dikirim,
    sehingga isian yang baru diketik dan belum sempat disinkronkan ke server tetap terbawa.
    maxlength, inputmode (papan ketik ponsel), dan autocomplete (WCAG 1.3.5) diturunkan dari skema.
    Teks dan textarea memakai debounce agar pratinjau tidak membebani server; tanggal dan
    pilihan langsung dikirim saat berubah.
--}}
<div {{ $attributes->class('mb-4') }}>
    <label for="{{ $id }}" class="mb-1 block text-sm font-medium">
        {{ $field->label }}
        @if ($field->required)
            <span class="text-error" aria-hidden="true">*</span><span class="sr-only">(wajib)</span>
        @endif
    </label>

    @if ($field->type === FieldType::Textarea)
        <textarea id="{{ $id }}" name="data[{{ $field->key }}]" rows="4"
                  @if ($field->maxLength()) maxlength="{{ $field->maxLength() }}" @endif
                  @if ($field->autocomplete) autocomplete="{{ $field->autocomplete }}" @endif
                  wire:model.live.debounce.400ms="{{ $path }}"
                  class="textarea w-full {{ $hasError ? 'textarea-error' : '' }}"
                  placeholder="{{ $field->placeholder }}"
                  aria-required="{{ $field->required ? 'true' : 'false' }}"
                  aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                  @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif></textarea>
    @elseif ($field->type === FieldType::Select)
        <select id="{{ $id }}" name="data[{{ $field->key }}]"
                wire:model.live="{{ $path }}"
                class="select min-h-11 w-full {{ $hasError ? 'select-error' : '' }}"
                aria-required="{{ $field->required ? 'true' : 'false' }}"
                aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
            <option value="">{{ $field->required ? 'Pilih salah satu' : 'Tidak dipilih' }}</option>
            @foreach ($field->options as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    @elseif ($field->type === FieldType::Date)
        <input id="{{ $id }}" name="data[{{ $field->key }}]" type="date"
               @if ($field->autocomplete) autocomplete="{{ $field->autocomplete }}" @endif
               wire:model.live="{{ $path }}"
               class="input min-h-11 w-full {{ $hasError ? 'input-error' : '' }}"
               aria-required="{{ $field->required ? 'true' : 'false' }}"
               aria-invalid="{{ $hasError ? 'true' : 'false' }}"
               @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
    @else
        <input id="{{ $id }}" name="data[{{ $field->key }}]" type="text"
               autocomplete="{{ $field->autocomplete ?? 'off' }}"
               @if ($field->inputMode()) inputmode="{{ $field->inputMode() }}" @endif
               @if ($field->maxLength()) maxlength="{{ $field->maxLength() }}" @endif
               wire:model.live.debounce.400ms="{{ $path }}"
               class="input min-h-11 w-full {{ $hasError ? 'input-error' : '' }}"
               placeholder="{{ $field->placeholder }}"
               aria-required="{{ $field->required ? 'true' : 'false' }}"
               aria-invalid="{{ $hasError ? 'true' : 'false' }}"
               @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
    @endif

    @if ($field->help)
        <p id="{{ $id }}-help" class="mt-1 text-sm text-base-content/70">{{ $field->help }}</p>
    @endif

    @error($path)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-error" role="alert">{{ $message }}</p>
    @enderror
</div>
