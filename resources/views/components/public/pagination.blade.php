@props(['paginator'])

@if ($paginator->hasPages())
    <div class="public-pagination">
        <p>
            Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de
            {{ $paginator->total() }} registros
        </p>

        <nav aria-label="Paginação">
            @foreach ($paginator->onEachSide(1)->linkCollection() as $link)
                @if ($link['url'] === null)
                    <span>{{ $link['label'] }}</span>
                @elseif ($link['active'])
                    <span class="is-active" aria-current="page">{{ $link['label'] }}</span>
                @else
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endif
            @endforeach
        </nav>
    </div>
@endif