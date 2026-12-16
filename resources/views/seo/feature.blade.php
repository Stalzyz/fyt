@extends('seo.layout')

@section('seo_title', $page['title'])
@section('seo_description', $page['meta_description'])
@section('seo_keywords', $page['keywords'])

@push('schema')
@php
    $pageUrl = url('/' . $page['slug']);
    $appSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'Bengrid',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web, Android, iOS',
        'url' => $pageUrl,
        'description' => $page['meta_description'],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'Grekam Tech',
            'url' => 'https://www.grekam.in',
        ],
    ];
    $crumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $page['h1'], 'item' => $pageUrl],
        ],
    ];
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $page['faqs']),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($appSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <nav class="seo-crumb" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Home</a> <span>/</span> <span>{{ $page['eyebrow'] }}</span>
    </nav>

    <section class="seo-hero">
        <span class="seo-eyebrow">{{ $page['eyebrow'] }}</span>
        <h1>{{ $page['h1'] }}</h1>
        <p class="seo-lead">{{ $page['lead'] }}</p>
        <div class="seo-cta-row">
            <a href="{{ route('register') }}" class="btn btn-primary">Start Your Gym Workspace</a>
            <a href="https://wa.me/919843199556?text={{ rawurlencode('Hi Bengrid, I want to learn more about ' . $page['h1']) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline">Book Live WhatsApp Demo</a>
        </div>

        <aside class="seo-answer-box" aria-label="Quick Summary">
            <div class="seo-answer-box__label">Quick Answer</div>
            <p>{{ $page['quick_answer'] }}</p>
        </aside>
    </section>

    <section aria-labelledby="features-heading">
        <h2 id="features-heading">Key Capabilities Included in Bengrid</h2>
        <div class="seo-grid">
            @foreach ($page['features'] as $feat)
                <article class="seo-card">
                    <h3>{{ $feat['title'] }}</h3>
                    <p>{{ $feat['desc'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="seo-faq" aria-labelledby="faq-heading">
        <h2 id="faq-heading">Frequently Asked Questions</h2>
        @foreach ($page['faqs'] as $faq)
            <details open>
                <summary>{{ $faq['q'] }}</summary>
                <p>{{ $faq['a'] }}</p>
            </details>
        @endforeach
    </section>

    <section style="margin-top: 36px;" aria-labelledby="related-heading">
        <h2 id="related-heading">Explore More Bengrid Modules &amp; Guides</h2>
        <div class="seo-grid">
            @foreach ($relatedPages as $rp)
                <article class="seo-card">
                    <h3><a href="{{ url('/' . $rp['slug']) }}">{{ $rp['h1'] }}</a></h3>
                    <p>{{ $rp['meta_description'] }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
