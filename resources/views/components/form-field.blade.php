@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'autocomplete' => null, 'placeholder' => null])

<div>
    <label for="field-{{ $name }}" class="block text-sm font-medium text-neutral-800">{{ $label }}</label>

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="field-{{ $name }}"
        value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @if ($required) required @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @class([
            'mt-1 w-full rounded-md border px-3 py-2 text-sm focus:outline-none',
            'border-red-400 focus:border-red-600' => $errors->has($name),
            'border-neutral-300 focus:border-neutral-900' => ! $errors->has($name),
        ])
    >

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
