@php $rtl = app()->getLocale() === 'ar'; $cur = $settings['currency'] ?: __('clinic.kpi.currency'); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('clinic.ui.invoice') }} {{ $invoice->number }}</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap">
@include('print._styles')
<style>.tot { margin-inline-start: auto; width: 260px; margin-top: 12px; } .tot div { display: flex; justify-content: space-between; padding: 4px 0; } .tot .big { border-top: 1.5px solid var(--ink); font-weight: 700; font-size: 1.15em; padding-top: 8px; } .tag { display: inline-block; padding: 2px 10px; border-radius: 6px; font-weight: 700; font-size: .85em; background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }</style>
</head>
<body>
@if ($invoice->isVoid())<div class="void">VOID</div>@endif
<div class="toolbar">
    <a href="?size=a4" class="{{ $size === 'A4' ? 'on' : '' }}">A4</a><a href="?size=a5" class="{{ $size === 'A5' ? 'on' : '' }}">A5</a>
    <button onclick="window.print()">🖨 {{ __('clinic.ui.print') }}</button>
</div>
<main class="sheet">
    <header class="hd">
        <div class="logo"><span class="mark">{!! \App\Support\Icons::svg('logo', 'size-5') !!}</span>
            <div><h1>{{ $settings['center_name'] ?: 'DocDesk' }}</h1><div class="mut">{{ $invoice->branch?->name }}</div>@if ($settings['center_phone'])<div class="mut num" dir="ltr">{{ $settings['center_phone'] }}</div>@endif</div></div>
        <div style="text-align:end"><div style="font-size:1.3em;font-weight:700">{{ __('clinic.ui.invoice') }}</div><div class="num">{{ $invoice->number }}</div>
            <span class="tag">{{ __('clinic.inv.'.$invoice->status) }}</span></div>
    </header>

    <section class="meta">
        <div><b>{{ __('clinic.ui.patient') }}</b>{{ $invoice->patient->name }}</div>
        <div><b>{{ __('clinic.ui.file') }}</b><span class="num">{{ $invoice->patient->file_number }}</span></div>
        <div><b>{{ __('clinic.ui.date') }}</b><span class="num">{{ $invoice->created_at->format('Y-m-d H:i') }}</span></div>
        @if ($invoice->claim)<div><b>{{ __('clinic.ui.insurance') }}</b>{{ $invoice->claim->company?->name }}</div><div><b>{{ __('clinic.ui.claim_no') }}</b><span class="num">{{ $invoice->claim->claim_number }}</span></div>@endif
    </section>

    <table>
        <thead><tr><th>#</th><th>{{ __('clinic.ui.service') }}</th><th class="end">{{ __('clinic.ui.qty') }}</th><th class="end">{{ __('clinic.ui.price') }}</th><th class="end">{{ __('clinic.ui.total') }}</th></tr></thead>
        <tbody>@foreach ($invoice->items as $n => $it)
            <tr><td class="num mut">{{ $n + 1 }}</td><td>{{ $it->description }}</td><td class="num end">{{ $it->quantity }}</td><td class="num end">{{ number_format($it->unit_price, 2) }}</td><td class="num end">{{ number_format($it->line_total, 2) }}</td></tr>
        @endforeach</tbody>
    </table>

    <div class="tot num">
        <div><span>{{ __('clinic.ui.subtotal') }}</span><span>{{ number_format($invoice->subtotal, 2) }}</span></div>
        @if ((float) $invoice->discount > 0)<div><span>{{ __('clinic.ui.discount') }}</span><span>−{{ number_format($invoice->discount, 2) }}</span></div>@endif
        @if ((float) $invoice->insurance_covered > 0)<div><span>{{ __('clinic.ui.insurance_share') }}</span><span>−{{ number_format($invoice->insurance_covered, 2) }}</span></div>@endif
        <div class="big"><span>{{ __('clinic.ui.patient_share') }}</span><span>{{ number_format($invoice->total, 2) }} {{ $cur }}</span></div>
        <div><span>{{ __('clinic.ui.paid') }}</span><span>{{ number_format($invoice->paid, 2) }}</span></div>
        <div><span>{{ __('clinic.ui.balance') }}</span><span>{{ $invoice->balance }}</span></div>
    </div>

    @if ($invoice->payments->isNotEmpty())
        <table style="margin-top:14px"><thead><tr><th>{{ __('clinic.ui.payments') }}</th><th>{{ __('clinic.ui.method') }}</th><th class="end">{{ __('clinic.ui.amount') }}</th></tr></thead>
            <tbody>@foreach ($invoice->payments as $pm)<tr><td class="num">{{ $pm->paid_at->format('Y-m-d H:i') }}</td><td>{{ __('clinic.ui.'.($pm->method === 'insurance' ? 'insurance_m' : $pm->method)) }}</td><td class="num end">{{ number_format($pm->amount, 2) }}</td></tr>@endforeach</tbody></table>
    @endif

    <div class="grow"></div>
    <footer class="ft">
        <div class="qr"><img src="{{ $qr }}" alt="QR"><div class="mut" style="font-size:.75em">{{ __('clinic.ui.scan_verify') }}</div></div>
        <div class="mut" style="text-align:center;font-size:.8em">{{ $settings['invoice_footer'] }}<br>{{ $settings['center_address'] }}</div>
        <div class="mut" style="font-size:.8em">DocDesk</div>
    </footer>
</main>
</body></html>
