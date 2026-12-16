<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_returns_valid_xml_with_seo_urls(): void
    {
        $res = $this->get('/sitemap.xml');
        $res->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $res->headers->get('Content-Type'));
        $res->assertSee('<urlset', false);
        $res->assertSee('/gym-management-software', false);
        $res->assertSee('/gym-billing-software', false);
        $res->assertSee('/gym-attendance-software', false);
        $res->assertSee('/resources/what-is-gym-management-software', false);
    }

    public function test_all_dedicated_seo_landing_pages_render_with_schema_and_og_tags(): void
    {
        $slugs = [
            '/gym-management-software',
            '/gym-membership-software',
            '/gym-billing-software',
            '/gym-attendance-software',
            '/gym-management-app',
            '/gym-software-tamil-nadu',
        ];

        foreach ($slugs as $slug) {
            $res = $this->get($slug);
            $res->assertStatus(200);
            $res->assertSee('application/ld+json', false);
            $res->assertSee('SoftwareApplication', false);
            $res->assertSee('BreadcrumbList', false);
            $res->assertSee('FAQPage', false);
            $res->assertSee('bengrid-og-preview.jpg', false);
            $res->assertSee('<link rel="canonical"', false);
        }
    }

    public function test_resources_hub_and_geo_aieo_guides_render_with_article_schema(): void
    {
        $this->get('/resources')->assertStatus(200)->assertSee('Gym Management Guides');

        $guides = [
            '/resources/what-is-gym-management-software',
            '/resources/how-to-manage-gym-membership-renewals',
            '/resources/manual-vs-digital-gym-management',
            '/resources/best-gym-management-software-india',
        ];

        foreach ($guides as $path) {
            $res = $this->get($path);
            $res->assertStatus(200);
            $res->assertSee('Quick Answer');
            $res->assertSee('"@type":"Article"', false);
            $res->assertSee('BreadcrumbList', false);
            $res->assertSee('FAQPage', false);
        }
    }
}
