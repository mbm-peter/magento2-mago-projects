<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Welcome;

use MadeByMouses\MagoProjects\Model\Project\Validator;
use MadeByMouses\MagoProjects\Model\Welcome\Generator;
use Magento\Framework\Exception\LocalizedException;
use MagoAssistant\Mago\Api\ChatServiceInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class GeneratorTest extends TestCase
{
    /** @var array<int, array<string, mixed>> what was sent to the chat service */
    private array $sent = [];

    /**
     * @param array<string, mixed> $response
     */
    private function generator(array $response): Generator
    {
        $this->sent = [];
        $chat = $this->createStub(ChatServiceInterface::class);
        $chat->method('processMessage')->willReturnCallback(
            function (array $messages, ?int $conversationId, ?int $adminUserId) use ($response): array {
                $this->sent[] = ['messages' => $messages, 'conversation' => $conversationId, 'admin' => $adminUserId];

                return $response;
            }
        );

        return new Generator($chat, new Validator(), $this->createStub(LoggerInterface::class));
    }

    #[Test]
    public function aTitleComesOutOfTheTagsWithoutQuotes(): void
    {
        $generator = $this->generator(['content' => "Sure!\n<welcome>\"Ready for the spring sale?\"</welcome>", 'tool_calls' => []]);

        self::assertSame(
            'Ready for the spring sale?',
            $generator->generate('title', 'Spring sale', 'Answer in Dutch.', [], 7)
        );
    }

    #[Test]
    public function theProjectGoesToTheModelAsAPlainMessageWithoutAConversation(): void
    {
        $generator = $this->generator(['content' => '<welcome>Hi</welcome>', 'tool_calls' => []]);

        $generator->generate('title', 'Spring sale', 'Answer in Dutch.', ['text' => 'About prices'], 7);

        self::assertNull($this->sent[0]['conversation']);
        self::assertSame(7, $this->sent[0]['admin']);
        $prompt = $this->sent[0]['messages'][0]['content'];
        self::assertSame('user', $this->sent[0]['messages'][0]['role']);
        self::assertStringContainsString('Project name: Spring sale', $prompt);
        self::assertStringContainsString('Answer in Dutch.', $prompt);
        self::assertStringContainsString("Welcome text already chosen:\nAbout prices", $prompt);
        self::assertStringNotContainsString('Welcome title already chosen', $prompt);
    }

    #[Test]
    public function startersLoseTheirBulletsAndNumbersAndAreCapped(): void
    {
        $lines = "1. First\n- Second\n* \"Third\"\n\n4) Fourth\n5. Fifth\n6. Sixth\n7. Seventh";
        $generator = $this->generator(['content' => "<welcome>$lines</welcome>", 'tool_calls' => []]);

        self::assertSame(
            "First\nSecond\nThird\nFourth\nFifth\nSixth",
            $generator->generate('starters', 'Spring sale', null, [], 7)
        );
    }

    #[Test]
    public function aFailureSentenceWithoutTagsIsNotASuggestion(): void
    {
        $generator = $this->generator(['content' => 'Something went wrong (ref 1234).', 'tool_calls' => []]);

        $this->expectException(LocalizedException::class);

        $generator->generate('title', 'Spring sale', null, [], 7);
    }

    #[Test]
    public function aModelReplyWithoutTagsIsTheAnswerWhenItCarriesTokenUsage(): void
    {
        $generator = $this->generator([
            'content' => "\"Welkom! Samen maken we de lentecollectie klaar.\"",
            'tool_calls' => [],
            'usage' => ['total_tokens' => 120],
        ]);

        self::assertSame(
            'Welkom! Samen maken we de lentecollectie klaar.',
            $generator->generate('title', 'Spring sale', null, [], 7)
        );
    }

    #[Test]
    public function aToolCallOrAConfirmationIsNotASuggestion(): void
    {
        foreach ([['tool_calls' => [['id' => 'x']]], ['tool_calls' => [], 'pending_confirmation' => true]] as $extra) {
            $generator = $this->generator(['content' => '<welcome>Hi</welcome>'] + $extra);
            try {
                $generator->generate('title', 'Spring sale', null, [], 7);
                self::fail('A reply that wanted a tool was accepted');
            } catch (LocalizedException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function aSuggestionOverTheLimitIsRefusedLikeASave(): void
    {
        $long = str_repeat('a', Validator::MAX_WELCOME_TITLE_LENGTH + 1);
        $generator = $this->generator(['content' => "<welcome>$long</welcome>", 'tool_calls' => []]);

        $this->expectException(LocalizedException::class);

        $generator->generate('title', 'Spring sale', null, [], 7);
    }

    #[Test]
    public function aProjectWithoutANameOrAnUnknownPartNeverReachesTheModel(): void
    {
        $generator = $this->generator(['content' => '<welcome>Hi</welcome>', 'tool_calls' => []]);

        foreach ([['title', ' '], ['colour', 'Spring sale']] as [$part, $name]) {
            try {
                $generator->generate($part, $name, null, [], 7);
                self::fail('A call that cannot be answered went to the model');
            } catch (LocalizedException) {
                $this->addToAssertionCount(1);
            }
        }
        self::assertSame([], $this->sent);
    }
}
