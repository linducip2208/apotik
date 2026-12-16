<?php

namespace App\Http\Controllers;

use App\Models\CmsArticle;
use App\Models\CmsCategory;
use App\Models\CmsFaq;
use App\Models\CmsFeature;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\CmsTestimonial;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CmsAdminController extends Controller
{
    public function __construct(private readonly CmsContentService $cms)
    {
    }

    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses ke fitur CMS.');
    }

    public function dashboard()
    {
        $this->need('view-website');

        return view('app.cms.dashboard', [
            'counts' => [
                'features' => CmsFeature::count(),
                'testimonials' => CmsTestimonial::count(),
                'faqs' => CmsFaq::count(),
                'articles' => CmsArticle::count(),
                'published_articles' => CmsArticle::published()->count(),
                'pages' => CmsPage::count(),
                'categories' => CmsCategory::count(),
            ],
            'recentArticles' => CmsArticle::with('category')->latest('updated_at')->limit(5)->get(),
            'recentPages' => CmsPage::latest('updated_at')->limit(5)->get(),
        ]);
    }

    // ── Landing settings ────────────────────────────────────────────

    public function landing()
    {
        $this->need('view-website');

        return view('app.cms.landing', [
            'settings' => $this->cms->settings(),
        ]);
    }

    public function landingUpdate(Request $request)
    {
        $this->need('edit-website');

        $rules = [];
        foreach (array_keys(CmsContentService::DEFAULT_SETTINGS) as $key) {
            $max = in_array($key, ['meta_description', 'footer_description', 'hero_subtitle', 'cta_subtitle', 'workflow_subtitle', 'features_subtitle', 'testimonials_subtitle', 'articles_subtitle', 'faq_subtitle'], true) ? 1000 : 255;
            $rules[$key] = ['sometimes', 'nullable', 'string', 'max:'.$max];
            if ($key === 'meta_title') {
                $rules[$key] = ['sometimes', 'nullable', 'string', 'max:200'];
            }
            if ($key === 'contact_email') {
                $rules[$key] = ['sometimes', 'nullable', 'email', 'max:200'];
            }
        }

        $data = $request->validate($rules);

        foreach ($data as $key => $value) {
            if (! array_key_exists($key, CmsContentService::DEFAULT_SETTINGS)) {
                continue;
            }
            CmsSetting::put($key, $value ?? '', 'landing');
        }

        return redirect('/app/cms/landing')->with('success', 'Konten landing page berhasil disimpan.');
    }

    // ── Fitur landing ───────────────────────────────────────────────

    public function features(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.features', [
            'rows' => CmsFeature::orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $request->filled('edit') ? CmsFeature::findOrFail($request->integer('edit')) : null,
            'iconOptions' => CmsContentService::FEATURE_ICONS,
        ]);
    }

    public function featureStore(Request $request)
    {
        $this->need('create-website');

        $data = $this->validateFeature($request);
        $data['is_active'] = $request->boolean('is_active', true);

        CmsFeature::create($data);

        return redirect('/app/cms/features')->with('success', 'Fitur ditambahkan.');
    }

    public function featureUpdate(Request $request, CmsFeature $feature)
    {
        $this->need('edit-website');

        $data = $this->validateFeature($request);
        $data['is_active'] = $request->boolean('is_active');

        $feature->update($data);

        return redirect('/app/cms/features')->with('success', 'Fitur disimpan.');
    }

    public function featureDestroy(CmsFeature $feature)
    {
        $this->need('delete-website');

        $feature->delete();

        return redirect('/app/cms/features')->with('success', 'Fitur dihapus.');
    }

    private function validateFeature(Request $request): array
    {
        return $request->validate([
            'icon' => ['required', 'string', Rule::in(array_keys(CmsContentService::FEATURE_ICONS))],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]) + ['sort_order' => (int) $request->input('sort_order', 0)];
    }

    // ── Testimoni ───────────────────────────────────────────────────

    public function testimonials(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.testimonials', [
            'rows' => CmsTestimonial::orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $request->filled('edit') ? CmsTestimonial::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function testimonialStore(Request $request)
    {
        $this->need('create-website');

        $data = $this->validateTestimonial($request);
        $data['is_active'] = $request->boolean('is_active', true);

        CmsTestimonial::create($data);

        return redirect('/app/cms/testimonials')->with('success', 'Testimoni ditambahkan.');
    }

    public function testimonialUpdate(Request $request, CmsTestimonial $testimonial)
    {
        $this->need('edit-website');

        $data = $this->validateTestimonial($request);
        $data['is_active'] = $request->boolean('is_active');

        $testimonial->update($data);

        return redirect('/app/cms/testimonials')->with('success', 'Testimoni disimpan.');
    }

    public function testimonialDestroy(CmsTestimonial $testimonial)
    {
        $this->need('delete-website');

        $testimonial->delete();

        return redirect('/app/cms/testimonials')->with('success', 'Testimoni dihapus.');
    }

    private function validateTestimonial(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:150'],
            'quote' => ['required', 'string', 'max:1000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['rating'] = (int) ($data['rating'] ?? 5);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    // ── FAQ ─────────────────────────────────────────────────────────

    public function faqs(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.faqs', [
            'rows' => CmsFaq::orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $request->filled('edit') ? CmsFaq::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function faqStore(Request $request)
    {
        $this->need('create-website');

        $data = $this->validateFaq($request);
        $data['is_active'] = $request->boolean('is_active', true);

        CmsFaq::create($data);

        return redirect('/app/cms/faqs')->with('success', 'FAQ ditambahkan.');
    }

    public function faqUpdate(Request $request, CmsFaq $faq)
    {
        $this->need('edit-website');

        $data = $this->validateFaq($request);
        $data['is_active'] = $request->boolean('is_active');

        $faq->update($data);

        return redirect('/app/cms/faqs')->with('success', 'FAQ disimpan.');
    }

    public function faqDestroy(CmsFaq $faq)
    {
        $this->need('delete-website');

        $faq->delete();

        return redirect('/app/cms/faqs')->with('success', 'FAQ dihapus.');
    }

    private function validateFaq(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    // ── Kategori artikel ────────────────────────────────────────────

    public function categories(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.categories', [
            'rows' => CmsCategory::withCount('articles')->orderBy('sort_order')->orderBy('name')->get(),
            'editing' => $request->filled('edit') ? CmsCategory::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function categoryStore(Request $request)
    {
        $this->need('create-website');

        $data = $this->validateCategory($request);
        CmsCategory::create($data);

        return redirect('/app/cms/categories')->with('success', 'Kategori artikel ditambahkan.');
    }

    public function categoryUpdate(Request $request, CmsCategory $category)
    {
        $this->need('edit-website');

        $data = $this->validateCategory($request, $category->id);
        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }
        $category->update($data);

        return redirect('/app/cms/categories')->with('success', 'Kategori artikel disimpan.');
    }

    public function categoryDestroy(CmsCategory $category)
    {
        $this->need('delete-website');

        if ($category->articles()->exists()) {
            return back()->withErrors(['category' => 'Kategori masih dipakai artikel; pindahkan artikel terlebih dahulu.']);
        }
        $category->delete();

        return redirect('/app/cms/categories')->with('success', 'Kategori artikel dihapus.');
    }

    private function validateCategory(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:150', Rule::unique('cms_categories', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        return $data;
    }

    // ── Artikel ─────────────────────────────────────────────────────

    public function articles(Request $request)
    {
        $this->need('view-website');

        $query = CmsArticle::with('category')->latest('updated_at');
        if ($request->filled('q')) {
            $needle = trim((string) $request->q);
            $query->where('title', 'like', '%'.$needle.'%');
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->status);
        }

        return view('app.cms.articles', [
            'rows' => $query->paginate(12)->withQueryString(),
            'categories' => CmsCategory::orderBy('name')->get(),
        ]);
    }

    public function articleCreate()
    {
        $this->need('create-website');

        return view('app.cms.articles-form', [
            'article' => new CmsArticle(['status' => 'draft', 'published_at' => now()]),
            'categories' => CmsCategory::orderBy('name')->get(),
        ]);
    }

    public function articleStore(Request $request)
    {
        $this->need('create-website');

        $data = $this->articleData($request);
        $article = CmsArticle::create($data);

        return redirect('/app/cms/articles')->with('success', 'Artikel "'.$article->title.'" berhasil dibuat.');
    }

    public function articleEdit(CmsArticle $article)
    {
        $this->need('view-website');

        return view('app.cms.articles-form', [
            'article' => $article,
            'categories' => CmsCategory::orderBy('name')->get(),
        ]);
    }

    public function articleUpdate(Request $request, CmsArticle $article)
    {
        $this->need('edit-website');

        $data = $this->articleData($request, $article);
        $article->update($data);

        return redirect('/app/cms/articles')->with('success', 'Artikel disimpan.');
    }

    public function articleDestroy(CmsArticle $article)
    {
        $this->need('delete-website');

        $article->delete();

        return redirect('/app/cms/articles')->with('success', 'Artikel dihapus.');
    }

    private function articleData(Request $request, ?CmsArticle $article = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('cms_articles', 'slug')->ignore($article?->id)],
            'category_id' => ['nullable', 'integer', 'exists:cms_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'max:200000'],
            'cover' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['published_at'] = $data['status'] === 'published'
            ? ($data['published_at'] ?? now())
            : null;

        return $data;
    }

    // ── Halaman statis ──────────────────────────────────────────────

    public function pages(Request $request)
    {
        $this->need('view-website');

        $query = CmsPage::latest('updated_at');
        if ($request->filled('q')) {
            $needle = trim((string) $request->q);
            $query->where('title', 'like', '%'.$needle.'%');
        }

        return view('app.cms.pages', [
            'rows' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function pageCreate()
    {
        $this->need('create-website');

        return view('app.cms.pages-form', [
            'page' => new CmsPage(['status' => 'draft', 'published_at' => now()]),
        ]);
    }

    public function pageStore(Request $request)
    {
        $this->need('create-website');

        $page = CmsPage::create($this->pageData($request));

        return redirect('/app/cms/pages')->with('success', 'Halaman "'.$page->title.'" berhasil dibuat.');
    }

    public function pageEdit(CmsPage $page)
    {
        $this->need('view-website');

        return view('app.cms.pages-form', ['page' => $page]);
    }

    public function pageUpdate(Request $request, CmsPage $page)
    {
        $this->need('edit-website');

        $page->update($this->pageData($request, $page));

        return redirect('/app/cms/pages')->with('success', 'Halaman disimpan.');
    }

    public function pageDestroy(CmsPage $page)
    {
        $this->need('delete-website');

        $page->delete();

        return redirect('/app/cms/pages')->with('success', 'Halaman dihapus.');
    }

    private function pageData(Request $request, ?CmsPage $page = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('cms_pages', 'slug')->ignore($page?->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'max:200000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['published_at'] = $data['status'] === 'published'
            ? ($data['published_at'] ?? now())
            : null;

        return $data;
    }
}
