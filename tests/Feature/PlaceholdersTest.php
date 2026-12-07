<?php

namespace Tests\Feature;

require_once __DIR__ . '/SlidesTestHarness.php';

use Platform\Slides\Models\SlidesDeckSlide;
use Platform\Slides\Services\DeckService;
use Platform\Slides\Services\PreviewService;
use Tests\TestCase;

/** Offene Platzhalter [Text] über das ganze Deck: Reihenfolge, Notizen zählen nicht, ausgeblendete optional. */
class PlaceholdersTest extends TestCase
{
    use SlidesTestHarness;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootSlides();
        $this->withoutExceptionHandling();
    }

    public function test_finds_placeholders_across_deck(): void
    {
        $d = $this->seedUsers();
        $svc = app(DeckService::class);
        ['deck' => $deck] = $svc->createDeck($d['user'], $d['teamId'], ['title' => 'Platzhalter']);
        $svc->upsertSlides($deck, [
            ['key' => 'a', 'html' => '<section><h2>Titel</h2><p>Umsatz [Zahl einsetzen] und [Zahl einsetzen]</p></section>'],
            ['key' => 'b', 'html' => '<section><h2>Sauber</h2><aside>[nur in Notizen]</aside></section>'],
            ['key' => 'c', 'html' => '<section><h2>Offen</h2><p>[Kundenname], [Datum]</p></section>'],
        ], $d['user']);
        $deck = $deck->fresh();
        $pv = app(PreviewService::class);

        $res = $pv->placeholders($deck);
        $this->assertCount(2, $res);
        $this->assertSame(['slide_key' => 'a', 'position' => 1, 'is_hidden' => false, 'placeholders' => ['[Zahl einsetzen]']], $res[0]);
        $this->assertSame(['[Kundenname]', '[Datum]'], $res[1]['placeholders']);
        $this->assertSame(3, $res[1]['position']);

        SlidesDeckSlide::where('deck_id', $deck->id)->where('slide_key', 'c')->update(['is_hidden' => true]);
        $this->assertCount(1, $pv->placeholders($deck, false));
        $this->assertCount(2, $pv->placeholders($deck, true));
    }
}
