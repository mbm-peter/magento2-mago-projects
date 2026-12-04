# Mago Projects

Projects for the Mago admin assistant (`madebymouses/magento2-mago-projects`): group chats into projects,
archive them, and give a project its own instructions. It is an add-on to `mago-assistant/magento2-mago`
and changes nothing in it: it registers with the seams that core publishes (see core's `docs/extending.md`).

## What it uses from core

| Core seam | Used for |
| --- | --- |
| `Api\Conversation\ConversationPolicyInterface` | Archived chats are hidden from the history and cannot be continued |
| `Api\Ai\PromptContributorInterface` | The instructions of a chat's project go into its prompt |
| `Api\Config\RepositoryInterface` | Mago must be enabled |
| `Api\PanelConfigProviderInterface` | Later: publishes `expandUrl` so the panel's expand button opens the workspace |

Needs a core release that contains these seams.

## Data

Two tables, both owned by this package. Core's `mago_conversation` is never altered.

- `mago_project`: owner, name, instructions, `archived_at`.
- `mago_conversation_state`: `conversation_id` (foreign key to core, `ON DELETE CASCADE`), `project_id`, `archived_at`.
  A conversation without a row is a plain, active chat.

Removing the package leaves the tables and does nothing else: every chat shows again as a normal chat.
A project that still owns chats cannot be deleted by the database alone; deleting goes through the repository,
which deletes each chat through core so its stored prompts are scrubbed.

An archived chat (its own `archived_at`, or its project's) stays hidden and read-only even if the setting is
switched off again.

## Setting

`Stores > Configuration > Mago Assistant > Projects > Enable Projects` (`mago/projects/enabled`), off by default.
The ACL resource is `MadeByMouses_MagoProjects::projects`.

## Status

Built so far: setting, ACL, tables, the archive policy, the prompt contributor, and the project and chat-assignment repositories. Not built yet: the admin
endpoints, the workspace page and the menu entry.

## Tests

From a Magento install that has the package path-linked:

    docker compose run --rm cli bash -c '/var/www/var/rt.sh extensions/magento2-mago-projects/Test/Unit'

## Checking against the database

`Test/Integration/db-flow.php` runs the repositories, the policy and the instruction reader against the real
schema inside one transaction that is always rolled back, and prints PASS or FAIL per rule (ownership, archive
rules, the foreign keys, delete, and that a move or archive leaves the retention clock alone).
