<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAboutTimelineItemRequest;
use App\Http\Requests\Admin\StoreAboutValueRequest;
use App\Http\Requests\Admin\StoreContactSectionRequest;
use App\Http\Requests\Admin\StoreHomeSectionRequest;
use App\Http\Requests\Admin\StoreInstitutionalSectionRequest;
use App\Http\Requests\Admin\UpdateAboutTimelineItemRequest;
use App\Http\Requests\Admin\UpdateAboutValueRequest;
use App\Http\Requests\Admin\UpdateContactSectionRequest;
use App\Http\Requests\Admin\UpdateHomeSectionRequest;
use App\Http\Requests\Admin\UpdateInstitutionalSectionRequest;
use App\Models\AboutTimelineItem;
use App\Models\AboutValue;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Services\HomeDemoContentService;
use App\Services\InstitutionalContentService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionalContentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewInstitutionalContent');

        return Inertia::render('admin/InstitutionalContent/Index', [
            'sections' => SiteSection::query()->forPage('about')->ordered()->get()->map(fn (SiteSection $section): array => [
                ...$section->toArray(),
                'image_url' => filled($section->image_path) ? asset('storage/'.$section->image_path) : null,
            ]),
            'timelineItems' => AboutTimelineItem::query()->ordered()->get(),
            'values' => AboutValue::query()->ordered()->get(),
        ]);
    }

    public function home(Request $request): Response
    {
        Gate::authorize('viewInstitutionalContent');

        return Inertia::render('admin/InstitutionalContent/Home', [
            'sections' => $this->sectionProps('home'),
            'services' => Service::query()->ordered()->get(['id', 'title', 'is_featured', 'sort_order']),
            'products' => PortfolioItem::query()->published()->products()->available()->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'sort_order']),
            'projects' => Project::query()->latestDelivered()->get(['id', 'title', 'client', 'year', 'is_featured']),
        ]);
    }

    public function contact(Request $request): Response
    {
        Gate::authorize('viewInstitutionalContent');

        return Inertia::render('admin/InstitutionalContent/Contact', [
            'sections' => $this->sectionProps('contact'),
            'siteSetting' => SiteSetting::current()?->only([
                'email', 'phone', 'whatsapp', 'address', 'city', 'state', 'postal_code', 'business_hours', 'map_url', 'contact_confirmation_message',
            ]),
            'services' => Service::query()->ordered()->pluck('title'),
        ]);
    }

    public function storeContactSection(StoreContactSectionRequest $request, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('createInstitutionalContent');
        $section = SiteSection::query()->create([...$request->safe()->except(['image']), 'page' => 'contact']);

        if ($request->hasFile('image')) {
            $content->updateSection($section, [], $request->file('image'));
        }

        return back()->with('success', 'Seção de Contato criada.');
    }

    public function updateContactSection(UpdateContactSectionRequest $request, SiteSection $siteSection, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        abort_unless($siteSection->page === 'contact', 404);
        $content->updateSection($siteSection, $request->safe()->except(['image', 'remove_image']), $request->file('image'));

        return back()->with('success', 'Seção de Contato atualizada.');
    }

    public function destroyContactSection(SiteSection $siteSection, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('deleteInstitutionalContent');
        abort_unless($siteSection->page === 'contact', 404);
        $content->deleteSectionImage($siteSection);
        $siteSection->delete();

        return back()->with('success', 'Seção de Contato removida.');
    }

    public function storeHomeSection(StoreHomeSectionRequest $request, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('createInstitutionalContent');

        try {
            $section = SiteSection::query()->create([...$request->safe()->except(['image']), 'page' => 'home']);
        } catch (QueryException $exception) {
            if (! $this->isHomeSectionKeyConflict($exception)) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'key' => 'Esta chave já está em uso nesta página. A chave identifica a finalidade da seção (por exemplo: hero, services ou products) e deve ser única dentro da página. Para criar outra seção: informe uma chave diferente. Ajuste a ordem de exibição no campo Ordem, se necessário. Alterar apenas a ordem não permite reutilizar uma chave já cadastrada.',
            ]);
        }

        if ($request->hasFile('image')) {
            $content->updateSection($section, [], $request->file('image'));
        }

        return back()->with('success', 'Seção da Home criada.');
    }

    private function isHomeSectionKeyConflict(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return $exception->getCode() === '23000'
            && (
                str_contains($message, 'site_sections_page_key_unique')
                || (str_contains($message, 'site_sections.page') && str_contains($message, 'site_sections.key'))
            );
    }

    public function updateHomeSection(UpdateHomeSectionRequest $request, SiteSection $siteSection, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        abort_unless($siteSection->page === 'home', 404);
        $content->updateSection($siteSection, $request->safe()->except(['image', 'remove_image']), $request->file('image'));

        return back()->with('success', 'Seção da Home atualizada.');
    }

    public function destroyHomeSection(SiteSection $siteSection, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('deleteInstitutionalContent');
        abort_unless($siteSection->page === 'home', 404);
        $content->deleteSectionImage($siteSection);
        $siteSection->delete();

        return back()->with('success', 'Seção da Home removida.');
    }

    public function restoreHomeDemo(HomeDemoContentService $demo): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        $result = $demo->restore();

        return back()->with('success', "{$result['restored']} seção(ões) Demo da Home restaurada(s).");
    }

    public function storeSection(StoreInstitutionalSectionRequest $request, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('createInstitutionalContent');
        $section = SiteSection::query()->create([...$request->safe()->except(['image']), 'page' => 'about']);

        if ($request->hasFile('image')) {
            $content->updateSection($section, [], $request->file('image'));
        }

        return back()->with('success', 'Seção institucional criada.');
    }

    public function updateSection(UpdateInstitutionalSectionRequest $request, SiteSection $siteSection, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        abort_unless($siteSection->page === 'about', 404);
        $content->updateSection($siteSection, $request->safe()->except(['image', 'remove_image']), $request->file('image'));

        return back()->with('success', 'Seção institucional atualizada.');
    }

    public function destroySectionImage(SiteSection $siteSection, InstitutionalContentService $content): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        abort_unless($siteSection->page === 'about', 404);
        $content->deleteSectionImage($siteSection);

        return back()->with('success', 'Imagem removida.');
    }

    public function storeTimelineItem(StoreAboutTimelineItemRequest $request): RedirectResponse
    {
        Gate::authorize('createInstitutionalContent');
        AboutTimelineItem::query()->create($request->validated());

        return back()->with('success', 'Acontecimento adicionado.');
    }

    public function updateTimelineItem(UpdateAboutTimelineItemRequest $request, AboutTimelineItem $aboutTimelineItem): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        $aboutTimelineItem->update($request->validated());

        return back()->with('success', 'Acontecimento atualizado.');
    }

    public function destroyTimelineItem(AboutTimelineItem $aboutTimelineItem): RedirectResponse
    {
        Gate::authorize('deleteInstitutionalContent');
        $aboutTimelineItem->delete();

        return back()->with('success', 'Acontecimento removido.');
    }

    public function storeValue(StoreAboutValueRequest $request): RedirectResponse
    {
        Gate::authorize('createInstitutionalContent');
        AboutValue::query()->create($request->validated());

        return back()->with('success', 'Valor adicionado.');
    }

    public function updateValue(UpdateAboutValueRequest $request, AboutValue $aboutValue): RedirectResponse
    {
        Gate::authorize('updateInstitutionalContent');
        $aboutValue->update($request->validated());

        return back()->with('success', 'Valor atualizado.');
    }

    public function destroyValue(AboutValue $aboutValue): RedirectResponse
    {
        Gate::authorize('deleteInstitutionalContent');
        $aboutValue->delete();

        return back()->with('success', 'Valor removido.');
    }

    /** @return array<int, array<string, mixed>> */
    private function sectionProps(string $page): array
    {
        return SiteSection::query()
            ->forPage($page)
            ->ordered()
            ->get()
            ->map(fn (SiteSection $section): array => [
                ...$section->toArray(),
                'image_url' => filled($section->image_path) ? asset('storage/'.$section->image_path) : null,
            ])
            ->all();
    }
}
