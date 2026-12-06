@props(['project'])

@php
    $category = $project->category;

    $categoryLabels = [
        'desktop' => 'Sistema Desktop',
        'web' => 'Site',
        'saas' => 'SaaS',
    ];

    $accentClasses = [
        'violet' => 'project-card-violet',
        'cyan' => 'project-card-cyan',
        'emerald' => 'project-card-emerald',
    ];

    $categoryIcons = [
        'desktop' => '▣',
        'web' => '◎',
        'saas' => '☁',
    ];
@endphp

<a class="project-card" href="{{ route('projects.show', $project) }}">
    <div class="project-card-cover {{ $accentClasses[$project->accent] ?? 'project-card-violet' }}">
        <span class="project-card-category">
            {{ $categoryLabels[$category->value] ?? $category->value }}
        </span>
        <strong class="project-card-icon" aria-hidden="true">
            {{ $categoryIcons[$category->value] ?? '◎' }}
        </strong>
    </div>

    <div class="project-card-body">
        <div class="project-card-heading">
            <div>
                <p class="project-card-meta">{{ $project->client }} · {{ $project->year }}</p>
                <h2>{{ $project->title }}</h2>
            </div>
            <span class="project-card-arrow" aria-hidden="true">↗</span>
        </div>

        <p class="project-card-summary">{{ $project->summary }}</p>

        <div class="project-card-stack">
            @foreach ($project->stack ?? [] as $technology)
                <span>{{ $technology }}</span>
            @endforeach
        </div>
    </div>
</a>