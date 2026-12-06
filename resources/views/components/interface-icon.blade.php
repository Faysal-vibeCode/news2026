@props(['name'])
<svg {{ $attributes->merge(['class' => 'interface-icon']) }} width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($name)
    @case('facebook') <path d="M14 21v-8h3l.6-4H14V7c0-1 .4-2 2-2h2V2h-3c-3 0-5 2-5 5v2H7v4h3v8z"/> @break
    @case('instagram') <rect x="2.5" y="2.5" width="19" height="19" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.7 6.4h.01"/> @break
    @case('x') <path d="M4 4h4l12 16h-4L4 4ZM20 4l-7 8m-2 2-7 6"/> @break
    @case('youtube') <rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9 5 3-5 3z"/> @break
    @case('linkedin') <rect x="2.5" y="9" width="3.5" height="12" rx=".5"/><circle cx="4.25" cy="4.3" r="1.85"/><path d="M10 21V9h3.2v1.6a4.2 4.2 0 0 1 7.8 2.2V21h-3.5v-7a2 2 0 0 0-4 0v7Z"/> @break
    @case('telegram') <path d="M21 3 3.4 9.9a.9.9 0 0 0 0 1.7l4.3 1.5 2.2 5.8 3.3-3 4.4 3a1 1 0 0 0 1.5-.6l3-14A1 1 0 0 0 21 3Z"/><path d="m7.7 13.1 9-5.8-6 7.4-.8 4.2"/> @break
    @case('github') <path d="M9 21v-3.5c-2.5.8-3.6-.5-4.4-2M15 21v-3.2c0-1-.3-1.5-.7-1.8 3.1-.4 4.7-2 4.7-4.9 0-1.4-.4-2.4-1.1-3.2.2-1.1.1-2.4-.4-3.5-1.1 0-2.2.6-3 1.2a12.5 12.5 0 0 0-5 0c-.8-.6-1.9-1.2-3-1.2-.5 1.1-.6 2.4-.4 3.5C5.4 8.7 5 9.7 5 11.1c0 2.9 1.6 4.5 4.7 4.9-.4.3-.7.9-.7 1.8"/> @break
    @case('pinterest') <circle cx="12" cy="12" r="9"/><path d="m9 20 2.4-10c.4-1.4 2.5-1.4 2.5.4 0 1-.8 2.8-.8 3.5 0 .8.6 1.1 1.3 1.1 1.6 0 2.6-2.1 2.6-4 0-2.4-1.7-4-4.5-4-3 0-5 2.1-5 4.6 0 1.1.4 2 1 2.6"/> @break
    @case('threads') <path d="M19.5 8A7 7 0 0 0 13 4C7.4 4 4 7.4 4 12s3 8 8 8c4 0 7-2.1 7-5.1 0-2.6-2.5-4-5.1-4-2.3 0-3.9 1-3.9 2.6 0 1.3 1 2.2 2.4 2.2 2 0 3.1-2 3.1-4.2 0-2.5-1.1-4-3.4-4-1.2 0-2.4.5-3.1 1.5"/> @break
    @case('tiktok') <path d="M14 3v12a4 4 0 1 1-4-4m4-8h2c.4 2.6 2 4.4 5 4.8V10c-2 0-3.6-.7-5-1.8V15a6 6 0 1 1-6-6"/> @break
    @case('bluesky') <path d="M12 11C9 7 3 3 3 7v4c0 2 2 3 5 3-5 1-3 5 0 5 2 0 3-2 4-4 1 2 2 4 4 4 3 0 5-4 0-5 3 0 5-1 5-3V7c0-4-6 0-9 4Z"/> @break
    @case('reddit') <path d="m13 8 1-4 4 1M6 10a2 2 0 1 0-2 3m14-3a2 2 0 1 1 2 3m-15 1c0-3 3-5 7-5s7 2 7 5-3 5-7 5-7-2-7-5Zm5 2c1 1 3 1 4 0"/><circle cx="19" cy="5" r="1"/><path d="M9 13h.01m6-.01h.01"/> @break
    @case('discord') <path d="M8 7 7 5 4 6c-1.5 2.5-2 5.5-2 9l4 3 2-2m8-9 1-2 3 1c1.5 2.5 2 5.5 2 9l-4 3-2-2m-8-9c2.5-.6 5.5-.6 8 0M7 15c3 1.3 7 1.3 10 0"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/> @break
    @case('whatsapp') <path d="M5 17 3 21l4.5-1.2A8.6 8.6 0 1 0 5 17Z"/><path d="M8.5 8.5c0 3.3 3.7 7 7 7l1-1.5-2.4-1.4-.9.9a8 8 0 0 1-2.8-2.8l.9-.9L10 7.5l-1.5 1Z"/> @break
    @case('rss') <path d="M4 4a16 16 0 0 1 16 16M4 10a10 10 0 0 1 10 10"/><circle cx="5" cy="19" r="1.4" fill="currentColor" stroke="none"/> @break
    @case('sparkles') <path d="M10 3c1 5 3 7 8 8-5 1-7 3-8 8-1-5-3-7-8-8 5-1 7-3 8-8Z"/><path d="M19 2v6m-3-3h6"/> @break
    @case('rewrite') <path d="m4 17 11-11 4 4L8 21H4zM12 9l4 4M5 4v4M3 6h4M19 15v5m-2.5-2.5h5"/> @break
    @case('translate') <path d="M3 5h12M9 2v3m3 0c-1 5-4 8-9 10m3-7c1 3 3 5 6 6m1 7 4-10 4 10m-6.5-3h5"/> @break
    @case('shield') <path d="M12 2c2 2 4.5 3.2 8 4v5c0 5-2.8 8.3-8 11-5.2-2.7-8-6-8-11V6c3.5-.8 6-2 8-4Z"/><path d="m8.5 12 2.2 2.4 4.8-5"/> @break
    @case('key') <path d="M14 11a5 5 0 1 0-3.2-9l-8 8V14h4v-2h2v-2h2l1 1"/><circle cx="16" cy="6" r="1"/> @break
    @case('server') <rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/> @break
    @case('image') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="m3 17 6-6 4 4 3-3 5 5"/><circle cx="8" cy="9" r=".7"/> @break
    @case('image-ai') <path d="M11 4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-7M3 17l5-5 4 4 4-4 4 4m-2-14c.4 2 1.4 3 3.6 3.5-2.2.5-3.2 1.5-3.6 3.5-.5-2-1.5-3-3.5-3.5C16.5 5 17.5 4 18 2Z"/> @break
    @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/> @break
    @case('copy') <path d="M15 6V4a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h2"/><rect x="8" y="8" width="13" height="13" rx="2"/><path d="m11 15 2.2 2.2 4-4"/> @break
    @case('bold') <path d="M6 4h6a4 4 0 1 1 0 8H6m0 0h7a4 4 0 1 1 0 8H6z"/> @break
    @case('italic') <path d="M10 4h8M6 20h8m.3-16-4.6 16"/> @break
    @case('underline') <path d="M6 4v7a6 6 0 0 0 12 0V4M4 21h16"/> @break
    @case('heading') <path d="M6 4v16M18 4v16M6 12h12"/> @break
    @case('bullets') <path d="M9 6h12M9 12h12M9 18h12M3 6h.01M3 12h.01M3 18h.01"/> @break
    @case('numbers') <path d="M9 6h12M9 12h12M9 18h12M3 5l1-1v6m-1 4c3-2 4 1 1 4l-1 1h4"/> @break
    @case('link') <path d="m10 14 4-4m-6 7-1 1a3.5 3.5 0 0 1-5-5l5-5a3.5 3.5 0 0 1 5 0m4-1 1-1a3.5 3.5 0 0 1 5 5l-5 5a3.5 3.5 0 0 1-5 0"/> @break
    @case('undo') <path d="M8 5 3 10l5 5m-5-5h10a6 6 0 0 1 6 6v2"/> @break
    @case('redo') <path d="m16 5 5 5-5 5m5-5H11a6 6 0 0 0-6 6v2"/> @break
@endswitch
</svg>
