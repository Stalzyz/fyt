@extends('seo.layout')

@section('seo_title', 'Bengrid Gym Management Guides & Resources | India')
@section('seo_description', 'Practical guides for Indian gym owners on gym management software, membership renewals, QR attendance, billing, and scaling without monthly SaaS fees.')

@push('schema')
@php
    $crumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Resources & Guides', 'item' => url('/resources')],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($crumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <nav class="seo-crumb" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Home</a> <span>/</span> <span>Resources &amp; Guides</span>
    </nav>

    <section class="seo-hero">
        <span class="seo-eyebrow">Bengrid Knowledge Hub</span>
        <h1>Gym Management Guides &amp; Playbooks for Gym Owners</h1>
        <p class="seo-lead">Clear, practical answers on managing memberships, automating renewals, digital QR attendance, and choosing gym software in India.</p>
    </section>

    <section aria-labelledby="guides-heading">
        <h2 id="guides-heading">Featured Guides</h2>
        <div class="seo-grid">
            @foreach ($guides as $g)
                <article class="seo-card">
                    <div style="font-size:12px; color:var(--primary); font-weight:700; margin-bottom:8px;">{{ $g['category'] }} &middot; {{ $g['read_time'] }}</div>
                    <h3><a href="{{ url('/resources/' . $g['slug']) }}">{{ $g['title'] }}</a></h3>
                    <p style="margin-top:8px;">{{ $g['meta_description'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="solutions-heading">
        <h2 id="solutions-heading">Explore Bengrid Solutions</h2>
        <div class="seo-grid">
            @foreach ($featurePages as $fp)
                <article class="seo-card">
                    <h3><a href="{{ url('/' . $fp['slug']) }}">{{ $fp['eyebrow'] }}</a></h3>
                    <p>{{ $fp['meta_description'] }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
