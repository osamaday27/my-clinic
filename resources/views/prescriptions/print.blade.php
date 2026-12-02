@php $rtl = app()->getLocale() === 'ar'; $ref = 'RX-'.str_pad((string) $rx->id, 6, '0', STR_PAD_LEFT); $d = $rx->doctor; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('clinic.rx.title') }} {{ $ref }}</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap">
@include('print._styles')
<style>.rx { font-size: 2.2em; font-weight: 700; color: var(--teal); line-height: 1; margin: 14px 0 4px; font-family: Georgia, serif; } .drug { font-weight: 600; } .sig { width: 180px; border-top: 1px solid var(--ink); text-align: center; padding-top: 4px; margin-top: 36px; }</style>
</head>
<body>
<div class="toolbar">
    <a href="?size=a5" class="{{ $size === 'A5' ? 'on' : '' }}">A5</a><a href="?size=a4" class="{{ $size === 'A4' ? 'on' : '' }}">A4</a>
    <button onclick="window.print()">🖨 {{ __('clinic.ui.print') }}</button>
</div>
<main class="sheet">
    <header class="hd">
        <div class="logo">
            <span class="mark">{!! \App\Support\Icons::svg('logo', 'size-5') !!}</span>
            <div><h1>{{ $settings['center_name'] ?: 'DocDesk' }}</h1><div class="mut">{{ $d->clinic->branch?->name }} · {{ $d->clinic->name }}</div>
                @if ($settings['center_phone'])<div class="mut num" dir="ltr">{{ $settings['center_phone'] }}</div>@endif</div>
        </div>
        <div style="text-align:end"><strong>{{ __('clinic.ui.dr') }} {{ $d->name }}</strong><div class="mut">{{ $d->specialty }}</div></div>
    </header>

    <section class="meta">
        <div><b>{{ __('clinic.ui.patient') }}</b>{{ $rx->patient->name }}</div>
        <div><b>{{ __('clinic.ui.file') }}</b><span class="num">{{ $rx->patient->file_number }}</span></div>
        <div><b>{{ __('clinic.ui.date') }}</b><span class="num">{{ $rx->created_at->format('Y-m-d') }}</span></div>
        <div><b>{{ __('clinic.ui.age') }}</b><span class="num">{{ $rx->patient->age ?? '—' }}</span></div>
        <div><b>{{ __('clinic.ui.gender') }}</b>{{ $rx->patient->gender ? __('clinic.ui.'.$rx->patient->gender) : '—' }}</div>
        <div><b>{{ __('clinic.ui.ref') }}</b><span class="num">{{ $ref }}</span></div>
    </section>
    @if (filled($rx->patient->allergies))<div style="color:#be123c;font-weight:600;font-size:.9em">⚠ {{ __('clinic.ui.allergy') }}: {{ $rx->patient->allergies }}</div>@endif

    <div class="rx">℞</div>
    <table>
        <thead><tr><th>#</th><th>{{ __('clinic.rx.medicine') }}</th><th>{{ __('clinic.rx.dose') }}</th><th>{{ __('clinic.rx.frequency') }}</th><th>{{ __('clinic.rx.days') }}</th></tr></thead>
        <tbody>@foreach ($rx->items as $n => $i)
            <tr><td class="num mut">{{ $n + 1 }}</td><td><span class="drug">{{ $i->medicine->name }} {{ $i->medicine->strength }}</span><div class="mut">{{ $i->medicine->generic_name }}@if ($i->instructions) · {{ $i->instructions }}@endif</div></td>
                <td>{{ $i->dose }}</td><td>{{ $i->frequency }}</td><td class="num">{{ $i->duration_days }}</td></tr>
        @endforeach</tbody>
    </table>
    @if ($rx->notes)<p style="margin-top:12px"><strong>{{ __('clinic.ui.notes') }}:</strong> {{ $rx->notes }}</p>@endif

    <div class="grow"></div>
    <footer class="ft">
        <div class="qr"><img src="{{ $qr }}" alt="QR"><div class="mut" style="font-size:.75em">{{ __('clinic.ui.scan_verify') }}</div></div>
        <div class="mut" style="text-align:center;font-size:.8em">{{ $settings['rx_footer'] }}<br>{{ $settings['center_address'] }}</div>
        <div class="sig">{{ __('clinic.rx.signature') }}</div>
    </footer>
</main>
</body></html>
