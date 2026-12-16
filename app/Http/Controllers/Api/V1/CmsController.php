<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CmsArticle;
use App\Models\CmsCampaign;
use App\Models\CmsMenu;
use App\Models\CmsPage;
use App\Models\Outlet;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\JsonResponse;

class CmsController extends Controller
{
    public function __construct(private readonly CmsContentService $cms)
    {
    }

    public function landing(): JsonResponse
    {
        $payload = $this->cms->landingPayload();

        return response()->json([
            'data' => [
                'settings' => $payload['settings'],
                'features' => $payload['features']->map(fn ($f) => [
                    'id' => $f->id, 'icon' => $f->icon, 'title' => $f->title, 'description' => $f->description,
                ])->values(),
                'testimonials' => $payload['testimonials']->map(fn ($t) => [
                    'id' => $t->id, 'name' => $t->name, 'role' => $t->role, 'quote' => $t->quote, 'rating' => $t->rating,
                ])->values(),
                'faqs' => $payload['faqs']->map(fn ($f) => [
                    'id' => $f->id, 'question' => $f->question, 'answer' => $f->answer,
                ])->values(),
                'campaigns' => $payload['campaigns']->map(fn ($c) => [
                    'id' => $c->id, 'title' => $c->title, 'slug' => $c->slug, 'subtitle' => $c->subtitle, 'image' => $c->image,
                    'url' => route('campaigns.show', $c->slug),
                ])->values(),
                'branches' => $payload['branches']->map(fn ($o) => [
                    'id' => $o->id, 'name' => $o->name, 'slug' => $o->slug, 'address' => $o->address,
                    'phone' => $o->phone, 'opening_hours' => $o->opening_hours, 'url' => route('branches.show', $o->slug),
                ])->values(),
                'latest_articles' => $payload['latestArticles']->map(fn ($a) => $this->articleSummary($a))->values(),
            ],
        ]);
    }

    public function articles(): JsonResponse
    {
        $articles = CmsArticle::published()->with('category')->latest('published_at')->paginate(12);

        return response()->json([
            'data' => collect($articles->items())->map(fn ($a) => $this->articleSummary($a))->values(),
            'meta' => [
                'current_page' => $articles->currentPage(),
                'last_page' => $articles->lastPage(),
                'total' => $articles->total(),
            ],
        ]);
    }

    public function article(string $slug): JsonResponse
    {
        $article = CmsArticle::published()->with('category')->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => array_merge($this->articleSummary($article), [
            'content' => $article->content,
            'seo_title' => $article->seo_title,
            'seo_description' => $article->seo_description,
        ])]);
    }

    public function page(string $slug): JsonResponse
    {
        $page = CmsPage::published()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => [
            'id' => $page->id, 'title' => $page->title, 'slug' => $page->slug, 'excerpt' => $page->excerpt,
            'content' => $page->content, 'seo_title' => $page->seo_title, 'seo_description' => $page->seo_description,
            'published_at' => $page->published_at?->toIso8601String(),
        ]]);
    }

    public function campaign(string $slug): JsonResponse
    {
        $campaign = CmsCampaign::active()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => [
            'id' => $campaign->id, 'title' => $campaign->title, 'slug' => $campaign->slug, 'subtitle' => $campaign->subtitle,
            'content' => $campaign->content, 'image' => $campaign->image, 'cta_label' => $campaign->cta_label,
            'cta_url' => $campaign->cta_url, 'starts_at' => $campaign->starts_at?->toIso8601String(),
            'ends_at' => $campaign->ends_at?->toIso8601String(), 'url' => route('campaigns.show', $campaign->slug),
        ]]);
    }

    public function branch(string $slug): JsonResponse
    {
        $outlet = Outlet::where('active', true)->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => [
            'id' => $outlet->id, 'name' => $outlet->name, 'slug' => $outlet->slug, 'code' => $outlet->code,
            'address' => $outlet->address, 'phone' => $outlet->phone, 'description' => $outlet->description,
            'opening_hours' => $outlet->opening_hours, 'map_url' => $outlet->map_url, 'image' => $outlet->image,
            'url' => route('branches.show', $outlet->slug),
        ]]);
    }

    public function menus(): JsonResponse
    {
        $menus = CmsMenu::with('activeItems')->get()->mapWithKeys(fn ($m) => [
            $m->location => $m->activeItems->map(fn ($i) => ['label' => $i->label, 'url' => $i->url, 'target' => $i->target])->values(),
        ]);

        return response()->json(['data' => $menus]);
    }

    private function articleSummary(CmsArticle $article): array
    {
        return [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'cover' => $article->cover,
            'category' => $article->category ? ['id' => $article->category->id, 'name' => $article->category->name, 'slug' => $article->category->slug] : null,
            'published_at' => $article->published_at?->toIso8601String(),
            'url' => route('articles.show', $article->slug),
        ];
    }
}
