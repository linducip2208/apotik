<?php

namespace App\Http\Controllers;

use App\Models\CmsArticle;
use App\Models\CmsCampaign;
use App\Models\CmsCategory;
use App\Models\CmsLead;
use App\Models\CmsPage;
use App\Models\CmsPageView;
use App\Models\Outlet;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\Request;

class PublicCmsController extends Controller
{
    public function __construct(private readonly CmsContentService $cms)
    {
    }

    public function index()
    {
        $this->track(request());

        return view('landing.index', $this->cms->landingPayload());
    }

    public function articles(Request $request)
    {
        $this->track($request);
        $query = CmsArticle::published()->with('category')->latest('published_at');

        if ($request->filled('q')) {
            $needle = trim((string) $request->q);
            $query->where(function ($q) use ($needle) {
                $q->where('title', 'like', '%'.$needle.'%')
                    ->orWhere('excerpt', 'like', '%'.$needle.'%');
            });
        }

        if ($request->filled('category')) {
            $slug = (string) $request->category;
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        return view('landing.articles', array_merge($this->cms->landingPayload(), [
            'articles' => $query->paginate(9)->withQueryString(),
            'categories' => CmsCategory::withCount(['articles' => fn ($q) => $q->published()])->orderBy('sort_order')->orderBy('name')->get(),
            'q' => (string) $request->q,
            'activeCategory' => (string) $request->category,
        ]));
    }

    public function article(CmsArticle $article)
    {
        abort_unless($article->isVisible(), 404);
        $this->track(request(), ['article_id' => $article->id]);
        $article->load('category');

        return view('landing.article', array_merge($this->cms->landingPayload(), [
            'article' => $article,
            'relatedArticles' => CmsArticle::published()->with('category')
                ->where('id', '!=', $article->id)->latest('published_at')->limit(3)->get(),
        ]));
    }

    public function page(CmsPage $page)
    {
        abort_unless($page->isVisible(), 404);
        $this->track(request(), ['page_id' => $page->id]);

        return view('landing.page', array_merge($this->cms->landingPayload(), ['page' => $page]));
    }

    public function campaign(CmsCampaign $campaign)
    {
        abort_unless($campaign->isLive(), 404);
        $this->track(request(), ['campaign_id' => $campaign->id]);

        return view('landing.campaign', array_merge($this->cms->landingPayload(), [
            'campaign' => $campaign,
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]));
    }

    public function branch(Outlet $outlet)
    {
        abort_unless($outlet->active, 404);
        $this->track(request(), ['outlet_id' => $outlet->id]);

        return view('landing.branch', array_merge($this->cms->landingPayload(), [
            'outlet' => $outlet,
            'branchCampaigns' => CmsCampaign::active()->latest('id')->limit(4)->get(),
            'branchArticles' => CmsArticle::published()->with('category')->latest('published_at')->limit(4)->get(),
        ]));
    }

    public function leadStore(Request $request)
    {
        if ($request->filled('website')) {
            return back()->with('success', 'Pesan terkirim.');
        }

        $data = $request->validate([
            'campaign_id' => ['nullable', 'integer', 'exists:cms_campaigns,id'],
            'outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $data['source'] = ! empty($data['campaign_id']) ? 'campaign' : 'contact';
        $data['status'] = 'new';
        CmsLead::create($data);

        $back = ! empty($data['campaign_id'])
            ? redirect()->route('campaigns.show', CmsCampaign::find($data['campaign_id'])->slug)
            : redirect(url('/').'#kontak');

        return $back->with('success', 'Pesan Anda sudah terkirim. Tim apotek akan menghubungi Anda kembali.');
    }

    public function sitemap()
    {
        return response()
            ->view('landing.sitemap', ['urls' => $this->cms->sitemapUrls()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function feed()
    {
        return response()
            ->view('landing.feed', [
                'settings' => $this->cms->settings(),
                'articles' => CmsArticle::published()->latest('published_at')->limit(20)->get(),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function abClick(Request $request, string $experiment, string $variant)
    {
        abort_unless(in_array($variant, ['a', 'b'], true), 404);
        $exp = \App\Models\CmsExperiment::where('key', $experiment)->firstOrFail();
        abort_unless($exp->isActiveNow(), 404);
        $exp->increment($variant === 'b' ? 'clicks_b' : 'clicks_a');
        $next = (string) $request->query('next', '/');
        if (! str_starts_with($next, '/') || str_starts_with($next, '//')) {
            $next = '/';
        }

        return redirect($next);
    }

    private function track(Request $request, array $meta = []): void
    {
        try {
            CmsPageView::create(array_merge([
                'path' => substr('/'.ltrim($request->path(), '/'), 0, 255),
                'route_name' => $request->route()?->getName(),
                'referrer' => substr((string) $request->headers->get('referer'), 0, 500) ?: null,
            ], $meta));
        } catch (\Throwable $e) {
            // Analytics tidak boleh menggagalkan halaman publik.
        }
    }
}
