<style>
    @page { size: {{ $size }}; margin: {{ $size === 'A5' ? '10mm' : '14mm' }}; }
    :root { --teal: #0D9488; --ink: #0f172a; --mut: #64748b; --line: #e2e8f0; }
    * { box-sizing: border-box; }
    body { margin: 0; color: var(--ink); background: #f1f5f9; font: {{ $size === 'A5' ? '12px' : '13px' }}/1.55 'IBM Plex Sans Arabic', 'Inter', Tahoma, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    [dir=ltr] body { font-family: 'Inter', 'IBM Plex Sans Arabic', sans-serif; }
    .sheet { background: #fff; width: {{ $size === 'A5' ? '148mm' : '210mm' }}; min-height: {{ $size === 'A5' ? '210mm' : '297mm' }}; margin: 16px auto; padding: {{ $size === 'A5' ? '10mm' : '14mm' }}; display: flex; flex-direction: column; box-shadow: 0 4px 24px rgba(15,23,42,.12); border-radius: 6px; }
    .hd { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; padding-bottom: 10px; border-bottom: 3px solid var(--teal); }
    .logo { display: flex; gap: 10px; align-items: center; }
    .mark { width: 38px; height: 38px; border-radius: 8px; background: var(--teal); color: #fff; display: grid; place-items: center; }
    .hd h1 { margin: 0; font-size: 1.35em; } .mut { color: var(--mut); font-size: .9em; }
    .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px 14px; margin: 12px 0; padding: 10px 12px; background: #f8fafc; border: 1px solid var(--line); border-radius: 6px; }
    .meta b { display: block; font-size: .8em; color: var(--mut); font-weight: 500; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th { text-align: start; font-size: .82em; color: var(--mut); font-weight: 600; padding: 7px 8px; border-bottom: 1.5px solid var(--ink); }
    td { padding: 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
    .num { font-variant-numeric: tabular-nums; } .end { text-align: end; }
    .grow { flex: 1; }
    .ft { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; padding-top: 10px; border-top: 1px solid var(--line); margin-top: 16px; }
    .mark svg { width: 20px; height: 20px; }
    .qr img { width: {{ $size === 'A5' ? '64px' : '80px' }}; height: auto; display: block; }
    .toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #0f172a; }
    .toolbar a, .toolbar button { font: 600 13px Inter, sans-serif; color: #fff; background: #1e293b; border: 1px solid #334155; padding: 7px 14px; border-radius: 6px; cursor: pointer; text-decoration: none; }
    .toolbar .on, .toolbar button { background: var(--teal); border-color: var(--teal); }
    .void { position: fixed; inset: 0; display: grid; place-items: center; pointer-events: none; font-size: 110px; font-weight: 800; color: rgba(225,29,72,.13); transform: rotate(-24deg); }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; box-shadow: none; width: auto; min-height: auto; padding: 0; border-radius: 0; } }
</style>
