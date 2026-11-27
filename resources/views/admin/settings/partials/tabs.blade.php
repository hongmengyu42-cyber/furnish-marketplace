<div class="admin-subnav mb-4">
  <a href="{{ route('admin.settings.edit') }}"
     class="admin-subnav-link {{ request()->routeIs('admin.settings.edit') ? 'is-active' : '' }}"
     @if(request()->routeIs('admin.settings.edit')) aria-current="page" @endif>
    Footer &amp; Contact
  </a>
  <a href="{{ route('admin.settings.about.edit') }}"
     class="admin-subnav-link {{ request()->routeIs('admin.settings.about.*') ? 'is-active' : '' }}"
     @if(request()->routeIs('admin.settings.about.*')) aria-current="page" @endif>
    About Us Page
  </a>
</div>
