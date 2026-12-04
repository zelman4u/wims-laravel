@props(['module'])

<svg {{ $attributes->class(['module-icon']) }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($module)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1.5" /><rect x="14" y="3" width="7" height="7" rx="1.5" /><rect x="3" y="14" width="7" height="7" rx="1.5" /><rect x="14" y="14" width="7" height="7" rx="1.5" />
            @break
        @case('maintenance_complaints')
            <path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18a2.1 2.1 0 0 0 3 3l5.3-5.3a5 5 0 0 0 6.4-6.4l-3 3-3-3 3-3Z" />
            @break
        @case('neighbourhood_complaint')
            <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l-2 2V11.5a9.5 9.5 0 0 1 19 0Z" /><path d="M7 9h9M7 13h6" />
            @break
        @case('job_order')
            <rect x="5" y="4" width="14" height="18" rx="2" /><rect x="9" y="2" width="6" height="4" rx="1" /><path d="m9 13 2 2 4-4M9 18h6" />
            @break
        @case('inventory')
            <path d="m12 3 9 5v9l-9 5-9-5V8l9-5Zm-9 5 9 5 9-5M12 13v9M7.5 5.5l9 5" />
            @break
        @case('reports')
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Zm0 0v6h6M8 17v-3M12 17v-6M16 17v-4" />
            @break
        @case('monthly_fee')
            <rect x="2" y="5" width="20" height="14" rx="2" /><path d="M2 10h20M6 15h4M17 15h1" />
            @break
        @case('user_management')
            <circle cx="9" cy="7" r="4" /><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 3a4 4 0 0 1 0 8M22 21v-2a7 7 0 0 0-4-6.3" />
            @break
        @case('announcements')
            <path d="M4 11v2a2 2 0 0 0 2 2h2l5 4V5l-5 4H6a2 2 0 0 0-2 2Z" /><path d="M17 9a4 4 0 0 1 0 6" />
            @break
        @case('building_management')
            <path d="M4 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M2 21h20M8 7h2M8 11h2M8 15h2M14 7h2M14 11h2M14 15h2M11 21v-3h4v3" />
            @break
        @default
            <rect x="3" y="3" width="18" height="18" rx="3" /><path d="M8 12h8M12 8v8" />
    @endswitch
</svg>
