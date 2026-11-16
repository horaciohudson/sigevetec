<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    /**
     * Show the page about the company.
     */
    public function __invoke(): Response
    {
        return Inertia::render('public/About', [
            'stats' => [
                'projects' => Project::query()->count(),
                'clients' => Project::query()->distinct()->count('client'),
                'years' => (int) now()->year - 2014,
                'satisfaction' => 98,
            ],
            'timeline' => [
                ['year' => '2014', 'title' => 'O primeiro cliente', 'description' => 'Nascemos como um estúdio de dois desenvolvedores criando um sistema de gestão para uma distribuidora local.'],
                ['year' => '2017', 'title' => 'Especialização em desktop', 'description' => 'Passamos a atender indústrias e transportadoras com sistemas desktop conectados à nuvem.'],
                ['year' => '2020', 'title' => 'Chegada dos SaaS', 'description' => 'Começamos a construir produtos próprios e plataformas para clientes com receita recorrente.'],
                ['year' => '2024', 'title' => 'Times dedicados', 'description' => 'Estruturamos squads por produto, com design, desenvolvimento e suporte acompanhando cada cliente de perto.'],
            ],
        ]);
    }
}
