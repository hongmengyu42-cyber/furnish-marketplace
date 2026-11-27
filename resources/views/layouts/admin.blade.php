@include('layouts.partials.header')
<body class="@yield('body_class') workspace-body">
@include('layouts.partials.workspace-shell', ['workspace' => 'admin'])
@include('layouts.partials.scripts')
</body>
</html>
