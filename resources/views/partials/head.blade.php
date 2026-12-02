<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light dark">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ __('clinic.app') }}</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%230D9488'/%3E%3Cpath d='M10 6h4v4h4v4h-4v4h-4v-4H6v-4h4z' fill='white'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/docdesk.css') }}?v={{ @filemtime(public_path('css/docdesk.css')) }}">
{{-- Theme is applied before first paint (no light/dark flash). --}}
<script>(function(){try{var t=localStorage.getItem('dd-theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');if(t==='dark')document.documentElement.classList.add('dark');}catch(e){}})();</script>
<script src="{{ asset('js/docdesk.js') }}?v={{ @filemtime(public_path('js/docdesk.js')) }}"></script>
