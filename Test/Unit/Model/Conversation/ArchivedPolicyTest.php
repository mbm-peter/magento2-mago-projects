<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Conversation;

use MadeByMouses\MagoProjects\Model\Conversation\ArchivedPolicy;
use MadeByMouses\MagoProjects\Model\Project\StateReader;
use MagoAssistant\Mago\Api\Conversation\ConversationNotWritableException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ArchivedPolicyTest extends TestCase
{
    /**
     * @param int[] $archived
     */
    private function policy(array $archived): ArchivedPolicy
    {
        $state = $this->createStub(StateReader::class);
        $state->method('archivedAmong')->willReturnCallback(
            static fn (array $ids): array => array_values(array_intersect($ids, $archived))
        );

        return new ArchivedPolicy($state);
    }

    #[Test]
    public function archivedConversationsAreLeftOutOfTheList(): void
    {
        self::assertSame([1, 3], $this->policy([2, 4])->filterListed([1, 2, 3], 7));
    }

    #[Test]
    public function nothingArchivedLeavesTheListAsItWas(): void
    {
        self::assertSame([5, 6], $this->policy([])->filterListed([5, 6], 7));
    }

    #[Test]
    public function anEmptyListStaysEmpty(): void
    {
        self::assertSame([], $this->policy([1])->filterListed([], 7));
    }

    #[Test]
    public function anArchivedConversationCannotBeContinued(): void
    {
        $this->expectException(ConversationNotWritableException::class);

        $this->policy([9])->assertWritable(9, 7);
    }

    #[Test]
    public function anActiveConversationCanBeContinued(): void
    {
        $this->policy([9])->assertWritable(8, 7);

        $this->addToAssertionCount(1);
    }
}
