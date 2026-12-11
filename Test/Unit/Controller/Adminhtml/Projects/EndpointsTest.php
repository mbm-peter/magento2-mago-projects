<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Api\ConversationAssignmentInterface;
use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\Archive;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\ArchiveChat;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\AssignChat;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\Conversations;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\Delete;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\GenerateWelcome;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\Index;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\Rail;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\RenameChat;
use MadeByMouses\MagoProjects\Model\Project\Validator;
use MadeByMouses\MagoProjects\Model\Welcome\Generator;
use MagoAssistant\Mago\Api\ChatServiceInterface;
use MagoAssistant\Mago\Api\ConversationRepositoryInterface;
use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\Save;
use MadeByMouses\MagoProjects\Model\Project\Presenter;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\LoggerInterface;

final class EndpointsTest extends ProjectsActionTestCase
{
    private const ROW = [
        'entity_id' => '3', 'owner_admin_user_id' => '7', 'name' => 'Spring sale', 'instructions' => null,
        'archived_at' => null, 'created_at' => 'x', 'updated_at' => '2026-01-01 00:00:00', 'chat_count' => '2',
    ];

    #[Test]
    public function aRequestWithoutASignedInAdminIsRefusedBeforeAnythingRuns(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::never())->method('getListByOwner');

        (new Index(...$this->arguments([], null), ...[$projects, new Presenter()]))->execute();

        self::assertSame(['You are not signed in.'], array_column($this->responses, 'error'));
    }

    #[Test]
    public function indexListsTheProjectsOfTheSignedInAdminInTheAnswerShape(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('getListByOwner')->with(self::ADMIN_USER_ID, false)
            ->willReturn([self::ROW]);

        (new Index(...$this->arguments(), ...[$projects, new Presenter()]))->execute();

        self::assertSame([[
            'projects' => [[
                'id' => 3, 'name' => 'Spring sale', 'instructions' => '', 'addons' => [],
                'welcome' => ['title' => '', 'text' => '', 'starters' => []], 'archived' => false,
                'chat_count' => 2, 'updated_at' => '2026-01-01 00:00:00',
            ]],
        ]], $this->responses);
    }

    #[Test]
    public function indexAsksForArchivedProjectsWhenToldTo(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('getListByOwner')->with(self::ADMIN_USER_ID, true)->willReturn([]);

        (new Index(...$this->arguments(['archived' => '1']), ...[$projects, new Presenter()]))->execute();

        self::assertSame([['projects' => []]], $this->responses);
    }

    #[Test]
    public function theAdminIsNeverTakenFromTheRequest(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('getListByOwner')->with(self::ADMIN_USER_ID, false)->willReturn([]);

        (new Index(...$this->arguments(['admin_user_id' => '999', 'owner_admin_user_id' => '999']), ...[$projects, new Presenter()]))
            ->execute();

        self::assertSame([['projects' => []]], $this->responses);
    }

    #[Test]
    public function conversationsOfAProjectThatIsNotTheirsIsAnErrorNotAnEmptyList(): void
    {
        $projects = $this->createStub(ProjectRepositoryInterface::class);
        $projects->method('getByIdForOwner')->willThrowException(new NoSuchEntityException(__('This project does not exist.')));
        $assignment = $this->createMock(ConversationAssignmentInterface::class);
        $assignment->expects(self::never())->method('getList');

        (new Conversations(...$this->arguments(['project_id' => '3']), ...[$assignment, $projects, new Presenter()]))
            ->execute();

        self::assertSame([['error' => 'This project does not exist.']], $this->responses);
    }

    #[Test]
    public function conversationsWithoutAProjectIdListTheChatsInNoProject(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::never())->method('getByIdForOwner');
        $assignment = $this->createMock(ConversationAssignmentInterface::class);
        $assignment->expects(self::once())->method('getList')->with(self::ADMIN_USER_ID, null, false)->willReturn([
            ['entity_id' => 5, 'title' => 'Hello', 'updated_at' => 'u', 'project_id' => null],
        ]);

        (new Conversations(...$this->arguments(), ...[$assignment, $projects, new Presenter()]))->execute();

        self::assertSame([['conversations' => [['id' => 5, 'title' => 'Hello', 'updated_at' => 'u', 'project_id' => null]]]], $this->responses);
    }

    #[Test]
    public function railAnswersEverythingTheRailDrawsInOneGo(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->method('getListByOwner')->willReturnCallback(
            static fn (int $admin, bool $archived): array => $archived
                ? [array_merge(self::ROW, ['entity_id' => '8', 'name' => 'Old', 'archived_at' => 'x'])]
                : [self::ROW]
        );
        $projects->expects(self::never())->method('getByIdForOwner');
        $assignment = $this->createMock(ConversationAssignmentInterface::class);
        $assignment->method('getList')->willReturnCallback(
            static fn (int $admin, ?int $project, bool $archived): array => [[
                'entity_id' => $archived ? 40 : ($project ?? 11), 'title' => 'T', 'updated_at' => 'u', 'project_id' => $project,
            ]]
        );

        (new Rail(...$this->arguments(), ...[$assignment, $projects, new Presenter()]))->execute();

        self::assertCount(1, $this->responses);
        $answer = $this->responses[0];
        self::assertSame([3, null], array_map(static fn (array $g) => $g['project']['id'] ?? null, $answer['groups']));
        self::assertSame([3], array_column($answer['groups'][0]['chats'], 'id'));
        self::assertSame([11], array_column($answer['groups'][1]['chats'], 'id'));
        self::assertSame([8], array_column($answer['archived']['projects'], 'id'));
        self::assertSame([40], array_column($answer['archived']['chats'], 'id'));
    }

    #[Test]
    public function theReadOnlyEndpointsGiveUpTheSessionLockAndTheOthersKeepIt(): void
    {
        $projects = $this->createStub(ProjectRepositoryInterface::class);
        $assignment = $this->createStub(ConversationAssignmentInterface::class);

        $this->session->expects(self::exactly(3))->method('writeClose');
        (new Index(...$this->arguments(), ...[$projects, new Presenter()]))->execute();
        (new Conversations(...$this->arguments(), ...[$assignment, $projects, new Presenter()]))->execute();
        (new Rail(...$this->arguments(), ...[$assignment, $projects, new Presenter()]))->execute();

        // An endpoint that writes does not close it (and none closes it for a request that is refused)
        $writer = $this->createMock(ProjectRepositoryInterface::class);
        (new Archive(...$this->arguments(['project_id' => '3']), ...[$writer]))->execute();
        (new Index(...$this->arguments([], null), ...[$projects, new Presenter()]))->execute();
    }

    #[Test]
    public function saveCreatesWhenThereIsNoProjectId(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('create')->with(self::ADMIN_USER_ID, 'Spring sale', 'Dutch')->willReturn(3);
        $projects->expects(self::never())->method('update');
        $projects->method('getByIdForOwner')->with(3, self::ADMIN_USER_ID)->willReturn(self::ROW);

        (new Save(...$this->arguments(['name' => 'Spring sale', 'instructions' => 'Dutch']), ...[$projects, new Presenter()]))
            ->execute();

        self::assertSame(3, $this->responses[0]['project']['id']);
    }

    #[Test]
    public function saveUpdatesWhenThereIsAProjectId(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('update')->with(3, self::ADMIN_USER_ID, 'New', '');
        $projects->expects(self::never())->method('create');
        $projects->method('getByIdForOwner')->willReturn(self::ROW);

        (new Save(...$this->arguments(['project_id' => '3', 'name' => 'New']), ...[$projects, new Presenter()]))->execute();

        self::assertArrayHasKey('project', $this->responses[0]);
    }

    #[Test]
    public function saveHandsTheAddonsOverAndLeavesThemAloneWhenNoneAreSent(): void
    {
        $seen = [];
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->method('update')->willReturnCallback(
            function (int $id, int $admin, string $name, ?string $instructions, ?array $addons = null) use (&$seen): void {
                $seen[] = $addons;
            }
        );
        $projects->method('getByIdForOwner')->willReturn(self::ROW);

        foreach (['b2b,seo', '', null] as $sent) {
            $params = ['project_id' => '3', 'name' => 'New'] + ($sent === null ? [] : ['addons' => $sent]);
            (new Save(...$this->arguments($params), ...[$projects, new Presenter()]))->execute();
        }

        self::assertSame([['b2b', 'seo'], [], null], $seen);
    }

    #[Test]
    public function saveHandsTheWelcomeOverAndLeavesItAloneWhenNoneIsSent(): void
    {
        $seen = [];
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->method('update')->willReturnCallback(
            function (int $id, int $admin, string $name, ?string $instructions, ?array $addons = null, ?array $welcome = null) use (&$seen): void {
                $seen[] = $welcome;
            }
        );
        $projects->method('getByIdForOwner')->willReturn(self::ROW);

        $sent = ['welcome_title' => 'Spring', 'welcome_text' => 'Hello', 'welcome_starters' => "One\nTwo"];
        foreach ([$sent, ['welcome_title' => ''], []] as $welcome) {
            $params = ['project_id' => '3', 'name' => 'New'] + $welcome;
            (new Save(...$this->arguments($params), ...[$projects, new Presenter()]))->execute();
        }

        self::assertSame([
            ['title' => 'Spring', 'text' => 'Hello', 'starters' => "One\nTwo"],
            ['title' => '', 'text' => '', 'starters' => ''],
            null,
        ], $seen);
    }

    #[Test]
    public function generateWelcomeHandsTheFormToTheGeneratorAndAnswersTheSuggestion(): void
    {
        $chat = $this->createStub(ChatServiceInterface::class);
        $chat->method('processMessage')->willReturn(['content' => '<welcome>Ready?</welcome>', 'tool_calls' => []]);
        $params = ['part' => 'title', 'name' => 'Spring sale', 'instructions' => 'Dutch', 'welcome_text' => 'About prices'];

        (new GenerateWelcome(...$this->arguments($params), ...[new Generator($chat, new Validator(), $this->createStub(LoggerInterface::class))]))->execute();

        self::assertSame([['value' => 'Ready?']], $this->responses);
    }

    #[Test]
    public function generateWelcomeAnswersAMessageTheAdminCanReadWhenThereIsNoSuggestion(): void
    {
        $chat = $this->createStub(ChatServiceInterface::class);
        $chat->method('processMessage')->willReturn(['content' => 'Something went wrong.', 'tool_calls' => []]);

        (new GenerateWelcome(...$this->arguments(['part' => 'title', 'name' => 'Spring']), ...[new Generator($chat, new Validator(), $this->createStub(LoggerInterface::class))]))
            ->execute();

        self::assertSame([['error' => 'Mago did not come up with a suggestion. Try again.']], $this->responses);
    }

    #[Test]
    public function aValidationMessageReachesTheAdminAsIs(): void
    {
        $projects = $this->createStub(ProjectRepositoryInterface::class);
        $projects->method('create')->willThrowException(new LocalizedException(__('A project needs a name.')));

        (new Save(...$this->arguments(['name' => ' ']), ...[$projects, new Presenter()]))->execute();

        self::assertSame([['error' => 'A project needs a name.']], $this->responses);
    }

    #[Test]
    public function anUnexpectedFailureIsLoggedAndNotShown(): void
    {
        $projects = $this->createStub(ProjectRepositoryInterface::class);
        $projects->method('getListByOwner')->willThrowException(new \RuntimeException('SQLSTATE secret detail'));
        $this->logger->expects(self::once())->method('error')->with(self::stringContains('secret detail'));

        (new Index(...$this->arguments(), ...[$projects, new Presenter()]))->execute();

        self::assertSame([['error' => 'Something went wrong. Try again.']], $this->responses);
    }

    #[Test]
    public function archiveArchivesByDefaultAndRestoresWithArchivedZero(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('archive')->with(3, self::ADMIN_USER_ID);
        (new Archive(...$this->arguments(['project_id' => '3']), ...[$projects]))->execute();

        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('unarchive')->with(3, self::ADMIN_USER_ID);
        $projects->expects(self::never())->method('archive');
        (new Archive(...$this->arguments(['project_id' => '3', 'archived' => '0']), ...[$projects]))->execute();

        self::assertSame([['success' => true], ['success' => true]], $this->responses);
    }

    #[Test]
    public function aMissingIdIsAnErrorAndTouchesNothing(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::never())->method('archive');
        $projects->expects(self::never())->method('delete');

        (new Archive(...$this->arguments(), ...[$projects]))->execute();
        (new Delete(...$this->arguments(), ...[$projects]))->execute();

        self::assertSame(
            [['error' => 'The request is missing "project_id".'], ['error' => 'The request is missing "project_id".']],
            $this->responses
        );
    }

    #[Test]
    public function deleteReportsHowManyChatsWentWithTheProject(): void
    {
        $projects = $this->createMock(ProjectRepositoryInterface::class);
        $projects->expects(self::once())->method('delete')->with(3, self::ADMIN_USER_ID)->willReturn(4);

        (new Delete(...$this->arguments(['project_id' => '3']), ...[$projects]))->execute();

        self::assertSame([['success' => true, 'deleted_chats' => 4]], $this->responses);
    }

    #[Test]
    public function assignChatMovesIntoAProjectAndOutOfAllWithNoProjectId(): void
    {
        $assignment = $this->createMock(ConversationAssignmentInterface::class);
        $assignment->expects(self::exactly(2))->method('moveToProject')->willReturnCallback(
            function (int $chat, int $admin, ?int $project): void {
                self::assertContains([$chat, $admin, $project], [[5, self::ADMIN_USER_ID, 3], [5, self::ADMIN_USER_ID, null]]);
            }
        );

        (new AssignChat(...$this->arguments(['conversation_id' => '5', 'project_id' => '3']), ...[$assignment]))->execute();
        (new AssignChat(...$this->arguments(['conversation_id' => '5', 'project_id' => '0']), ...[$assignment]))->execute();

        self::assertSame([['success' => true], ['success' => true]], $this->responses);
    }

    #[Test]
    public function archiveChatArchivesByDefaultAndRestoresWithArchivedZero(): void
    {
        $assignment = $this->createMock(ConversationAssignmentInterface::class);
        $assignment->expects(self::once())->method('archive')->with(5, self::ADMIN_USER_ID);
        (new ArchiveChat(...$this->arguments(['conversation_id' => '5']), ...[$assignment]))->execute();

        $assignment = $this->createMock(ConversationAssignmentInterface::class);
        $assignment->expects(self::once())->method('unarchive')->with(5, self::ADMIN_USER_ID);
        (new ArchiveChat(...$this->arguments(['conversation_id' => '5', 'archived' => '0']), ...[$assignment]))->execute();

        self::assertSame([['success' => true], ['success' => true]], $this->responses);
    }

    #[Test]
    public function renamingAChatChecksOwnershipThenStoresTheCleanTitle(): void
    {
        $conversations = $this->createMock(ConversationRepositoryInterface::class);
        $conversations->expects(self::once())->method('getByIdForUser')->with(5, self::ADMIN_USER_ID)->willReturn([]);
        $conversations->expects(self::once())->method('updateTitle')->with(5, 'Spring VAT question');

        (new RenameChat(
            ...$this->arguments(['conversation_id' => '5', 'title' => "  Spring\n  VAT question "]),
            ...[$conversations, new Validator()]
        ))->execute();

        self::assertSame([['success' => true, 'title' => 'Spring VAT question']], $this->responses);
    }

    #[Test]
    public function renamingAChatThatIsNotTheirsChangesNothing(): void
    {
        $conversations = $this->createMock(ConversationRepositoryInterface::class);
        $conversations->method('getByIdForUser')->willThrowException(new \InvalidArgumentException('not yours'));
        $conversations->expects(self::never())->method('updateTitle');

        (new RenameChat(
            ...$this->arguments(['conversation_id' => '5', 'title' => 'Mine now']),
            ...[$conversations, new Validator()]
        ))->execute();

        self::assertSame([['error' => 'This chat does not exist.']], $this->responses);
    }

    #[Test]
    public function renamingToAnEmptyTitleIsRefusedBeforeAnythingIsLoaded(): void
    {
        $conversations = $this->createMock(ConversationRepositoryInterface::class);
        $conversations->expects(self::never())->method('getByIdForUser');
        $conversations->expects(self::never())->method('updateTitle');

        (new RenameChat(
            ...$this->arguments(['conversation_id' => '5', 'title' => " \n "]),
            ...[$conversations, new Validator()]
        ))->execute();

        self::assertSame([['error' => 'A chat needs a title.']], $this->responses);
    }
}
