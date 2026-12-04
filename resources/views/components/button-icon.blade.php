@props(['name' => 'save'])
<svg {{ $attributes->class(['button-icon']) }} width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('search') <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('view') <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/> @break
        @case('photo') <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 5-5 4 4 4-6 5 7"/> @break
        @case('edit') <path d="M12 20h9M16 3a2.1 2.1 0 0 1 3 3L8 17l-4 1 1-4Z"/> @break
        @case('send') <path d="m22 2-7 20-4-9-9-4 20-7ZM11 13 22 2"/> @break
        @case('print') <path d="M6 9V3h12v6M6 18H3V9h18v9h-3M6 14h12v7H6zM17 11h1"/> @break
        @case('logout') <path d="M9 3H4v18h5M9 12h12m-4-4 4 4-4 4"/> @break
        @case('login') <path d="M15 3h5v18h-5M3 12h12m-4-4 4 4-4 4"/> @break
        @case('swap') <path d="M3 7h18l-4-4M21 17H3l4 4"/> @break
        @default <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h12l4 4v12a2 2 0 0 1-2 2ZM7 3v6h10V3M7 21v-8h10v8"/>
    @endswitch
</svg>
