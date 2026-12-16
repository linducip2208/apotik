<?php

namespace App\Http\Controllers;

use App\Models\CmsArticle;
use App\Models\CmsCategory;
use App\Models\CmsPage;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\Request;

class PublicCmsController extends Controller
{
    public function __construct(private readonly CmsContentService $cms)
    {
    }

    public function index()
    {
        return view('landing.index', $this->cms->landingPayload());
    }

    public function articles(Request $request)
    {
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

        return view('landing.articles', [
            'settings' => $this->cms->settings(),
            'articles' => $query->paginate(9)->withQueryString(),
            'categories' => CmsCategory::withCount(['articles' => fn ($q) => $q->published()])->orderBy('sort_order')->orderBy('name')->get(),
            'publishedPages' => CmsPage::published()->ordered()->get(['title', 'slug']),
            'q' => (string) $request->q,
            'activeCategory' => (string) $request->category,
        ]);
    }

    public function article(CmsArticle $article)
    {
        abort_unless($article->isVisible(), 404);

        $article->load('category');

        return view('landing.article', [
            'settings' => $this->cms->settings(),
            'article' => $article,
            'relatedArticles' => CmsArticle::published()->with('category')
                ->where('id', '!=', $article->id)->latest('published_at')->limit(3)->get(),
            'publishedPages' => CmsPage::published()->ordered()->get(['title', 'slug']),
        ]);
    }

    public function page(CmsPage $page)
    {
        abort_unless($page->isVisible(), 404);

        return view('landing.page', [
            'settings' => $this->cms->settings(),
            'page' => $page,
            'publishedPages' => CmsPage::published()->ordered()->get(['title', 'slug']),
        ]);
    }
}
