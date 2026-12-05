@props(['stats'])
<section aria-labelledby="stats-title">
    <h2 id="stats-title">EcoCity в цифрах</h2>
    <div class="grid">
        @foreach ($stats as $label => $value)<p class="card"><span class="stat">{{ $value }}</span> {{ $label }}</p>@endforeach
    </div>
</section>
