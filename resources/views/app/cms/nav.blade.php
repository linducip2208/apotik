<div class="card mb-4">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-sm {{ request()->routeIs('cms.dashboard') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.dashboard') }}"><i class="bi bi-grid-1x2"></i> Ringkasan</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.landing*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.landing') }}"><i class="bi bi-layout-text-window"></i> Landing</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.features*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.features') }}"><i class="bi bi-stars"></i> Fitur</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.testimonials*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.testimonials') }}"><i class="bi bi-chat-quote"></i> Testimoni</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.faqs*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.faqs') }}"><i class="bi bi-question-circle"></i> FAQ</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.articles*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.articles') }}"><i class="bi bi-journal-richtext"></i> Artikel</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.categories*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.categories') }}"><i class="bi bi-tags"></i> Kategori</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.pages*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.pages') }}"><i class="bi bi-file-earmark-text"></i> Halaman</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.campaigns*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.campaigns') }}"><i class="bi bi-megaphone"></i> Campaign</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.banners*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.banners') }}"><i class="bi bi-flag"></i> Banner</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.menus*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.menus') }}"><i class="bi bi-list-nested"></i> Menu</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.media*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.media') }}"><i class="bi bi-images"></i> Media</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.leads*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.leads') }}"><i class="bi bi-inbox"></i> Leads</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.analytics') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.analytics') }}"><i class="bi bi-bar-chart"></i> Analytics</a>
            <a class="btn btn-sm {{ request()->routeIs('cms.experiments*') ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.experiments') }}"><i class="bi bi-flask"></i> A/B Test</a>
            <a class="btn btn-sm btn-outline-secondary ms-auto" href="{{ url('/') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat Landing</a>
        </div>
    </div>
</div>
