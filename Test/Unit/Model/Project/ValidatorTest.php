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
    public function tooLongInstructionsAreRefused(): void
    {
        $this->expectException(LocalizedException::class);

        (new Validator())->instructions(str_repeat('a', ProjectContext::MAX_LENGTH + 1));
    }
}
