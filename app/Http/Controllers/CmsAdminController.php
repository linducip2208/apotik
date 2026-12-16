<?php

namespace App\Http\Controllers;

use App\Models\CmsArticle;
use App\Models\CmsBanner;
use App\Models\CmsCampaign;
use App\Models\CmsCategory;
use App\Models\CmsExperiment;
use App\Models\CmsFaq;
use App\Models\CmsFeature;
use App\Models\CmsLead;
use App\Models\CmsMedia;
use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use App\Models\CmsPage;
use App\Models\CmsPageView;
use App\Models\CmsRevision;
use App\Models\CmsSetting;
use App\Models\CmsTestimonial;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $article->saveRevision('create');

        return redirect('/app/cms/articles')->with('success', 'Artikel "'.$article->title.'" berhasil dibuat.');
    }

    public function articleEdit(CmsArticle $article)
    {
        $this->need('view-website');

        return view('app.cms.articles-form', [
            'article' => $article,
            'categories' => CmsCategory::orderBy('name')->get(),
            'revisions' => $article->revisions()->limit(12)->get(),
        ]);
    }

    public function articleUpdate(Request $request, CmsArticle $article)
    {
        $this->need('edit-website');

        $article->saveRevision('before_update');
        $data = $this->articleData($request, $article);
        $article->update($data);
        $article->saveRevision('update');

        return redirect('/app/cms/articles')->with('success', 'Artikel disimpan.');
    }

    public function articlePreview(CmsArticle $article)
    {
        $this->need('view-website');
        $article->load('category');

        return view('landing.article', array_merge($this->cms->landingPayload(), [
            'article' => $article,
            'relatedArticles' => collect(),
            'preview' => true,
        ]));
    }

    public function articleSubmit(CmsArticle $article)
    {
        $this->need('edit-website');
        abort_if($article->status === 'published', 422, 'Artikel sudah terbit.');
        $article->update([
            'status' => 'review', 'submitted_at' => now(), 'reviewed_by' => null,
            'reviewed_at' => null, 'review_note' => null, 'published_at' => null,
        ]);
        $article->saveRevision('submitted');

        return back()->with('success', 'Artikel diajukan untuk review.');
    }

    public function articleApprove(Request $request, CmsArticle $article)
    {
        $this->need('approve-website');
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        $article->update([
            'status' => 'published',
            'published_at' => $article->published_at && $article->published_at->isFuture() ? $article->published_at : now(),
            'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null,
        ]);
        $article->saveRevision('approved');

        return back()->with('success', 'Artikel disetujui dan diterbitkan.');
    }

    public function articleReject(Request $request, CmsArticle $article)
    {
        $this->need('approve-website');
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);
        $article->update([
            'status' => 'draft', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(),
            'review_note' => $data['review_note'],
        ]);
        $article->saveRevision('rejected');

        return back()->with('success', 'Artikel dikembalikan ke draft dengan catatan.');
    }

    public function articleRestore(CmsArticle $article, CmsRevision $revision)
    {
        $this->need('edit-website');
        abort_unless($revision->revisionable_type === CmsArticle::class && (int) $revision->revisionable_id === (int) $article->id, 404);
        $article->saveRevision('before_restore');
        $payload = array_intersect_key($revision->payloadArray(), array_flip($article->getFillable()));
        $article->update($payload);
        $article->saveRevision('restore');
        $article->refresh();

        return redirect('/app/cms/articles/'.$article->slug.'/edit')->with('success', 'Artikel dipulihkan dari revisi.');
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
            'cover_file' => ['nullable', 'image', 'max:5120'],
            'status' => ['required', Rule::in(['draft', 'review', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'og_file' => ['nullable', 'image', 'max:5120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        if ($request->hasFile('cover_file')) {
            $data['cover'] = $this->storeMediaFile($request->file('cover_file'), 'articles', $data['title'] ?? null);
        }
        if ($request->hasFile('og_file')) {
            $data['og_image'] = $this->storeMediaFile($request->file('og_file'), 'seo', $data['title'] ?? null);
        }
        unset($data['cover_file'], $data['og_file']);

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
        $page->saveRevision('create');

        return redirect('/app/cms/pages')->with('success', 'Halaman "'.$page->title.'" berhasil dibuat.');
    }

    public function pageEdit(CmsPage $page)
    {
        $this->need('view-website');

        return view('app.cms.pages-form', ['page' => $page, 'revisions' => $page->revisions()->limit(12)->get()]);
    }

    public function pageUpdate(Request $request, CmsPage $page)
    {
        $this->need('edit-website');

        $page->saveRevision('before_update');
        $page->update($this->pageData($request, $page));
        $page->saveRevision('update');

        return redirect('/app/cms/pages')->with('success', 'Halaman disimpan.');
    }

    public function pagePreview(CmsPage $page)
    {
        $this->need('view-website');

        return view('landing.page', array_merge($this->cms->landingPayload(), ['page' => $page, 'preview' => true]));
    }

    public function pageSubmit(CmsPage $page)
    {
        $this->need('edit-website');
        abort_if($page->status === 'published', 422, 'Halaman sudah terbit.');
        $page->update([
            'status' => 'review', 'submitted_at' => now(), 'reviewed_by' => null,
            'reviewed_at' => null, 'review_note' => null, 'published_at' => null,
        ]);
        $page->saveRevision('submitted');

        return back()->with('success', 'Halaman diajukan untuk review.');
    }

    public function pageApprove(Request $request, CmsPage $page)
    {
        $this->need('approve-website');
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        $page->update([
            'status' => 'published',
            'published_at' => $page->published_at && $page->published_at->isFuture() ? $page->published_at : now(),
            'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null,
        ]);
        $page->saveRevision('approved');

        return back()->with('success', 'Halaman disetujui dan diterbitkan.');
    }

    public function pageReject(Request $request, CmsPage $page)
    {
        $this->need('approve-website');
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);
        $page->update([
            'status' => 'draft', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(),
            'review_note' => $data['review_note'],
        ]);
        $page->saveRevision('rejected');

        return back()->with('success', 'Halaman dikembalikan ke draft dengan catatan.');
    }

    public function pageRestore(CmsPage $page, CmsRevision $revision)
    {
        $this->need('edit-website');
        abort_unless($revision->revisionable_type === CmsPage::class && (int) $revision->revisionable_id === (int) $page->id, 404);
        $page->saveRevision('before_restore');
        $payload = array_intersect_key($revision->payloadArray(), array_flip($page->getFillable()));
        $page->update($payload);
        $page->saveRevision('restore');
        $page->refresh();

        return redirect('/app/cms/pages/'.$page->slug.'/edit')->with('success', 'Halaman dipulihkan dari revisi.');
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
            'og_file' => ['nullable', 'image', 'max:5120'],
            'status' => ['required', Rule::in(['draft', 'review', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        if ($request->hasFile('og_file')) {
            $data['og_image'] = $this->storeMediaFile($request->file('og_file'), 'seo', $data['title'] ?? null);
        }
        unset($data['og_file']);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['published_at'] = $data['status'] === 'published'
            ? ($data['published_at'] ?? now())
            : null;

        return $data;
    }

    // ── Media Library ───────────────────────────────────────────────

    public function media(Request $request)
    {
        $this->need('view-website');

        $query = CmsMedia::latest('id');
        if ($request->filled('q')) {
            $needle = trim((string) $request->q);
            $query->where(fn ($q) => $q->where('filename', 'like', '%'.$needle.'%')->orWhere('alt', 'like', '%'.$needle.'%'));
        }
        if ($request->filled('folder')) {
            $query->where('folder', (string) $request->folder);
        }

        return view('app.cms.media', [
            'rows' => $query->paginate(24)->withQueryString(),
            'folders' => CmsMedia::query()->distinct()->orderBy('folder')->pluck('folder'),
        ]);
    }

    public function mediaStore(Request $request)
    {
        $this->need('create-website');

        $data = $request->validate([
            'file' => ['required', 'image', 'max:5120'],
            'alt' => ['nullable', 'string', 'max:255'],
            'folder' => ['nullable', 'string', 'max:50'],
        ]);

        $folder = preg_replace('/[^a-z0-9_-]+/i', '-', strtolower($data['folder'] ?? 'umum')) ?: 'umum';
        $media = $this->storeMediaFileObject($request->file('file'), $folder, $data['alt'] ?? null);

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $media->id, 'url' => $media->url, 'path' => $media->path]]);
        }

        return back()->with('success', 'Media diunggah.');
    }

    public function mediaDestroy(CmsMedia $medium)
    {
        $this->need('delete-website');

        try {
            $paths = array_filter([(string) $medium->path, (string) $medium->webp_path, (string) $medium->thumb_path]);
            if ($paths) {
                Storage::disk($medium->disk ?: 'public')->delete($paths);
            }
        } catch (\Throwable $e) {
        }
        $medium->delete();

        return back()->with('success', 'Media dihapus.');
    }

    private function storeMediaFile(\Illuminate\Http\UploadedFile $file, string $folder, ?string $alt = null): string
    {
        return $this->storeMediaFileObject($file, $folder, $alt)->url;
    }

    private function storeMediaFileObject(\Illuminate\Http\UploadedFile $file, string $folder, ?string $alt = null): CmsMedia
    {
        $path = $file->store('cms/'.$folder, 'public');
        $dims = @getimagesize($file->getRealPath()) ?: [null, null];

        $media = CmsMedia::create([
            'filename' => $file->getClientOriginalName(),
            'path' => $path,
            'disk' => 'public',
            'mime' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'width' => $dims[0] ?? null,
            'height' => $dims[1] ?? null,
            'folder' => $folder,
            'alt' => $alt,
            'uploaded_by' => auth()->id(),
        ]);
        $this->optimizeMedia($media, $file);

        return $media->fresh();
    }

    private function optimizeMedia(CmsMedia $media, \Illuminate\Http\UploadedFile $file): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return;
        }
        try {
            $mime = (string) $file->getMimeType();
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return;
            }
            $raw = file_get_contents($file->getRealPath());
            $source = @imagecreatefromstring($raw);
            if (! $source) {
                return;
            }
            $sw = imagesx($source);
            $sh = imagesy($source);
            if (! $sw || ! $sh) {
                return;
            }
            $disk = Storage::disk('public');
            $dir = pathinfo($media->path, PATHINFO_DIRNAME);
            $base = pathinfo($media->path, PATHINFO_FILENAME);
            $targets = [
                'webp_path' => [$dir.'/'.$base.'.webp', 1600, 82],
                'thumb_path' => [$dir.'/thumb-'.$base.'.webp', 480, 78],
            ];
            foreach ($targets as $column => [$dest, $maxWidth, $quality]) {
                $scale = $sw > $maxWidth ? $maxWidth / $sw : 1;
                $tw = max(1, (int) round($sw * $scale));
                $th = max(1, (int) round($sh * $scale));
                $canvas = imagecreatetruecolor($tw, $th);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefilledrectangle($canvas, 0, 0, $tw, $th, $transparent);
                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $tw, $th, $sw, $sh);
                ob_start();
                if (@imagewebp($canvas, null, $quality)) {
                    $binary = ob_get_clean();
                    if ($binary) {
                        $disk->put($dest, $binary);
                        $media->{$column} = $dest;
                    }
                } else {
                    ob_end_clean();
                }
                imagedestroy($canvas);
            }
            imagedestroy($source);
            if ($media->isDirty()) {
                $media->save();
            }
        } catch (\Throwable $e) {
            // Optimasi opsional: upload asli tetap tersimpan.
        }
    }

    // ── Analytics ───────────────────────────────────────────────────

    public function analytics()
    {
        $this->need('view-website');

        $totalViews = CmsPageView::count();
        $views30 = CmsPageView::where('created_at', '>=', now()->subDays(30))->count();
        $viewsToday = CmsPageView::whereDate('created_at', today())->count();
        $topPaths = CmsPageView::query()
            ->selectRaw('path, COUNT(*) as total')
            ->groupBy('path')->orderByDesc('total')->limit(10)->get();
        $topArticles = CmsPageView::query()
            ->whereNotNull('article_id')
            ->selectRaw('article_id, COUNT(*) as total')
            ->groupBy('article_id')->orderByDesc('total')->limit(8)->get()
            ->map(function ($row) {
                $row->article = CmsArticle::withTrashed()->find($row->article_id);

                return $row;
            });
        $dailyRaw = CmsPageView::query()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')->pluck('total', 'day');
        $daily = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $daily[] = ['label' => $date->format('d/m'), 'total' => (int) ($dailyRaw[$key] ?? 0)];
        }
        $maxDaily = max(1, collect($daily)->max('total'));

        return view('app.cms.analytics', compact('totalViews', 'views30', 'viewsToday', 'topPaths', 'topArticles', 'daily', 'maxDaily'));
    }

    // ── Menu Builder ────────────────────────────────────────────────

    public function menus(Request $request)
    {
        $this->need('view-website');

        $menus = CmsMenu::orderBy('id')->get();
        if ($menus->isEmpty()) {
            CmsMenu::create(['name' => 'Menu Utama', 'location' => 'header']);
            CmsMenu::create(['name' => 'Menu Footer', 'location' => 'footer']);
            $menus = CmsMenu::orderBy('id')->get();
        }
        $location = (string) $request->query('location', 'header');
        $selectedMenu = $menus->firstWhere('location', $location) ?: $menus->first();
        $items = $selectedMenu ? $selectedMenu->items()->get() : collect();
        $editing = $request->filled('edit') ? CmsMenuItem::findOrFail($request->integer('edit')) : null;

        return view('app.cms.menus', compact('menus', 'selectedMenu', 'items', 'editing', 'location'));
    }

    public function menuItemStore(Request $request)
    {
        $this->need('create-website');
        $data = $this->validateMenuItem($request);
        $data['is_active'] = $request->boolean('is_active', true);
        CmsMenuItem::create($data);

        return redirect('/app/cms/menus?location='.($request->menu_id == 1 ? 'header' : 'footer'))->with('success', 'Item menu ditambahkan.');
    }

    public function menuItemUpdate(Request $request, CmsMenuItem $menuItem)
    {
        $this->need('edit-website');
        $data = $this->validateMenuItem($request);
        $data['is_active'] = $request->boolean('is_active');
        $menuItem->update($data);

        return redirect('/app/cms/menus')->with('success', 'Item menu disimpan.');
    }

    public function menuItemDestroy(CmsMenuItem $menuItem)
    {
        $this->need('delete-website');
        $menuItem->delete();

        return redirect('/app/cms/menus')->with('success', 'Item menu dihapus.');
    }

    private function validateMenuItem(Request $request): array
    {
        $data = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:cms_menus,id'],
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:500'],
            'target' => ['nullable', Rule::in(['_self', '_blank'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $data['target'] = $data['target'] ?? '_self';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    // ── Banner / Announcement ───────────────────────────────────────

    public function banners(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.banners', [
            'rows' => CmsBanner::orderBy('position')->orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $request->filled('edit') ? CmsBanner::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function bannerStore(Request $request)
    {
        $this->need('create-website');
        $data = $this->validateBanner($request);
        $data['is_active'] = $request->boolean('is_active', true);
        CmsBanner::create($data);

        return redirect('/app/cms/banners')->with('success', 'Banner ditambahkan.');
    }

    public function bannerUpdate(Request $request, CmsBanner $banner)
    {
        $this->need('edit-website');
        $data = $this->validateBanner($request);
        $data['is_active'] = $request->boolean('is_active');
        $banner->update($data);

        return redirect('/app/cms/banners')->with('success', 'Banner disimpan.');
    }

    public function bannerDestroy(CmsBanner $banner)
    {
        $this->need('delete-website');
        $banner->delete();

        return redirect('/app/cms/banners')->with('success', 'Banner dihapus.');
    }

    private function validateBanner(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:5120'],
            'link_url' => ['nullable', 'string', 'max:500'],
            'position' => ['required', Rule::in(['announcement', 'landing', 'popup'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        if ($request->hasFile('image_file')) {
            $data['image'] = $this->storeMediaFile($request->file('image_file'), 'banner', $data['title'] ?? null);
        }
        unset($data['image_file']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['image'] = $data['image'] ?? '';

        return $data;
    }

    // ── Campaign ────────────────────────────────────────────────────

    public function campaigns(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.campaigns', [
            'rows' => CmsCampaign::withCount('leads')->latest('id')->paginate(12),
        ]);
    }

    public function campaignCreate()
    {
        $this->need('create-website');

        return view('app.cms.campaigns-form', ['campaign' => new CmsCampaign(['is_active' => true])]);
    }

    public function campaignStore(Request $request)
    {
        $this->need('create-website');
        $campaign = CmsCampaign::create($this->campaignData($request));
        $campaign->saveRevision('create');

        return redirect('/app/cms/campaigns')->with('success', 'Campaign dibuat.');
    }

    public function campaignEdit(CmsCampaign $campaign)
    {
        $this->need('view-website');

        return view('app.cms.campaigns-form', [
            'campaign' => $campaign,
            'revisions' => $campaign->revisions()->limit(12)->get(),
        ]);
    }

    public function campaignUpdate(Request $request, CmsCampaign $campaign)
    {
        $this->need('edit-website');
        $campaign->saveRevision('before_update');
        $campaign->update($this->campaignData($request, $campaign));
        $campaign->saveRevision('update');

        return redirect('/app/cms/campaigns')->with('success', 'Campaign disimpan.');
    }

    public function campaignDestroy(CmsCampaign $campaign)
    {
        $this->need('delete-website');
        $campaign->delete();

        return redirect('/app/cms/campaigns')->with('success', 'Campaign dihapus.');
    }

    private function campaignData(Request $request, ?CmsCampaign $campaign = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('cms_campaigns', 'slug')->ignore($campaign?->id)],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:100000'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:5120'],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'cta_url' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        if ($request->hasFile('image_file')) {
            $data['image'] = $this->storeMediaFile($request->file('image_file'), 'campaign', $data['title'] ?? null);
        }
        unset($data['image_file']);
        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        } elseif (! $campaign) {
            $data['is_active'] = true;
        }

        return $data;
    }

    // ── Leads / Pesan Kontak ────────────────────────────────────────

    public function leads(Request $request)
    {
        $this->need('view-website');

        $query = CmsLead::with('campaign')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->status);
        }
        if ($request->filled('source')) {
            $query->where('source', (string) $request->source);
        }

        return view('app.cms.leads', ['rows' => $query->paginate(20)->withQueryString()]);
    }

    public function leadUpdate(Request $request, CmsLead $lead)
    {
        $this->need('edit-website');
        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'contacted', 'closed'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $lead->update($data);

        return back()->with('success', 'Lead diperbarui.');
    }

    public function leadDestroy(CmsLead $lead)
    {
        $this->need('delete-website');
        $lead->delete();

        return back()->with('success', 'Lead dihapus.');
    }

    // ── Eksperimen A/B ──────────────────────────────────────────────

    public function experiments(Request $request)
    {
        $this->need('view-website');

        return view('app.cms.experiments', [
            'rows' => CmsExperiment::latest('id')->get(),
            'editing' => $request->filled('edit') ? CmsExperiment::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function experimentStore(Request $request)
    {
        $this->need('create-website');
        $data = $this->validateExperiment($request);
        $data['is_active'] = $request->boolean('is_active', true);
        CmsExperiment::create($data);

        return redirect('/app/cms/experiments')->with('success', 'Eksperimen A/B dibuat.');
    }

    public function experimentUpdate(Request $request, CmsExperiment $experiment)
    {
        $this->need('edit-website');
        $data = $this->validateExperiment($request, $experiment);
        $data['is_active'] = $request->boolean('is_active');
        $experiment->update($data);
        if ($request->boolean('reset_stats')) {
            $experiment->update(['impressions_a' => 0, 'impressions_b' => 0, 'clicks_a' => 0, 'clicks_b' => 0]);
        }

        return redirect('/app/cms/experiments')->with('success', 'Eksperimen disimpan.');
    }

    public function experimentDestroy(CmsExperiment $experiment)
    {
        $this->need('delete-website');
        $experiment->delete();

        return redirect('/app/cms/experiments')->with('success', 'Eksperimen dihapus.');
    }

    private function validateExperiment(Request $request, ?CmsExperiment $experiment = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'key' => ['nullable', 'string', 'max:100', 'alpha_dash', Rule::unique('cms_experiments', 'key')->ignore($experiment?->id)],
            'setting_key' => ['required', Rule::in(['hero_title'])],
            'variant_a' => ['required', 'string', 'max:500'],
            'variant_b' => ['required', 'string', 'max:500'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        if (blank($data['key'] ?? null)) {
            $base = \Illuminate\Support\Str::slug($data['name']) ?: 'eksperimen';
            $key = $base;
            $i = 2;
            while (CmsExperiment::where('key', $key)->when($experiment?->id, fn ($q) => $q->where('id', '!=', $experiment->id))->exists()) {
                $key = $base.'-'.$i++;
            }
            $data['key'] = $key;
        }

        return $data;
    }

    // ── Export / Import CMS ─────────────────────────────────────────

    public function export()
    {
        $this->need('view-website');
        $payload = [
            'format' => 'pharma-cms-backup',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'settings' => CmsSetting::allKeyed(),
            'features' => CmsFeature::orderBy('id')->get()->toArray(),
            'testimonials' => CmsTestimonial::orderBy('id')->get()->toArray(),
            'faqs' => CmsFaq::orderBy('id')->get()->toArray(),
            'categories' => CmsCategory::orderBy('id')->get()->toArray(),
            'articles' => CmsArticle::withTrashed()->orderBy('id')->get()->toArray(),
            'pages' => CmsPage::withTrashed()->orderBy('id')->get()->toArray(),
            'campaigns' => CmsCampaign::withTrashed()->orderBy('id')->get()->toArray(),
            'banners' => CmsBanner::orderBy('id')->get()->toArray(),
        ];

        return response()->json(
            $payload,
            200,
            ['Content-Disposition' => 'attachment; filename="cms-backup-'.now()->format('Ymd-His').'.json"'],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    public function import(Request $request)
    {
        $this->need('edit-website');
        $request->validate(['file' => ['required', 'file', 'max:20480']]);
        $raw = file_get_contents($request->file('file')->getRealPath());
        $data = json_decode((string) $raw, true);
        if (! is_array($data) || ($data['format'] ?? null) !== 'pharma-cms-backup') {
            return back()->withErrors(['file' => 'File backup CMS tidak valid.']);
        }
        $count = ['settings' => 0, 'features' => 0, 'testimonials' => 0, 'faqs' => 0, 'categories' => 0, 'articles' => 0, 'pages' => 0, 'campaigns' => 0, 'banners' => 0];

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, &$count) {
            foreach (($data['settings'] ?? []) as $key => $value) {
                CmsSetting::put((string) $key, $value, 'landing');
                $count['settings']++;
            }
            foreach (($data['features'] ?? []) as $row) {
                CmsFeature::updateOrCreate(['title' => $row['title']], [
                    'icon' => $row['icon'] ?? 'shield-check', 'description' => $row['description'] ?? '',
                    'sort_order' => (int) ($row['sort_order'] ?? 0), 'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $count['features']++;
            }
            foreach (($data['testimonials'] ?? []) as $row) {
                CmsTestimonial::updateOrCreate(['name' => $row['name'], 'role' => $row['role'] ?? null], [
                    'quote' => $row['quote'] ?? '', 'rating' => (int) ($row['rating'] ?? 5),
                    'sort_order' => (int) ($row['sort_order'] ?? 0), 'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $count['testimonials']++;
            }
            foreach (($data['faqs'] ?? []) as $row) {
                CmsFaq::updateOrCreate(['question' => $row['question']], [
                    'answer' => $row['answer'] ?? '', 'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $count['faqs']++;
            }
            $catMap = [];
            foreach (($data['categories'] ?? []) as $row) {
                $cat = CmsCategory::updateOrCreate(['slug' => $row['slug']], [
                    'name' => $row['name'], 'description' => $row['description'] ?? null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                ]);
                $catMap[$cat->slug] = $cat->id;
                $count['categories']++;
            }
            foreach (($data['articles'] ?? []) as $row) {
                $slug = $row['slug'] ?? null;
                if (! $slug) {
                    continue;
                }
                CmsArticle::withTrashed()->updateOrCreate(['slug' => $slug], [
                    'title' => $row['title'], 'excerpt' => $row['excerpt'] ?? null, 'content' => $row['content'] ?? '',
                    'cover' => $row['cover'] ?? null, 'status' => $row['status'] ?? 'draft',
                    'published_at' => $row['published_at'] ?? null, 'seo_title' => $row['seo_title'] ?? null,
                    'seo_description' => $row['seo_description'] ?? null, 'og_image' => $row['og_image'] ?? null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0), 'deleted_at' => null,
                ]);
                $count['articles']++;
            }
            foreach (($data['pages'] ?? []) as $row) {
                $slug = $row['slug'] ?? null;
                if (! $slug) {
                    continue;
                }
                CmsPage::withTrashed()->updateOrCreate(['slug' => $slug], [
                    'title' => $row['title'], 'excerpt' => $row['excerpt'] ?? null, 'content' => $row['content'] ?? '',
                    'status' => $row['status'] ?? 'draft', 'published_at' => $row['published_at'] ?? null,
                    'seo_title' => $row['seo_title'] ?? null, 'seo_description' => $row['seo_description'] ?? null,
                    'og_image' => $row['og_image'] ?? null, 'sort_order' => (int) ($row['sort_order'] ?? 0), 'deleted_at' => null,
                ]);
                $count['pages']++;
            }
            foreach (($data['campaigns'] ?? []) as $row) {
                $slug = $row['slug'] ?? null;
                if (! $slug) {
                    continue;
                }
                CmsCampaign::withTrashed()->updateOrCreate(['slug' => $slug], [
                    'title' => $row['title'], 'subtitle' => $row['subtitle'] ?? null, 'content' => $row['content'] ?? null,
                    'image' => $row['image'] ?? null, 'cta_label' => $row['cta_label'] ?? null, 'cta_url' => $row['cta_url'] ?? null,
                    'starts_at' => $row['starts_at'] ?? null, 'ends_at' => $row['ends_at'] ?? null,
                    'is_active' => (bool) ($row['is_active'] ?? true), 'deleted_at' => null,
                ]);
                $count['campaigns']++;
            }
            foreach (($data['banners'] ?? []) as $row) {
                CmsBanner::updateOrCreate(['title' => $row['title'], 'position' => $row['position'] ?? 'announcement'], [
                    'subtitle' => $row['subtitle'] ?? null, 'image' => $row['image'] ?? '', 'link_url' => $row['link_url'] ?? null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0), 'is_active' => (bool) ($row['is_active'] ?? true),
                    'starts_at' => $row['starts_at'] ?? null, 'ends_at' => $row['ends_at'] ?? null,
                ]);
                $count['banners']++;
            }
        });

        $summary = collect($count)->map(fn ($v, $k) => "$k: $v")->implode(', ');

        return redirect('/app/cms')->with('success', 'Import CMS selesai ('.$summary.').');
    }
}
