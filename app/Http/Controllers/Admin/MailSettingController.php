<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMailSettingRequest;
use App\Models\MailSetting;
use App\Services\DynamicMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MailSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('manageMailSettings');

        $setting = MailSetting::query()->first();

        return Inertia::render('admin/Mail/Index', [
            'setting' => $setting ? [
                'host' => $setting->host,
                'port' => $setting->port,
                'username' => $setting->username,
                'from_address' => $setting->from_address,
                'from_name' => $setting->from_name,
                'enabled' => $setting->enabled,
                'authentication_enabled' => $setting->authentication_enabled,
                'starttls' => $setting->starttls,
                'ssl' => $setting->ssl,
                'has_password' => filled($setting->password),
            ] : null,
        ]);
    }

    public function update(UpdateMailSettingRequest $request): RedirectResponse
    {
        Gate::authorize('manageMailSettings');

        $setting = MailSetting::query()->firstOrNew();
        $data = $request->safe()->except(['password', 'clear_password']);

        if ($request->boolean('clear_password')) {
            $data['password'] = null;
        } elseif ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        $setting->fill($data)->save();

        return to_route('admin.mail.edit')->with('status', 'Configuração de e-mail salva com sucesso.');
    }

    public function testConnection(UpdateMailSettingRequest $request, DynamicMailService $mail): RedirectResponse
    {
        Gate::authorize('manageMailSettings');
        $setting = MailSetting::query()->first() ?? new MailSetting;
        $data = $request->safe()->except(['password', 'clear_password']);

        if ($request->boolean('clear_password')) {
            $data['password'] = null;
        } elseif ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        $setting->fill($data);

        try {
            $mail->testConnection($setting);
        } catch (Throwable $exception) {
            report($exception);

            return to_route('admin.mail.edit')->withErrors([
                'connection' => 'Não foi possível conectar ao servidor SMTP. Verifique host, porta, segurança e credenciais.',
            ]);
        }

        return to_route('admin.mail.edit')->with('status', 'Conexão SMTP estabelecida com sucesso.');
    }

    public function sendTest(Request $request, DynamicMailService $mail): RedirectResponse
    {
        Gate::authorize('manageMailSettings');
        $data = $request->validate(['recipient' => ['required', 'email', 'max:255']]);
        $setting = MailSetting::query()->firstOrFail();

        try {
            $mail->mailer($setting)->raw('Este é um e-mail de teste do SIGEVETEC.', function ($message) use ($data, $setting): void {
                $message->to($data['recipient'])
                    ->from($setting->from_address, $setting->from_name)
                    ->subject('Teste de configuração SMTP');
            });
        } catch (Throwable $exception) {
            report($exception);

            return to_route('admin.mail.edit')
                ->with('mail_test', [
                    'type' => 'error',
                    'message' => 'Não foi possível enviar o e-mail de teste. Verifique a conexão, autenticação e o destinatário.',
                ])
                ->withErrors([
                    'recipient' => 'Não foi possível enviar o e-mail de teste. Verifique a conexão, autenticação e o destinatário.',
                ]);
        }

        return to_route('admin.mail.edit')->with('mail_test', [
            'type' => 'success',
            'message' => 'E-mail de teste enviado com sucesso.',
        ]);
    }
}
