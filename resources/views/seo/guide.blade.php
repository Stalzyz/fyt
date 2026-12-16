@extends('seo.layout')

@section('seo_title', $guide['title'] . ' | Bengrid')
@section('seo_description', $guide['meta_description'])
@section('og_type', 'article')

@push('schema')
@php
    $guideUrl = url('/resources/' . $guide['slug']);
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $guide['title'],
        'description' => $guide['meta_description'],
        'datePublished' => $guide['updated_at'],
        'dateModified' => $guide['updated_at'],
        'image' => gymOgImageUrl(),
        'author' => ['@type' => 'Organization', 'name' => 'Bengrid by Grekam Tech', 'url' => 'https://www.grekam.in'],
        'publisher' => ['@type' => 'Organization', 'name' => 'Bengrid', 'url' => url('/')],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $guideUrl],
    ];
    $crumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Resources', 'item' => url('/resources')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $guide['title'], 'item' => $guideUrl],
        ],
    ];
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $guide['faqs']),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <nav class="seo-crumb" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Home</a> <span>/</span>
        <a href="{{ url('/resources') }}">Resources</a> <span>/</span>
        <span>{{ $guide['category'] }}</span>
    </nav>

    <article class="seo-hero" style="max-width: 820px;">
        <span class="seo-eyebrow">{{ $guide['category'] }} &middot; {{ $guide['read_time'] }}</span>
        <h1>{{ $guide['title'] }}</h1>
        <p class="seo-lead">{{ $guide['meta_description'] }}</p>

        <aside class="seo-answer-box" aria-label="Quick Answer">
            <div class="seo-answer-box__label">Quick Answer</div>
            <p>{{ $guide['quick_answer'] }}</p>
        </aside>

        @foreach ($guide['sections'] as $sec)
            <section style="margin: 34px 0;">
                <h2>{{ $sec['heading'] }}</h2>
                @if (!empty($sec['body']))
                    <p style="color: var(--muted); font-size: 16px;">{{ $sec['body'] }}</p>
                @endif
                @if (!empty($sec['bullets']))
                    <ul style="margin: 14px 0 0 20px; color: var(--muted); font-size: 15.5px; display: flex; flex-direction: column; gap: 10px;">
                        @foreach ($sec['bullets'] as $b)
                            <li>{{ $b }}</li>
                        @endforeach
                    </ul>
                @endif
                @if (!empty($sec['comparison']))
                    <div class="seo-table-wrap">
                        <table class="seo-table">
                            <thead>
                                <tr>
                                    <th>Gym Operation</th>
                                    <th>Manual Registers / Excel</th>
                                    <th>Bengrid Digital OS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sec['comparison'] as $row)
                                    <tr>
                                        <td>{{ $row['area'] }}</td>
                                        <td>{{ $row['manual'] }}</td>
                                        <td style="color: var(--text);">{{ $row['digital'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach

        <section class="seo-faq" aria-labelledby="guide-faq">
            <h2 id="guide-faq">Common Questions</h2>
            @foreach ($guide['faqs'] as $faq)
                <details open>
                    <summary>{{ $faq['q'] }}</summary>
                    <p>{{ $faq['a'] }}</p>
                </details>
            @endforeach
        </section>
    </article>

    <section style="margin-top: 32px;">
        <h2>More Guides for Gym Owners</h2>
        <div class="seo-grid">
            @foreach ($otherGuides as $og)
                <article class="seo-card">
                    <h3><a href="{{ url('/resources/' . $og['slug']) }}">{{ $og['title'] }}</a></h3>
                    <p style="margin-top:8px;">{{ $og['meta_description'] }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
