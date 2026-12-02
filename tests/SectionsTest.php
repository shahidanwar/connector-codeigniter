<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Tests;

use LivingWeb\CodeIgniter\Support\Sections;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SectionsTest extends TestCase
{
    #[Test]
    public function headings_get_stable_ids_and_existing_ones_are_kept(): void
    {
        $html = '<h2 class="wp-block-heading">Our plans</h2><p>a</p><h3 id="growth">Growth</h3><h3>Growth</h3><h2>Our plans</h2><h2>Café &amp; crème</h2>';

        $out = Sections::withHeadingIds($html);

        $this->assertStringContainsString('<h2 id="our-plans" class="wp-block-heading">Our plans</h2>', $out);
        $this->assertStringContainsString('<h3 id="growth">Growth</h3>', $out);
        $this->assertStringContainsString('<h3 id="growth-2">Growth</h3>', $out);
        $this->assertStringContainsString('<h2 id="our-plans-2">Our plans</h2>', $out);
        $this->assertStringContainsString('<h2 id="cafe-creme">', $out);
        $this->assertSame($out, Sections::withHeadingIds($out), 'idempotent');
    }

    #[Test]
    public function content_is_split_at_headings_with_matching_anchors(): void
    {
        $html = '<p>Welcome to Acme.</p><h2 class="x">Our plans</h2><p>Starter is $39.</p><h3 id="growth">Growth</h3><p>Growth is $99.</p><script>alert(1)</script><h3>Growth</h3><p>Again.</p>';

        $sections = Sections::fromHtml($html);

        $this->assertSame(['intro', 'our-plans', 'growth', 'growth-2'], array_column($sections, 'id'));
        $this->assertSame([null, '#our-plans', '#growth', '#growth-2'], array_column($sections, 'anchor'));
        $this->assertSame([null, 2, 3, 3], array_column($sections, 'level'));
        $this->assertSame('Welcome to Acme.', $sections[0]['text']);
        $this->assertSame('Growth is $99.', $sections[2]['text']);
        $this->assertStringNotContainsString('alert', implode(' ', array_column($sections, 'text')));

        foreach ($sections as $section) {
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9._:-]{1,120}$/', $section['id']);
        }
    }

    #[Test]
    public function content_without_headings_is_one_body_section_and_empty_content_none(): void
    {
        $this->assertSame([['id' => 'intro', 'heading' => null, 'level' => null, 'anchor' => null, 'text' => 'Just a paragraph. And another.']], Sections::fromHtml('<p>Just a paragraph.</p><p>And another.</p>'));
        $this->assertSame([], Sections::fromHtml('<p>  </p>'));
        $this->assertSame([], Sections::single(''));
    }

    #[Test]
    public function very_long_sections_are_split_under_the_contract_limit(): void
    {
        $long = str_repeat('word ', 9000); // 45 000 characters
        $sections = Sections::fromHtml('<h2>Big</h2><p>'.$long.'</p>');

        $this->assertCount(3, $sections);
        $this->assertSame(['big', 'big.2', 'big.3'], array_column($sections, 'id'));
        foreach ($sections as $section) {
            $this->assertLessThanOrEqual(20000, mb_strlen($section['text']));
        }
    }

    #[Test]
    public function text_keeps_word_boundaries_between_blocks(): void
    {
        $this->assertSame('One Two Three', Sections::text('<p>One</p><p>Two</p><ul><li>Three</li></ul>'));
    }
}
