@props(['title', 'subtitle' => null, 'icon' => null])
<div class="page-h">
    <div class="flex items-center gap-3">
        @if ($icon)<span class="grid size-10 place-items-center rounded-lg bg-primary-600 text-white shadow-sm shadow-primary-900/20"><x-icon :name="$icon" /></span>@endif
        <div><h1>{{ $title }}</h1>@if ($subtitle)<p>{{ $subtitle }}</p>@endif</div>
    </div>
    @if (trim($slot) !== '')<div class="row">{{ $slot }}</div>@endif
</div>
