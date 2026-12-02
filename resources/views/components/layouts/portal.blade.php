@php $rtl = app()->getLocale() === 'ar'; $user = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => __('clinic.ui.portal_title')])
    @livewireStyles
</head>
<body x-data="navState()">
<a class="skip" href="#main">{{ __('clinic.ui.skip') }}</a>
<header class="topbar">
    <a class="flex items-center gap-2.5 font-bold text-slate-900 dark:text-white" href="{{ route('portal') }}">
        <span class="grid size-9 place-items-center rounded-lg bg-gradient-to-br from-primary-500 to-primary-700 text-white"><x-icon name="logo" /></span>
        <span>DocDesk <span class="font-medium text-slate-500">· {{ __('clinic.ui.portal_title') }}</span></span>
    </a>
    <span class="grow"></span>
    @unless ($user->must_change_password)
        <a class="btn btn--primary" href="{{ route('portal.book') }}"><x-icon name="plus" /><span class="hide-m">{{ __('clinic.ui.book_new') }}</span></a>
    @endunless
    <button type="button" class="iconbtn" @click="toggleTheme()" aria-label="{{ __('clinic.ui.dark_mode') }}"><span x-show="!dark"><x-icon name="moon" /></span><span x-show="dark" x-cloak><x-icon name="sun" /></span></button>
    <form method="POST" action="{{ route('locale') }}">@csrf<input type="hidden" name="locale" value="{{ $rtl ? 'en' : 'ar' }}"><button class="btn btn--sm"><x-icon name="languages" class="size-4" />{{ $rtl ? 'EN' : 'ع' }}</button></form>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn--sm"><x-icon name="log-out" class="size-4" /><span class="hide-m">{{ __('clinic.ui.logout') }}</span></button></form>
</header>
<main class="canvas max-w-5xl" id="main">{{ $slot }}</main>
@include('partials.overlays')
@livewireScripts
</body>
</html>
