@props(['siteSetting' => null])

<a class="brand" href="{{ route('home') }}" aria-label="{{ $siteSetting?->displayName() ?: 'Sigevetec' }} — início">
    @if ($siteSetting?->logo_path)
        <img class="brand-image" src="{{ asset('storage/'.$siteSetting->logo_path) }}" alt="{{ $siteSetting->displayName() }}">
    @else
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 40 40" role="presentation" focusable="false">
                <path d="M14 11 5.5 20 14 29M26 11l8.5 9L26 29M23 7.5l-6 25" />
            </svg>
        </span>
        <span class="brand-name">{{ $siteSetting?->displayName() ?: 'Sigeve' }}<span>TEC</span></span>
    @endif
</a>