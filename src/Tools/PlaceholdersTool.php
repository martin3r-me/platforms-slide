<?php

namespace Platform\Slides\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Slides\Services\PreviewService;
use Platform\Slides\Tools\Concerns\HandlesDecks;

class PlaceholdersTool implements ToolContract, ToolMetadataContract
{
    use HandlesDecks;

    public function getName(): string
    {
        return 'slides.placeholders.GET';
    }

    public function getDescription(): string
    {
        return 'GET /slides/decks/{id}/placeholders - Findet offene Platzhalter der Form [Text] über das ganze Deck (ohne Sprechernotizen), je Folie mit slide_key, Position und den gefundenen Platzhaltern. Vor Abgabe aufrufen: Ergebnis leer = nichts offen. Pflicht: deck_id. Optional: include_hidden (Default true; false überspringt ausgeblendete Folien).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'deck_id' => ['type' => 'integer'],
                'include_hidden' => ['type' => 'boolean'],
            ],
            'required' => ['deck_id'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            ['deck' => $deck, 'error' => $error] = $this->findDeck($arguments, $context);
            if ($error) {
                return $error;
            }
            $slides = app(PreviewService::class)->placeholders($deck, (bool) ($arguments['include_hidden'] ?? true));

            return ToolResult::success([
                'deck_id' => $deck->id,
                'open' => count($slides) > 0,
                'slides_with_placeholders' => count($slides),
                'placeholders_total' => array_sum(array_map(fn ($s) => count($s['placeholders']), $slides)),
                'slides' => $slides,
            ]);
        } catch (\Throwable $e) {
            return $this->failure($e, 'Suche nach offenen Platzhaltern');
        }
    }

    public function getMetadata(): array
    {
        return $this->meta('GET', ['slides', 'placeholders', 'lint']);
    }
}
