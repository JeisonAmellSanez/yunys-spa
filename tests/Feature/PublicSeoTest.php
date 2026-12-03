<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_has_search_metadata_and_a_canonical_url(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="es-CO">', false)
            ->assertSee('<title>YUNYS SPA | Servicios de estética y belleza</title>', false)
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta name="description"', false);
    }

    public function test_login_page_is_not_indexable(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    }

    public function test_sitemap_lists_the_public_homepage(): void
    {
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee(route('home'), false);
    }

    public function test_robots_txt_advertises_the_sitemap_and_blocks_private_routes(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.route('sitemap'), false)
            ->assertSee('Disallow: /dashboard', false)
            ->assertSee('Disallow: /setup', false);
    }
}
