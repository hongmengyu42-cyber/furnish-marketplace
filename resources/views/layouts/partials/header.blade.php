<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="color-scheme" content="light dark" />
    <script>
      (function () {
        try {
          var s = localStorage.getItem('color-scheme');
          var m = document.querySelector('meta[name="color-scheme"]');
          if (s === 'light' || s === 'dark') {
            if (m) m.content = s;
            document.documentElement.setAttribute('data-bs-theme', s);
          } else {
            var d = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-bs-theme', d ? 'dark' : 'light');
          }
        } catch (e) {}
      })();
    </script>
    <title>@yield('title', config('app.name', 'Furnish'))</title>
    <meta name="description" content="@yield('meta_description', 'Explore handcrafted modern furniture, lighting, and home decor at Furnish.')">
    <meta property="og:title" content="@yield('title', config('app.name', 'Furnish'))">
    <meta property="og:description" content="@yield('meta_description', 'Explore handcrafted modern furniture, lighting, and home decor at Furnish.')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
      <meta property="og:image" content="@yield('og_image')">
    @endif
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}">
    @stack('head')
  </head>
