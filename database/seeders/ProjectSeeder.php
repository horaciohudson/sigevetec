<?php

namespace Database\Seeders;

use App\Enums\ProjectCategory;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed the company portfolio.
     */
    public function run(): void
    {
        $projects = [
            [
                'title' => 'Gestão de Frota Pro',
                'slug' => 'gestao-de-frota-pro',
                'client' => 'TransLog Brasil',
                'category' => ProjectCategory::Desktop,
                'summary' => 'Sistema desktop para controlar 480 veículos, manutenções e custos por rota em tempo real.',
                'description' => "A TransLog precisava substituir cinco planilhas e um sistema legado que travava todos os dias às 8h. Desenvolvemos um aplicativo desktop que funciona em rede local e sincroniza com a nuvem quando há internet.\n\nO sistema reúne checklist de veículos, ordens de manutenção, abastecimento e cálculo de custo por quilômetro. A operação ganhou previsibilidade e reduziu em 32% o tempo de fechamento mensal.",
                'stack' => ['Electron', '.NET', 'SQL Server', 'Azure'],
                'accent' => 'violet',
                'year' => 2025,
                'url' => null,
                'is_featured' => true,
            ],
            [
                'title' => 'Portal Imobiliário Aurora',
                'slug' => 'portal-imobiliario-aurora',
                'client' => 'Aurora Imóveis',
                'category' => ProjectCategory::Web,
                'summary' => 'Portal de imóveis com busca inteligente, tour virtual e captação automática de leads.',
                'description' => "A Aurora precisava centralizar um catálogo com mais de 1.200 imóveis e reduzir o tempo de resposta aos interessados. Criamos um portal rápido, com filtros por bairro, faixa de preço e características do imóvel.\n\nCada anúncio pode receber tour virtual e os contatos caem direto no CRM da equipe. O portal também gera páginas otimizadas para busca orgânica, o que dobrou os leads qualificados em seis meses.",
                'stack' => ['Laravel', 'Vue', 'PostgreSQL', 'Cloudflare'],
                'accent' => 'cyan',
                'year' => 2025,
                'url' => null,
                'is_featured' => true,
            ],
            [
                'title' => 'Clínica Viva',
                'slug' => 'clinica-viva',
                'client' => 'Rede Clínica Viva',
                'category' => ProjectCategory::Saas,
                'summary' => 'Plataforma SaaS para agendamentos, prontuários digitais e faturamento de convênios.',
                'description' => "Uma rede com 14 unidades precisava de um prontuário único e de uma agenda integrada. Construímos uma plataforma multi-tenant que atende recepção, profissionais e financeiro com perfis de acesso distintos.\n\nA solução inclui lembretes automáticos por WhatsApp, assinatura de prontuários e conciliação de convênios. Hoje são mais de 60 mil atendimentos por mês na plataforma.",
                'stack' => ['Laravel', 'Vue', 'MySQL', 'Redis', 'AWS'],
                'accent' => 'emerald',
                'year' => 2024,
                'url' => null,
                'is_featured' => true,
            ],
            [
                'title' => 'ERP Metalúrgica Vega',
                'slug' => 'erp-metalurgica-vega',
                'client' => 'Metalúrgica Vega',
                'category' => ProjectCategory::Desktop,
                'summary' => 'ERP sob medida para produção, estoque e emissão fiscal em ambiente industrial.',
                'description' => "A Vega controlava a produção em fichas de papel e precisava de rastreabilidade por lote. Entregamos um ERP completo com apontamento de produção, controle de matéria-prima e emissão de notas fiscais.\n\nO sistema opera em rede industrial com impressoras térmicas e coletores de código de barras. O fechamento de produção que levava três dias agora acontece em poucas horas.",
                'stack' => ['C#', 'SQL Server', 'Windows Forms', 'TEF'],
                'accent' => 'violet',
                'year' => 2024,
                'url' => null,
                'is_featured' => true,
            ],
            [
                'title' => 'Raiz & Grão',
                'slug' => 'raiz-e-grao',
                'client' => 'Raiz & Grão Alimentos',
                'category' => ProjectCategory::Web,
                'summary' => 'Loja virtual com assinatura de cafés especiais e logística integrada.',
                'description' => "A marca precisava vender online sem perder a experiência artesanal. Criamos uma loja virtual com clube de assinatura, recomendação de cafés por perfil de sabor e cálculo de frete em tempo real.\n\nIntegramos pagamentos, estoque e transportadoras em um painel único. A operação cresceu 3,4 vezes no primeiro ano após o lançamento.",
                'stack' => ['Laravel', 'Vue', 'Stripe', 'Correios'],
                'accent' => 'cyan',
                'year' => 2023,
                'url' => null,
                'is_featured' => true,
            ],
            [
                'title' => 'Painel Logístico Nexa',
                'slug' => 'painel-logistico-nexa',
                'client' => 'Nexa Logística',
                'category' => ProjectCategory::Saas,
                'summary' => 'Dashboard SaaS de rastreamento de entregas e performance de transportadoras.',
                'description' => "A Nexa gerencia entregas de dezenas de transportadoras em planilhas. Construímos um SaaS que consolida eventos de rastreio, calcula prazos e aponta desvios por rota.\n\nO painel é usado por operadores e clientes finais, com previsão de entrega e alertas automáticos. A empresa reduziu em 41% os chamados de suporte sobre status de pedido.",
                'stack' => ['Laravel', 'Vue', 'PostgreSQL', 'Redis', 'Docker'],
                'accent' => 'emerald',
                'year' => 2025,
                'url' => null,
                'is_featured' => true,
            ],
            [
                'title' => 'Ponto Biométrico',
                'slug' => 'ponto-biometrico',
                'client' => 'Grupo Horizonte',
                'category' => ProjectCategory::Desktop,
                'summary' => 'Controle de ponto com biometria, escala 12x36 e integração com folha de pagamento.',
                'description' => "O grupo tinha quatro unidades com regras de jornada diferentes. Desenvolvemos um sistema de ponto que reconhece a escala de cada equipe e trata automaticamente horas extras e adicionais noturnos.\n\nOs dados são exportados para a folha sem retrabalho e a auditoria fica disponível para o RH. O projeto eliminou cerca de 20 horas mensais de conferência manual.",
                'stack' => ['.NET', 'SQLite', 'Windows', 'Biometria'],
                'accent' => 'violet',
                'year' => 2022,
                'url' => null,
                'is_featured' => false,
            ],
            [
                'title' => 'Site Grupo Horizonte',
                'slug' => 'site-grupo-horizonte',
                'client' => 'Grupo Horizonte',
                'category' => ProjectCategory::Web,
                'summary' => 'Site institucional multilíngue com área de investidores e publicação de resultados.',
                'description' => "O grupo precisava apresentar suas unidades, histórico e resultados trimestrais com a mesma qualidade em português e inglês. Criamos um site institucional com gestão de conteúdo simples e área de investidores.\n\nA publicação de relatórios passou a ser feita pelo próprio time de comunicação, sem depender de desenvolvimento. O site registrou nota 98 no Lighthouse de desempenho.",
                'stack' => ['Laravel', 'Vue', 'Tailwind', 'Cloudflare'],
                'accent' => 'cyan',
                'year' => 2024,
                'url' => null,
                'is_featured' => false,
            ],
            [
                'title' => 'Gestão de Assinaturas Lume',
                'slug' => 'gestao-de-assinaturas-lume',
                'client' => 'Lume Educação',
                'category' => ProjectCategory::Saas,
                'summary' => 'Plataforma SaaS de matrículas recorrentes para escolas de idiomas.',
                'description' => "A Lume gerenciava matrículas e renovações em um sistema que não conversava com o financeiro. Criamos uma plataforma de assinaturas com planos, descontos, inadimplência e portal do aluno.\n\nA cobrança recorrente foi automatizada e a taxa de renovação passou a ser acompanhada em tempo real. A equipe financeira ganhou mais de 30 horas livres por mês.",
                'stack' => ['Laravel', 'Vue', 'MySQL', 'Stripe', 'AWS'],
                'accent' => 'emerald',
                'year' => 2023,
                'url' => null,
                'is_featured' => false,
            ],
        ];

        foreach ($projects as $project) {
            Project::updateOrCreate(
                ['slug' => $project['slug']],
                $project,
            );
        }
    }
}
