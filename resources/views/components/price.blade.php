@props(['amount', 'class' => ''])
<span {{ $attributes->merge(['class' => $class]) }}>{{ \App\Support\Money::fromRupiah((int) $amount)->format() }}</span>
