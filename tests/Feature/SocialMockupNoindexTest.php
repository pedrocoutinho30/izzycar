<?php

namespace Tests\Feature;

use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** /para-redes é uma ferramenta interna de marketing: não deve ser indexada. */
class SocialMockupNoindexTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    public function test_social_mockup_page_is_noindex_nofollow(): void
    {
        $html = $this->get('/para-redes')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<meta name="robots" content="noindex, nofollow">#', $html);
    }
}
