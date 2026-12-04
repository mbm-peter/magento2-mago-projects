<?php
// Exercises the projects package against the real schema inside one transaction that is always rolled back.
// Not a PHPUnit test: it needs a Magento install with the package enabled and writes (then rolls back) rows
// in that install's database. Run it from the install:
//     docker compose run --rm cli php /var/www/extensions/magento2-mago-projects/Test/Integration/db-flow.php
use MadeByMouses\MagoProjects\Api\ConversationAssignmentInterface;
use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use MadeByMouses\MagoProjects\Model\Project\StateReader;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MagoAssistant\Mago\Api\Conversation\ConversationNotWritableException;
use MagoAssistant\Mago\Api\Conversation\ConversationPolicyInterface;
use MagoAssistant\Mago\Api\ConversationRepositoryInterface;

require '/var/www/app/bootstrap.php';
$om = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');

$results = [];
$check = function (string $name, bool $ok, string $extra = '') use (&$results) {
    $results[] = ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok || $extra === '' ? '' : ' ' . $extra);
};
$throws = function (callable $fn, string $class): bool {
    try {
        $fn();
    } catch (\Throwable $e) {
        return $e instanceof $class;
    }
    return false;
};
$ids = fn (array $rows): array => array_map('intval', array_column($rows, 'entity_id'));

$res = $om->get(ResourceConnection::class);
$db = $res->getConnection();
$projects = $om->get(ProjectRepositoryInterface::class);
$assign = $om->get(ConversationAssignmentInterface::class);
$convs = $om->get(ConversationRepositoryInterface::class);
$policy = $om->get(ConversationPolicyInterface::class);
$reader = $om->get(StateReader::class);
$count = fn (string $t): int => (int)$db->fetchOne('select count(*) from ' . $res->getTableName($t));
$before = [$count('mago_project'), $count('mago_conversation_state'), $count('mago_conversation')];

$ME = 987654;
$OTHER = 987655;

$db->beginTransaction();
try {
    $pid = $projects->create($ME, '  Spring sale ', "  Answer in Dutch.  ");
    $p = $projects->getByIdForOwner($pid, $ME);
    $check('create trims name and instructions', $p['name'] === 'Spring sale' && $p['instructions'] === 'Answer in Dutch.' && $p['archived_at'] === null);
    $check('a foreign owner cannot read the project', $throws(fn () => $projects->getByIdForOwner($pid, $OTHER), NoSuchEntityException::class));
    $check('an empty name is refused', $throws(fn () => $projects->create($ME, '  '), LocalizedException::class));
    $check('a foreign owner cannot update', $throws(fn () => $projects->update($pid, $OTHER, 'x', null), NoSuchEntityException::class));
    $projects->update($pid, $ME, 'Spring sale 2', '');
    $p = $projects->getByIdForOwner($pid, $ME);
    $check('update changes the name and clears empty instructions', $p['name'] === 'Spring sale 2' && $p['instructions'] === null);
    $projects->update($pid, $ME, 'Spring sale', 'Answer in Dutch.');

    $a = $convs->create($ME, 'Chat A');
    $b = $convs->create($ME, 'Chat B');
    $c = $convs->create($OTHER, 'Chat C');
    $old = '2020-01-02 03:04:05';
    $db->query('SET @OLD = ?', [$old]);
    $db->query('UPDATE ' . $res->getTableName('mago_conversation') . ' SET updated_at = ? WHERE entity_id IN (?, ?)', [$old, $a, $b]);
    $stamp = fn (int $id): string => (string)$db->fetchOne('select updated_at from ' . $res->getTableName('mago_conversation') . ' where entity_id = ' . $id);

    $assign->moveToProject($a, $ME, $pid);
    $check('a chat moves into the project', $ids($assign->getList($ME, $pid)) === [$a]);
    $check('the other chat is in no project', $ids($assign->getList($ME, null)) === [$b]);
    $check('chat_count counts the chat', (int)$projects->getListByOwner($ME)[0]['chat_count'] === 1);
    $check('a chat that is not theirs cannot be moved', $throws(fn () => $assign->moveToProject($c, $ME, $pid), NoSuchEntityException::class));
    $check('a foreign project cannot be used', $throws(fn () => $assign->moveToProject($a, $OTHER, $pid), NoSuchEntityException::class));
    $check('a missing project cannot be used', $throws(fn () => $assign->moveToProject($b, $ME, 99999999), NoSuchEntityException::class));
    $check('the listing of another admin shows nothing of ours', $assign->getList($OTHER, null) !== [] && !in_array($a, $ids($assign->getList($OTHER, null)), true));

    // archive a single chat
    $assign->archive($b, $ME);
    $check('an archived chat leaves the active list', $ids($assign->getList($ME, null)) === []);
    $check('an archived chat is in the archived list', $ids($assign->getList($ME, null, true)) === [$b]);
    $check('the policy hides an archived chat', $policy->filterListed([$a, $b, $c], $ME) === [$a, $c]);
    $check('the policy refuses to write to an archived chat', $throws(fn () => $policy->assertWritable($b, $ME), ConversationNotWritableException::class));
    $policy->assertWritable($a, $ME);
    $assign->unarchive($b, $ME);
    $check('unarchive brings it back and drops the empty state row', $ids($assign->getList($ME, null)) === [$b]
        && (int)$db->fetchOne('select count(*) from ' . $res->getTableName('mago_conversation_state') . ' where conversation_id = ' . $b) === 0);

    // archive the project
    $check('a foreign owner cannot archive', $throws(fn () => $projects->archive($pid, $OTHER), NoSuchEntityException::class));
    $projects->archive($pid, $ME);
    $check('a project archived hides its chats from the policy', $policy->filterListed([$a, $b], $ME) === [$b]);
    $check('the chats of an archived project are in the archived list', $ids($assign->getList($ME, $pid, true)) === [$a]);
    $check('an archived project lists as archived', count($projects->getListByOwner($ME, true)) === 1 && $projects->getListByOwner($ME) === []);
    $check('a chat cannot be moved into an archived project', $throws(fn () => $assign->moveToProject($b, $ME, $pid), LocalizedException::class));
    $check('the policy refuses to write to a chat of an archived project', $throws(fn () => $policy->assertWritable($a, $ME), ConversationNotWritableException::class));
    $check('the chat itself carries no archived_at', $db->fetchOne('select count(*) from ' . $res->getTableName('mago_conversation_state') . ' where conversation_id = ' . $a . ' and archived_at is not null') == 0);
    $projects->unarchive($pid, $ME);
    $check('restoring the project restores the chats', $policy->filterListed([$a, $b], $ME) === [$a, $b]);
    $check('instructions are read for the owner only', $reader->instructionsOf($a, $ME) === 'Answer in Dutch.' && $reader->instructionsOf($a, $OTHER) === null && $reader->instructionsOf($b, $ME) === null);

    $check('moving and archiving left the retention clock alone', $stamp($a) === $old && $stamp($b) === $old, $stamp($a) . ' ' . $stamp($b));

    // delete rules
    $check('an active project cannot be deleted', $throws(fn () => $projects->delete($pid, $ME), LocalizedException::class));
    $projects->archive($pid, $ME);
    $check('a foreign owner cannot delete', $throws(fn () => $projects->delete($pid, $OTHER), NoSuchEntityException::class));
    $deleted = $projects->delete($pid, $ME);
    $check('delete removes the project and reports its chats', $deleted === 1);
    $check('the chat of the project is gone, the others stay', !in_array($a, $ids($assign->getList($ME, null)), true)
        && $throws(fn () => $convs->getByIdForUser($a, $ME), \InvalidArgumentException::class)
        && $ids($assign->getList($ME, null)) === [$b]);
    $check('the project row and its state are gone', $throws(fn () => $projects->getByIdForOwner($pid, $ME), NoSuchEntityException::class)
        && $count('mago_conversation_state') === $before[1]);

    // the database alone cannot remove a project that owns chats
    $pid2 = $projects->create($ME, 'Second');
    $d = $convs->create($ME, 'Chat D');
    $assign->moveToProject($d, $ME, $pid2);
    $refused = false;
    try {
        $db->delete($res->getTableName('mago_project'), ['entity_id = ?' => $pid2]);
    } catch (\Throwable $e) {
        $refused = true;
    }
    $check('the foreign key refuses a project delete while it owns chats', $refused);
    $projects->archive($pid2, $ME);
    $check('the repository delete removes it with its chat', $projects->delete($pid2, $ME) === 1
        && $throws(fn () => $convs->getByIdForUser($d, $ME), \InvalidArgumentException::class));

    // a chat deleted through Mago takes its state row along (cascade)
    $assign->archive($b, $ME);
    $convs->delete($b, $ME);
    $check('deleting a chat removes its state row', $count('mago_conversation_state') === $before[1]);
} catch (\Throwable $e) {
    $results[] = 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
} finally {
    $db->rollBack();
}

$after = [$count('mago_project'), $count('mago_conversation_state'), $count('mago_conversation')];
$results[] = ($before === $after ? 'PASS' : 'FAIL') . ' rolled back: before ' . json_encode($before) . ' after ' . json_encode($after);
echo implode(PHP_EOL, $results), PHP_EOL;
