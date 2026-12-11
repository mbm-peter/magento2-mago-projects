<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Conversation;

use MadeByMouses\MagoProjects\Model\Conversation\ProjectChatsPolicy;
use MadeByMouses\MagoProjects\Model\Feature;
use MadeByMouses\MagoProjects\Model\Project\StateReader;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ProjectChatsPolicyTest extends TestCase
{
    /**
     * @param int[] $inProject
     */
    private function policy(array $inProject, bool $enabled = true): ProjectChatsPolicy
    {
        $state = $this->createStub(StateReader::class);
        $state->method('inProjectAmong')->willReturnCallback(
            static fn (array $ids): array => array_values(array_intersect($ids, $inProject))
        );
        $feature = $this->createStub(Feature::class);
        $feature->method('isEnabled')->willReturn($enabled);

        return new ProjectChatsPolicy($state, $feature);
    }

    #[Test]
    public function chatsInAProjectAreLeftOutOfTheList(): void
    {
        self::assertSame([1, 3], $this->policy([2, 4])->filterListed([1, 2, 3], 7));
    }

    #[Test]
    public function chatsOutsideProjectsStayListed(): void
    {
        self::assertSame([5, 6], $this->policy([])->filterListed([5, 6], 7));
    }

    #[Test]
    public function withProjectsSwitchedOffEveryChatIsListed(): void
    {
        self::assertSame([1, 2, 3], $this->policy([2], false)->filterListed([1, 2, 3], 7));
    }

    #[Test]
    public function aChatInAProjectCanStillBeContinued(): void
    {
        $this->policy([9])->assertWritable(9, 7);

        $this->addToAssertionCount(1);
    }
}
