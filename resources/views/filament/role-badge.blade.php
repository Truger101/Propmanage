@php($role = filament()->auth()->user()?->role)

@if ($role)
    @php($theme = $role->theme())
    <span class="fi-user-menu-trigger-text">
        {{ filament()->auth()->user()->name }}
    </span>
    <span style="display:inline-flex;align-items:center;gap:.4rem;padding:.25rem .6rem;border:1px solid {{ $theme['border'] }};border-radius:9999px;background:{{ $theme['background'] }};color:{{ $theme['foreground'] }};font-size:.75rem;font-weight:600">
        <x-filament::icon :icon="$role->icon()" style="width:1rem;height:1rem" />
        {{ $role->label() }}
    </span>
@endif
