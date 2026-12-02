@props(['icon', 'title', 'desc' => null, 'href' => null, 'meta' => null, 'active' => false])
@php $tag = $href ? 'a' : 'button'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="button" @endif {{ $attributes->merge(['class' => 'feature-card']) }} @if ($active) aria-current="true" @endif>
    <span class="feature-card__i"><x-icon :name="$icon" /></span>
    <span class="min-w-0">
        <span class="feature-card__t block">{{ $title }}</span>
        @if ($desc)<span class="feature-card__d block">{{ $desc }}</span>@endif
    </span>
    @if ($meta !== null)<span class="feature-card__m">{{ $meta }}</span>@endif
</{{ $tag }}>
