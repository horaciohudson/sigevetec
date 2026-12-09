<?php

namespace App\Services;

use App\Models\SiteSection;
use Illuminate\Support\Facades\DB;

class HomeDemoContentService
{
    /**
     * Install demo sections only when the Home has no institutional sections.
     *
     * @return array{created: bool, count: int}
     */
    public function install(): array
    {
        if (SiteSection::query()->where('page', 'home')->exists()) {
            return ['created' => false, 'count' => 0];
        }

        $sections = self::defaults();

        DB::transaction(function () use ($sections): void {
            foreach ($sections as $section) {
                SiteSection::query()->create($section);
            }
        });

        return ['created' => true, 'count' => count($sections)];
    }

    /**
     * Restore only sections currently identified as demo content.
     *
     * @return array{restored: int}
     */
    public function restore(): array
    {
        $defaults = collect(self::defaults())->keyBy('key');
        $restored = 0;

        DB::transaction(function () use ($defaults, &$restored): void {
            SiteSection::query()
                ->where('page', 'home')
                ->get()
                ->each(function (SiteSection $section) use ($defaults, &$restored): void {
                    if (! $this->isDemoSection($section) || ! $defaults->has($section->key)) {
                        return;
                    }

                    $default = $defaults->get($section->key);
                    $section->update([
                        'title' => $default['title'],
                        'subtitle' => $default['subtitle'],
                        'content' => $default['content'],
                        'image_path' => null,
                        'image_alt' => $default['image_alt'] ?? null,
                        'settings' => $default['settings'],
                        'sort_order' => $default['sort_order'],
                        'is_enabled' => true,
                    ]);
                    $restored++;
                });
        });

        return ['restored' => $restored];
    }

    private function isDemoSection(SiteSection $section): bool
    {
        $settings = $section->getAttribute('settings');

        return is_array($settings) && ($settings['is_demo'] ?? false) === true;
    }

    /** @return array<int, array<string, mixed>> */
    public static function defaults(): array
    {
        $demo = ['is_demo' => true, 'demo_label' => 'Conteúdo demonstrativo'];

        return [
            [
                'page' => 'home', 'key' => 'hero', 'title' => 'Tecnologia para operações que precisam evoluir.',
                'subtitle' => 'Conteúdo demonstrativo · Hero', 'content' => 'Uma apresentação inicial editável pelo painel administrativo.',
                'image_alt' => 'Ilustração demonstrativa de uma operação digital', 'settings' => [...$demo, 'primary_button_label' => 'Começar uma conversa', 'primary_button_url' => '/contato', 'secondary_button_label' => 'Ver projetos', 'secondary_button_url' => '/projetos'], 'sort_order' => 1, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'services', 'title' => 'Soluções para cada etapa da operação.',
                'subtitle' => 'Conteúdo demonstrativo · Serviços', 'content' => 'Substitua esta apresentação pelos serviços reais da empresa.',
                'settings' => [...$demo, 'items' => [['title' => 'Sistemas sob medida', 'description' => 'Produtos digitais desenhados para processos específicos.', 'icon' => '✦', 'is_visible' => true, 'sort_order' => 1], ['title' => 'Integrações', 'description' => 'Conexões que reduzem tarefas manuais e retrabalho.', 'icon' => '↗', 'is_visible' => true, 'sort_order' => 2]]], 'sort_order' => 2, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'products', 'title' => 'Produtos que organizam o próximo passo.',
                'subtitle' => 'Conteúdo demonstrativo · Produtos', 'content' => 'Produtos reais publicados aparecerão aqui quando forem selecionados.',
                'settings' => [...$demo, 'items' => [['title' => 'Produto demonstrativo', 'description' => 'Exemplo de apresentação para substituir por um produto real.', 'button_label' => 'Conhecer solução', 'button_url' => '/contato', 'is_visible' => true, 'sort_order' => 1]]], 'sort_order' => 3, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'projects', 'title' => 'Experiências construídas com clareza.',
                'subtitle' => 'Conteúdo demonstrativo · Projetos', 'content' => 'Projetos cadastrados serão exibidos sem criar registros fictícios.',
                'settings' => [...$demo, 'items' => [['title' => 'Projeto demonstrativo', 'description' => 'Exemplo visual de um case para substituir por um projeto real.', 'is_visible' => true, 'sort_order' => 1]]], 'sort_order' => 4, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'specialties', 'title' => 'Especialidades para transformar processos.',
                'subtitle' => 'Conteúdo demonstrativo · Especialidades', 'content' => 'Edite tecnologias e áreas de atuação conforme a empresa.',
                'settings' => [...$demo, 'items' => [['title' => 'Arquitetura de software', 'description' => 'Estruturas preparadas para crescer com segurança.', 'icon' => '◇', 'is_visible' => true, 'sort_order' => 1], ['title' => 'Experiência digital', 'description' => 'Interfaces claras para pessoas e operações.', 'icon' => '◎', 'is_visible' => true, 'sort_order' => 2]]], 'sort_order' => 5, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'process', 'title' => 'Um processo transparente do início ao próximo ciclo.',
                'subtitle' => 'Conteúdo demonstrativo · Processo', 'content' => 'Cadastre as etapas reais de atendimento e desenvolvimento.',
                'settings' => [...$demo, 'items' => [['number' => '01', 'title' => 'Diagnóstico', 'description' => 'Entendemos o contexto antes de propor a solução.', 'is_visible' => true, 'sort_order' => 1], ['number' => '02', 'title' => 'Construção', 'description' => 'Entregamos em ciclos curtos e acompanháveis.', 'is_visible' => true, 'sort_order' => 2], ['number' => '03', 'title' => 'Evolução', 'description' => 'Seguimos próximos depois do lançamento.', 'is_visible' => true, 'sort_order' => 3]]], 'sort_order' => 6, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'indicators', 'title' => 'Clareza para decidir o próximo passo.',
                'subtitle' => 'Conteúdo demonstrativo · Indicadores', 'content' => 'Use somente indicadores reais e comprováveis nesta seção.',
                'settings' => [...$demo, 'items' => [['title' => 'Conteúdo editável', 'value' => 'Demo', 'description' => 'Substitua por um dado verificável.', 'is_visible' => true, 'sort_order' => 1]]], 'sort_order' => 7, 'is_enabled' => true,
            ],
            [
                'page' => 'home', 'key' => 'calls', 'title' => 'Tem um desafio para organizar?',
                'subtitle' => 'Conteúdo demonstrativo · Chamada comercial', 'content' => 'Configure uma chamada comercial real para sua empresa.',
                'settings' => [...$demo, 'items' => [['title' => 'Vamos conversar', 'text' => 'Conte o que precisa e descubra os próximos passos.', 'button_label' => 'Falar com a equipe', 'button_url' => '/contato', 'is_visible' => true, 'sort_order' => 1]]], 'sort_order' => 8, 'is_enabled' => true,
            ],
        ];
    }
}
