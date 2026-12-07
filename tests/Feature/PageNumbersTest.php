<?php

namespace Tests\Feature;

require_once __DIR__ . '/SlidesTestHarness.php';

use Platform\Slides\Models\SlidesDeckSlide;
use Platform\Slides\Rendering\SlideDocument;
use Platform\Slides\Services\DeckService;
use Tests\TestCase;

/** Automatische Seitenzahlen: {{page}} / {{pages}} folgen der Reihenfolge, ausgeblendete Folien zählen nicht. */
class PageNumbersTest extends TestCase
{
    use SlidesTestHarness;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootSlides();
        $this->withoutExceptionHandling();
    }

    private function body(string $key, string $label): array
    {
        return ['key' => $key, 'html' => '<section><h2>' . $label . '</h2><p class="footer"><span>{{page}} / {{pages}}</span></p></section>'];
    }

    public function test_numbers_follow_order_and_skip_hidden(): void
    {
        $d = $this->seedUsers();
        $svc = app(DeckService::class);
        ['deck' => $deck] = $svc->createDeck($d['user'], $d['teamId'], ['title' => 'Nummern']);
        $svc->upsertSlides($deck, [$this->body('a', 'A'), $this->body('b', 'B'), $this->body('c', 'C'), $this->body('d', 'D')], $d['user']);
        $deck = $deck->fresh();

        $render = fn (string $key) => SlideDocument::render($deck, SlidesDeckSlide::where('deck_id', $deck->id)->where('slide_key', $key)->first());
        $this->assertStringContainsString('2 / 4', $render('b'));
        $this->assertStringContainsString('4 / 4', $render('d'));

        // Folie in der Mitte ausblenden: Nummern ziehen ohne Nacharbeit nach
        SlidesDeckSlide::where('deck_id', $deck->id)->where('slide_key', 'b')->update(['is_hidden' => true]);
        $this->assertStringContainsString('2 / 3', $render('c'));
        $this->assertStringContainsString('3 / 3', $render('d'));
        $this->assertStringContainsString('– / 3', $render('b'));

        // Folie in der Mitte löschen: ebenso
        SlidesDeckSlide::where('deck_id', $deck->id)->where('slide_key', 'c')->delete();
        $this->assertStringContainsString('2 / 2', $render('d'));
        $this->assertStringNotContainsString('{{', $render('d'));
    }
}
