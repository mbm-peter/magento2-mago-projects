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

## Endpoints

Admin JSON endpoints under `mago_projects/projects/`, ACL `MadeByMouses_MagoProjects::projects`. They answer the
data on success and `{"error": "..."}` on a failure, and `{"error": "Projects are not enabled."}` while the setting
is off (a plugin on `AbstractProjectsAction`). The administrator always comes from the session, never from the request.

| Endpoint | Method | Parameters | Answer |
| --- | --- | --- | --- |
| `index` | GET | `archived=1` for archived projects | `projects[]`: `id`, `name`, `instructions`, `archived`, `chat_count`, `updated_at` |
| `conversations` | GET | `project_id` (none: chats in no project), `archived=1` | `conversations[]`: `id`, `title`, `updated_at`, `project_id` |
| `save` | POST | `project_id` (none: create), `name`, `instructions` | `project` |
| `archive` | POST | `project_id`, `archived=0` to restore | `success` |
| `delete` | POST | `project_id` (archived projects only) | `success`, `deleted_chats` |
| `assignChat` | POST | `conversation_id`, `project_id` (none or 0: out of every project) | `success` |
| `archiveChat` | POST | `conversation_id`, `archived=0` to restore | `success` |

## Status

Built so far: setting, ACL, tables, the archive policy, the prompt contributor, the repositories and the endpoints.
Not built yet: the workspace page, the menu entry and the `expandUrl` provider.

## Tests

From a Magento install that has the package path-linked:

    docker compose run --rm cli bash -c '/var/www/var/rt.sh extensions/magento2-mago-projects/Test/Unit'

## Checking against the database

`Test/Integration/db-flow.php` runs the repositories, the policy and the instruction reader against the real
schema inside one transaction that is always rolled back, and prints PASS or FAIL per rule (ownership, archive
rules, the foreign keys, delete, and that a move or archive leaves the retention clock alone).
