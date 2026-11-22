@props(['value'])

<label {{ $attributes->merge(['class' => 'mb-1.5 block text-[12.5px] font-semibold text-slate-600']) }}>
    {{ $value ?? $slot }}
</label>
