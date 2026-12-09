@props(['name', 'class' => ''])

<svg {{ $attributes->class(['ts-user-icon', $class]) }} viewBox="0 0 24 24" fill="none" aria-hidden="true">
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
            @break
        @case('assignments')
            <rect x="5" y="5" width="14" height="16" rx="2" />
            <path d="M9 5V3H15V5M9 10H15M9 14H15M9 18H13" />
            @break
        @case('wallet')
            <path d="M4 7V5A2 2 0 0 1 6 3H19V7M4 7H20V21H4V7Z" />
            <path d="M20 12H15V16H20M17 14H18" />
            @break
        @case('maintenance')
            <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17a2.1 2.1 0 0 0 3 3l5.3-5.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.8-2.8 2.3-2.7Z" />
            @break
        @case('profile')
            <circle cx="12" cy="12" r="10" />
            <circle cx="12" cy="9" r="3" />
            <path d="M5.5 19C6 15 8 14 12 14S18 15 18.5 19" />
            @break
        @case('bell')
            <path d="M5 17H19L17 14V9A5 5 0 0 0 7 9V14L5 17ZM10 20H14M12 2V4" />
            @break
        @case('logout')
            <path d="M10 4H4V20H10M9 12H21M17 8L21 12L17 16" />
            @break
        @case('arrow')
            <path d="M5 12H19M13 6L19 12L13 18" />
            @break
        @case('chevron')
            <path d="M9 5L16 12L9 19" />
            @break
        @case('check')
            <path d="M4 12L9 17L20 6" />
            @break
        @case('search')
            <circle cx="10" cy="10" r="6" />
            <path d="M15 15L21 21" />
            @break
        @case('menu')
            <path d="M4 6H20M4 12H20M4 18H20" />
            @break
        @case('close')
            <path d="M5 5L19 19M19 5L5 19" />
            @break
        @case('download')
            <path d="M12 3V15M7 10L12 15L17 10M4 17V21H20V17" />
            @break
    @endswitch
</svg>
