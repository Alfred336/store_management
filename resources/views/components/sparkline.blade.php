@props([
    'series' => [],      // float[] – one value per point
    'labels' => [],      // string[] – tooltip labels (dates / period names)
    'sparkKey' => null,  // unique key for targeted Livewire @sparkline-update events
    'height'  => '48',   // canvas height in px
])

<div
    x-data="appSparkline({{ Js::from($series) }}, {{ Js::from($labels) }}, {{ Js::from($sparkKey) }})"
    x-init="init()"
    @sparkline-update.window="onUpdate($event.detail)"
    wire:ignore
    style="height: {{ $height }}px"
>
    <canvas x-ref="canvas" height="{{ $height }}" role="img" aria-label="{{ $sparkKey ? 'Trend chart' : 'Sparkline' }}"></canvas>
</div>
