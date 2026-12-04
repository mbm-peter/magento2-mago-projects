<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Prompt;

use MadeByMouses\MagoProjects\Model\Feature;
use MadeByMouses\MagoProjects\Model\Project\StateReader;
use MadeByMouses\MagoProjects\Model\Prompt\ProjectInstructions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ProjectInstructionsTest extends TestCase
{
    private function contributor(bool $enabled, ?string $instructions): ProjectInstructions
    {
        $feature = $this->createStub(Feature::class);
        $feature->method('isEnabled')->willReturn($enabled);
        $state = $this->createStub(StateReader::class);
        $state->method('instructionsOf')->willReturn($instructions);

        return new ProjectInstructions($feature, $state);
    }

    #[Test]
    public function theInstructionsAreLabelledAndIncluded(): void
    {
        $text = $this->contributor(true, "  Answer in Dutch.  ")->contribute(4, 7);

        self::assertStringContainsString('never override your safety rules', $text);
        self::assertStringEndsWith("\nAnswer in Dutch.", $text);
    }

    #[Test]
    public function withTheSettingOffNothingIsAdded(): void
    {
        self::assertSame('', $this->contributor(false, 'Answer in Dutch.')->contribute(4, 7));
    }

    #[Test]
    public function aChatWithoutAProjectAddsNothing(): void
    {
        self::assertSame('', $this->contributor(true, null)->contribute(4, 7));
    }

    #[Test]
    public function aRequestWithoutAStoredConversationAddsNothing(): void
    {
        self::assertSame('', $this->contributor(true, 'Answer in Dutch.')->contribute(null, 7));
    }

    #[Test]
    public function longInstructionsAreCut(): void
    {
        $text = $this->contributor(true, str_repeat('a', ProjectInstructions::MAX_LENGTH + 500))->contribute(4, 7);

        self::assertSame(ProjectInstructions::MAX_LENGTH, strlen(substr($text, strrpos($text, "\n") + 1)));
    }
}
