<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Project;

use MadeByMouses\MagoProjects\Model\Project\Validator;
use MadeByMouses\MagoProjects\Model\Prompt\ProjectContext;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    #[Test]
    public function aChatTitleIsOneLine(): void
    {
        self::assertSame('Spring VAT question', (new Validator())->chatTitle("  Spring \r\n\t VAT   question \n"));
    }

    #[Test]
    public function anEmptyChatTitleIsRefused(): void
    {
        $this->expectException(LocalizedException::class);

        (new Validator())->chatTitle("  \n ");
    }

    #[Test]
    public function aChatTitleLongerThanTheColumnIsRefused(): void
    {
        self::assertSame(
            str_repeat('é', Validator::MAX_CHAT_TITLE_LENGTH),
            (new Validator())->chatTitle(str_repeat('é', Validator::MAX_CHAT_TITLE_LENGTH))
        );

        $this->expectException(LocalizedException::class);

        (new Validator())->chatTitle(str_repeat('é', Validator::MAX_CHAT_TITLE_LENGTH + 1));
    }

    #[Test]
    public function aNameIsTrimmed(): void
    {
        self::assertSame('Spring sale', (new Validator())->name("  Spring sale \n"));
    }

    #[Test]
    public function anEmptyNameIsRefused(): void
    {
        $this->expectException(LocalizedException::class);

        (new Validator())->name("   ");
    }

    #[Test]
    public function aTooLongNameIsRefused(): void
    {
        $this->expectException(LocalizedException::class);

        (new Validator())->name(str_repeat('a', Validator::MAX_NAME_LENGTH + 1));
    }

    #[Test]
    public function aNameAtTheLimitIsAccepted(): void
    {
        $name = str_repeat('é', Validator::MAX_NAME_LENGTH);

        self::assertSame($name, (new Validator())->name($name));
    }

    #[Test]
    public function emptyInstructionsMeanNone(): void
    {
        self::assertNull((new Validator())->instructions(null));
        self::assertNull((new Validator())->instructions("  \n "));
    }

    #[Test]
    public function instructionsAreTrimmed(): void
    {
        self::assertSame('Answer in Dutch.', (new Validator())->instructions("\nAnswer in Dutch. "));
    }

    #[Test]
    public function aWelcomeWithNothingInItMeansNone(): void
    {
        self::assertNull((new Validator())->welcome([]));
        self::assertNull((new Validator())->welcome(['title' => ' ', 'text' => '', 'starters' => " \n \n"]));
    }

    #[Test]
    public function aWelcomeIsTrimmedAndTheStartersComeOnePerLine(): void
    {
        self::assertSame(
            ['title' => 'Spring', 'text' => '', 'starters' => ['Set the price', 'List the red gears']],
            (new Validator())->welcome([
                'title' => ' Spring ', 'starters' => " Set the price \r\n\n List the red gears\n",
            ])
        );
    }

    #[Test]
    public function aWelcomeTakesStartersAsAListToo(): void
    {
        self::assertSame(['a', 'b'], (new Validator())->welcome(['starters' => ['a', ' ', 'b']])['starters']);
    }

    #[Test]
    public function tooManyStartersAreRefused(): void
    {
        $this->expectException(LocalizedException::class);

        (new Validator())->welcome(['starters' => array_fill(0, Validator::MAX_STARTERS + 1, 'x')]);
    }

    #[Test]
    public function aTooLongStarterTitleOrTextIsRefused(): void
    {
        foreach ([
            ['starters' => [str_repeat('a', Validator::MAX_STARTER_LENGTH + 1)]],
            ['title' => str_repeat('a', Validator::MAX_WELCOME_TITLE_LENGTH + 1)],
            ['text' => str_repeat('a', Validator::MAX_WELCOME_TEXT_LENGTH + 1)],
        ] as $welcome) {
            try {
                (new Validator())->welcome($welcome);
                self::fail('A welcome that is too long was accepted');
            } catch (LocalizedException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function tooLongInstructionsAreRefused(): void
    {
        $this->expectException(LocalizedException::class);

        (new Validator())->instructions(str_repeat('a', ProjectContext::MAX_LENGTH + 1));
    }
}
