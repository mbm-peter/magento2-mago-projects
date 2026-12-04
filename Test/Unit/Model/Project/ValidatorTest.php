<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Project;

use MadeByMouses\MagoProjects\Model\Project\Validator;
use MadeByMouses\MagoProjects\Model\Prompt\ProjectInstructions;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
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

        (new Validator())->instructions(str_repeat('a', ProjectInstructions::MAX_LENGTH + 1));
    }
}
