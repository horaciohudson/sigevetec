<?php

namespace Database\Seeders;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

class ContactMessageSeeder extends Seeder
{
    /**
     * Seed the admin inbox with a few realistic requests.
     */
    public function run(): void
    {
        if (ContactMessage::query()->exists()) {
            return;
        }

        $messages = [
            [
                'name' => 'Mariana Costa',
                'subject' => 'Sistema de controle de produção',
                'email' => 'mariana.costa@frigorificoideal.com.br',
                'phone' => '(48) 99812-4477',
                'company' => 'Frigorífico Ideal',
                'service_interest' => 'Sistema Desktop',
                'budget' => 'Acima de R$ 30 mil',
                'message' => 'Precisamos substituir um sistema de controle de produção que roda em Delphi e trava com frequência. Temos duas plantas e cerca de 90 usuários. Gostaríamos de entender prazo e como funciona a migração dos dados atuais.',
                'status' => ContactStatus::New,
                'replied_at' => null,
            ],
            [
                'name' => 'Rafael Menezes',
                'subject' => 'Loja virtual com clube de assinatura',
                'email' => 'rafael@vinhosecaminhos.com',
                'phone' => '(51) 99344-1020',
                'company' => 'Vinhos & Caminhos',
                'service_interest' => 'Sites e Landing Pages',
                'budget' => 'R$ 10 mil a R$ 30 mil',
                'message' => 'Queremos lançar uma loja virtual com clube de assinatura de vinhos. Já temos identidade visual pronta e precisamos de integração com nosso estoque e com a transportadora.',
                'status' => ContactStatus::New,
                'replied_at' => null,
            ],
            [
                'name' => 'Paula Andrade',
                'subject' => 'MVP de agendamento online',
                'email' => 'paula.andrade@conectasaude.com',
                'phone' => '(11) 98876-2311',
                'company' => 'Conecta Saúde',
                'service_interest' => 'Plataformas SaaS',
                'budget' => 'Acima de R$ 30 mil',
                'message' => 'Somos uma rede de clínicas populares e queremos validar um MVP de agendamento online. Já temos o fluxo desenhado e precisamos de um parceiro para construir e evoluir o produto.',
                'status' => ContactStatus::Read,
                'replied_at' => null,
            ],
            [
                'name' => 'Eduardo Lima',
                'subject' => 'Integração com marketplace',
                'email' => 'eduardo.lima@transportadoralima.com.br',
                'phone' => '(41) 99120-8890',
                'company' => 'Transportadora Lima',
                'service_interest' => 'APIs e Integrações',
                'budget' => 'Até R$ 10 mil',
                'message' => 'Nosso ERP não conversa com o marketplace onde vendemos. Precisamos sincronizar pedidos, estoque e notas fiscais para parar de digitar tudo duas vezes.',
                'status' => ContactStatus::Read,
                'replied_at' => null,
            ],
            [
                'name' => 'Camila Ferreira',
                'subject' => 'Dashboard para gestão escolar',
                'email' => 'camila@colegioatlas.com.br',
                'phone' => '(31) 99765-3344',
                'company' => 'Colégio Atlas',
                'service_interest' => 'Dashboards e Business Intelligence',
                'budget' => 'R$ 10 mil a R$ 30 mil',
                'message' => 'A direção precisa acompanhar evasão, inadimplência e desempenho por turma em um painel único. Hoje esses dados ficam em três sistemas diferentes.',
                'status' => ContactStatus::Replied,
                'replied_at' => now()->subDays(2),
            ],
            [
                'name' => 'Bruno Tavares',
                'subject' => 'Avaliação de arquitetura SaaS',
                'email' => 'bruno@startupfoco.io',
                'phone' => null,
                'company' => 'Foco',
                'service_interest' => 'Consultoria em Arquitetura',
                'budget' => null,
                'message' => 'Temos um SaaS em Laravel que começou a apresentar lentidão com o crescimento. Queremos uma avaliação da arquitetura e um plano para os próximos 12 meses.',
                'status' => ContactStatus::Replied,
                'replied_at' => now()->subDays(6),
            ],
            [
                'name' => 'Juliana Prado',
                'subject' => 'Landing page de campanha',
                'email' => 'juliana.prado@mercadoverde.com.br',
                'phone' => '(62) 99230-6712',
                'company' => 'Mercado Verde',
                'service_interest' => 'Sites e Landing Pages',
                'budget' => 'Até R$ 10 mil',
                'message' => 'Precisamos de uma landing page para a campanha de aniversário da rede. A data de lançamento é em 45 dias.',
                'status' => ContactStatus::Archived,
                'replied_at' => now()->subDays(20),
            ],
        ];

        foreach ($messages as $message) {
            ContactMessage::create($message);
        }
    }
}
