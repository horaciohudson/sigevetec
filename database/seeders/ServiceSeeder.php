<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Seed the services offered by the company.
     */
    public function run(): void
    {
        $services = [
            [
                'title' => 'Sistemas Desktop',
                'slug' => 'sistemas-desktop',
                'tagline' => 'Software robusto para operações que não podem parar.',
                'description' => 'Desenvolvemos aplicativos nativos para Windows e Linux sob medida para o seu processo. Do controle de estoque ao faturamento, entregamos sistemas rápidos, estáveis e preparados para trabalhar com ou sem internet.',
                'icon' => 'monitor',
                'features' => [
                    'Operação offline com sincronização',
                    'Integração com balanças, leitores e impressoras',
                    'Atualizações automáticas e licenciamento',
                    'Instalador e treinamento da equipe',
                ],
                'starting_price' => 18000,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Sites e Landing Pages',
                'slug' => 'sites-e-landing-pages',
                'tagline' => 'Presença digital rápida, bonita e feita para converter.',
                'description' => 'Criamos sites institucionais, portfólios e landing pages com foco em performance e conversão. Projeto responsivo, otimizado para buscadores e integrado ao seu CRM ou ferramenta de marketing.',
                'icon' => 'globe',
                'features' => [
                    'Design responsivo e acessível',
                    'SEO técnico desde a primeira versão',
                    'Integração com WhatsApp, CRM e analytics',
                    'Painel simples para editar conteúdo',
                ],
                'starting_price' => 4500,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Plataformas SaaS',
                'slug' => 'plataformas-saas',
                'tagline' => 'Do MVP ao produto com milhares de usuários.',
                'description' => 'Construímos produtos SaaS multi-tenant com assinaturas, controle de acesso por perfil e infraestrutura preparada para escalar. Validamos o MVP com usuários reais e evoluímos o produto em ciclos curtos.',
                'icon' => 'cloud',
                'features' => [
                    'Arquitetura multi-tenant',
                    'Cobrança recorrente e gestão de planos',
                    'Observabilidade, métricas e alertas',
                    'Entrega contínua em nuvem',
                ],
                'starting_price' => 30000,
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'APIs e Integrações',
                'slug' => 'apis-e-integracoes',
                'tagline' => 'Seus sistemas conversando de ponta a ponta.',
                'description' => 'Conectamos ERPs, gateways de pagamento, marketplaces e serviços internos por meio de APIs seguras e documentadas. Automatizamos rotinas manuais e eliminamos planilhas paralelas.',
                'icon' => 'workflow',
                'features' => [
                    'APIs REST documentadas',
                    'Webhooks e filas de processamento',
                    'Monitoramento e retentativa automática',
                    'Ambiente de homologação dedicado',
                ],
                'starting_price' => 8000,
                'is_featured' => false,
                'sort_order' => 4,
            ],
            [
                'title' => 'Dashboards e Business Intelligence',
                'slug' => 'dashboards-e-bi',
                'tagline' => 'Decisões guiadas pelos números certos.',
                'description' => 'Transformamos dados dispersos em painéis claros e atualizados em tempo real. Definimos indicadores junto com a sua equipe e entregamos relatórios que realmente apoiam a gestão.',
                'icon' => 'database',
                'features' => [
                    'Indicadores personalizados',
                    'Atualização em tempo real',
                    'Exportação em PDF e planilhas',
                    'Controle de acesso por equipe',
                ],
                'starting_price' => 12000,
                'is_featured' => false,
                'sort_order' => 5,
            ],
            [
                'title' => 'Consultoria em Arquitetura',
                'slug' => 'consultoria-em-arquitetura',
                'tagline' => 'Uma base técnica sólida antes de crescer.',
                'description' => 'Avaliamos o seu produto atual, identificamos riscos e desenhamos um caminho de evolução técnica. Ideal para empresas que precisam escalar, reduzir custos de nuvem ou organizar o time de desenvolvimento.',
                'icon' => 'shield',
                'features' => [
                    'Diagnóstico técnico completo',
                    'Plano de evolução por etapas',
                    'Revisão de segurança e performance',
                    'Mentoria para o time interno',
                ],
                'starting_price' => null,
                'is_featured' => false,
                'sort_order' => 6,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['slug' => $service['slug']],
                $service,
            );
        }
    }
}
