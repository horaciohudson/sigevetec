@php
    $presentation = $sections->get('presentation');
    $commercial = $sections->get('commercial');
    $location = $sections->get('location');
    $formSection = $sections->get('form');
    $calls = $sections->get('calls');
    $budgets = $formSection?->settings['budgets'] ?? [];
    $budgets = is_array($budgets) ? $budgets : [];
    $selectedService = old('service_interest', $selectedService);
@endphp

@extends('layouts.public')

@section('title', $presentation?->title ?: 'Contato — '.($siteSetting?->displayName() ?: 'Sigevetec'))

@section('content')
    <section class="contact-hero">
        <div class="container contact-hero-inner">
            <div class="contact-hero-copy">
                <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $presentation?->subtitle ?: 'Contato' }}</p>
                <h1>{{ $presentation?->title ?: 'Entre em contato.' }}</h1>
                @if ($presentation?->content)<p>{{ $presentation->content }}</p>@endif
                @if ($presentation?->image_path)<img src="{{ asset('storage/'.$presentation->image_path) }}" alt="{{ $presentation->image_alt ?: $presentation->title }}" loading="lazy">@endif
            </div>
            <div class="contact-hero-mark" aria-hidden="true"><span>01</span><strong>{{ $presentation?->settings['mark_title'] ?? 'conversa' }}</strong><small>{{ $presentation?->settings['mark_text'] ?? '' }}</small></div>
        </div>
    </section>

    <section class="contact-content-section">
        <div class="container contact-content-grid">
            <aside class="contact-aside">
                @if ($commercial)
                    <h2>{{ $commercial->title }}</h2>
                    @if ($commercial->content)<p>{{ $commercial->content }}</p>@endif
                    @if ($commercial->settings['benefits'] ?? [])<ul class="contact-reasons">@foreach ($commercial->settings['benefits'] as $benefit)<li><span class="contact-reason-icon" aria-hidden="true">{{ $benefit['icon'] ?? '✓' }}</span><div><strong>{{ $benefit['title'] }}</strong><p>{{ $benefit['description'] ?? '' }}</p></div></li>@endforeach</ul>@endif
                @endif

                <div class="contact-details">
                    @if ($siteSetting?->email)<a href="mailto:{{ $siteSetting->email }}"><span aria-hidden="true">✉</span> {{ $siteSetting->email }}</a>@endif
                    @if ($siteSetting?->phone)<a href="tel:{{ preg_replace('/\D+/', '', $siteSetting->phone) }}"><span aria-hidden="true">⌕</span> {{ $siteSetting->phone }}</a>@endif
                    @if ($siteSetting?->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D+/', '', $siteSetting->whatsapp) }}" target="_blank" rel="noopener noreferrer"><span aria-hidden="true">↗</span> WhatsApp</a>@endif
                    @if ($siteSetting?->contactAddress())<span><span aria-hidden="true">⌖</span> {{ $siteSetting->contactAddress() }}</span>@endif
                    @if ($siteSetting?->business_hours)<span><span aria-hidden="true">◷</span> {{ $siteSetting->business_hours }}</span>@endif
                </div>

                @if ($location?->is_enabled && $siteSetting?->map_url && ($location->settings['show_map'] ?? true))
                    <div class="contact-map"><p>{{ $location->settings['location_text'] ?? $location->title }}</p><a href="{{ $siteSetting->map_url }}" target="_blank" rel="noopener noreferrer">Abrir localização <span aria-hidden="true">↗</span></a></div>
                @endif
            </aside>

            <div class="contact-form-panel">
                @if (session('success'))<div class="contact-success" role="status"><strong>{{ $formSection?->settings['success_title'] ?? 'Mensagem recebida.' }}</strong><span>{{ session('success') }}</span></div>@endif
                <h2>{{ $formSection?->title ?: 'Solicitar conversa' }}</h2>
                @if ($formSection?->content)<p class="contact-form-intro">{{ $formSection->content }}</p>@else<p class="contact-form-intro">Campos com * são obrigatórios.</p>@endif

                <form method="POST" action="{{ route('contact.store') }}" class="contact-form">
                    @csrf
                    <div class="contact-form-grid">
                        <div class="contact-field"><label for="name">{{ $formSection?->settings['name_label'] ?? 'Nome' }} *</label><input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" placeholder="{{ $formSection?->settings['name_placeholder'] ?? 'Seu nome' }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">@error('name')<span class="contact-error">{{ $message }}</span>@enderror</div>
                        <div class="contact-field"><label for="email">{{ $formSection?->settings['email_label'] ?? 'E-mail' }} *</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="{{ $formSection?->settings['email_placeholder'] ?? 'voce@empresa.com.br' }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">@error('email')<span class="contact-error">{{ $message }}</span>@enderror</div>
                        <div class="contact-field"><label for="subject">{{ $formSection?->settings['subject_label'] ?? 'Assunto' }} *</label><input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="180" placeholder="{{ $formSection?->settings['subject_placeholder'] ?? 'Como podemos ajudar?' }}" aria-invalid="{{ $errors->has('subject') ? 'true' : 'false' }}">@error('subject')<span class="contact-error">{{ $message }}</span>@enderror</div>
                        <div class="contact-field"><label for="phone">{{ $formSection?->settings['phone_label'] ?? 'Telefone / WhatsApp' }}</label><input id="phone" name="phone" type="text" value="{{ old('phone') }}" autocomplete="tel" placeholder="(00) 00000-0000" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">@error('phone')<span class="contact-error">{{ $message }}</span>@enderror</div>
                        <div class="contact-field"><label for="company">{{ $formSection?->settings['company_label'] ?? 'Empresa' }}</label><input id="company" name="company" type="text" value="{{ old('company') }}" autocomplete="organization" placeholder="Nome da empresa" aria-invalid="{{ $errors->has('company') ? 'true' : 'false' }}">@error('company')<span class="contact-error">{{ $message }}</span>@enderror</div>
                        @if (($formSection?->settings['show_service'] ?? true))<div class="contact-field"><label for="service_interest">{{ $formSection?->settings['service_label'] ?? 'Serviço de interesse' }}</label><select id="service_interest" name="service_interest" aria-invalid="{{ $errors->has('service_interest') ? 'true' : 'false' }}"><option value="">Selecione uma opção</option>@foreach ($services as $service)<option value="{{ $service }}" @selected($selectedService === $service)>{{ $service }}</option>@endforeach</select>@error('service_interest')<span class="contact-error">{{ $message }}</span>@enderror</div>@endif
                        @if (($formSection?->settings['show_budget'] ?? true))<div class="contact-field"><label for="budget">{{ $formSection?->settings['budget_label'] ?? 'Orçamento previsto' }}</label><select id="budget" name="budget" aria-invalid="{{ $errors->has('budget') ? 'true' : 'false' }}"><option value="">Selecione uma opção</option>@foreach ($budgets as $budget)<option value="{{ $budget }}" @selected(old('budget') === $budget)>{{ $budget }}</option>@endforeach</select>@error('budget')<span class="contact-error">{{ $message }}</span>@enderror</div>@endif
                    </div>
                    <div class="contact-field"><label for="message">{{ $formSection?->settings['message_label'] ?? 'Sobre o projeto' }} *</label><textarea id="message" name="message" rows="6" placeholder="{{ $formSection?->settings['message_placeholder'] ?? 'Descreva o processo, o problema ou a ideia.' }}" aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}">{{ old('message') }}</textarea>@error('message')<span class="contact-error">{{ $message }}</span>@enderror</div>
                    <div class="contact-honeypot" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" type="text" value="{{ old('website') }}" tabindex="-1" autocomplete="off"></div>
                    <div class="contact-submit-row"><button class="button button-primary" type="submit"><span>{{ $formSection?->settings['button_label'] ?? 'Enviar mensagem' }}</span><span class="button-arrow" aria-hidden="true">↗</span></button><p>{{ $formSection?->settings['privacy_text'] ?? 'Seus dados são usados apenas para responder ao contato.' }}</p></div>
                </form>
            </div>
        </div>
    </section>
@endsection