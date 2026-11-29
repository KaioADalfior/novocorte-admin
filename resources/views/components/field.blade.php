{{-- Campo de formulário com label e erro. Uso: <x-field name="email" label="E-mail" type="email" :value="..." /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'id' => null])
@php $id = $id ?? str_replace(['.', '[', ']'], '_', $name); $errorKey = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }} @if($required)<span class="text-rose-500">*</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($errorKey, $value) }}"
           @if($required) required @endif {{ $attributes->except('class')->merge(['class' => 'field-input']) }}>
    @if ($hint) <p class="mt-1.5 text-xs text-zinc-500">{{ $hint }}</p> @endif
    @error($errorKey) <p class="field-error">{{ $message }}</p> @enderror
</div>
