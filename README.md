# Mago Projects

Projects for the Mago admin assistant (`madebymouses/magento2-mago-projects`): group chats into projects,
archive them, and give a project its own instructions. It is an add-on to
[Mago](https://github.com/mago-assistant/mago) (`mago-assistant/magento2-mago`)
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
| `rail` | GET | none | `groups[]` (`project` or null for no project, with its `chats[]`), `archived`: `projects[]`, `chats[]`. Everything the rail draws in one request: every admin request takes the session lock, and requests sent together wait on it half a second apart. The read-only endpoints (`rail`, `index`, `conversations`) also close the session once the administrator is known |
| `index` | GET | `archived=1` for archived projects | `projects[]`: `id`, `name`, `instructions`, `archived`, `chat_count`, `updated_at` |
| `conversations` | GET | `project_id` (none: chats in no project), `archived=1` | `conversations[]`: `id`, `title`, `updated_at`, `project_id` |
| `save` | POST | `project_id` (none: create), `name`, `instructions` | `project` |
| `archive` | POST | `project_id`, `archived=0` to restore | `success` |
| `delete` | POST | `project_id` (archived projects only) | `success`, `deleted_chats` |
| `assignChat` | POST | `conversation_id`, `project_id` (none or 0: out of every project) | `success` |
| `archiveChat` | POST | `conversation_id`, `archived=0` to restore | `success` |
| `renameChat` | POST | `conversation_id`, `title` (one line, at most 255 characters) | `success`, `title` |

## The workspace

`Stores > Mago Assistant > Projects` (only while the setting is on) opens a full page without the admin chrome:
the projects and their chats in a rail on the left, Mago's own chat in the middle. The panel's expand button goes
there too, on the conversation that is open, through `expandUrl` (see `Model/Panel/ExpandUrl`).

- The chat is core's `createChat`, mounted on the page with no host (there is no admin form here to act on). The page
  is started through the core bootstrap partial, whose `entry` argument names our module
  (`view/adminhtml/layout/mago_projects_workspace_index.xml`).
- A chat started inside a project joins it when its first turn ends (the chat's `stream-end` event), because a chat
  only exists then.
- The address follows the selection (`?project=&chat=`), so a reload or a link lands on the same chat.
- With projects off the page does not exist: the usual "page not found".

### Add-ons per project

A module can offer a sidebar tab only in the projects that want it. Register the add-on in `etc/di.xml`
(`MadeByMouses\MagoProjects\Model\Project\AddonRegistry`, argument `addons`: code => label) and give the tab block
`<argument name="tab_addon" xsi:type="string">code</argument>`. "Edit project" then lists the add-ons as checkboxes;
the codes are stored per project (`mago_project.addons`, a JSON list) and the tab only shows while a project that has
the code is selected (never outside a project). A tab without `tab_addon` shows everywhere. This scopes what the
admin sees; ACL still guards the endpoints and tools. `save` takes `addons` (codes joined by commas; an empty value
switches all off, no parameter leaves them alone), and a project answers with `addons[]`.

## Status

Built: setting, ACL, tables, the archive policy, the prompt contributor (`ProjectContext`), the repositories, the endpoints, the menu
entry, the workspace page with the rail and the chat, and the expand button.
From the page: create and edit a project (name and the instructions Mago follows in it), archive and restore
projects and chats, move a chat between projects, and delete an archived project with its chats. Archived items sit
in a collapsed "Archived" section at the bottom of the rail.
Clicking a project opens its overview in the main area (name, instructions, chats, "New chat in this project", "Edit
project", and a box to start a chat in the project with a first message, which needs core's `ask(text)`); the address carries `?project=<id>&view=overview`.
Each chat has a menu (the three dots) with its title, its project, and Archive. The rail has a search box that filters chats by
title and projects by name; it does not search inside the messages.
Not built yet: searching the text of the messages.

The first message of a chat: a chat only joins its project when its first answer ends, so the project is not stored yet
when that message is sent. The workspace sends the project id with every message as `requestContext` (key
`projects`), core hands it to contributors as `PromptRequestContextInterface`, and `ProjectContext` uses it only on the first turn (no stored
project and at most one message, since core stores the chat and that message before it builds the prompt), and only for a project that belongs to the administrator and is not archived.

Needs a core with the bootstrap `entry` argument (the core change "Let a page that mounts the chat name its own entry module"), `ask(text)`, `requestContext` and `PromptRequestContextInterface`.

## Tests

From a Magento install that has the package path-linked:

    docker compose run --rm cli bash -c '/var/www/var/rt.sh extensions/magento2-mago-projects/Test/Unit'

## Checking against the database

`Test/Integration/db-flow.php` runs the repositories, the policy and the instruction reader against the real
schema inside one transaction that is always rolled back, and prints PASS or FAIL per rule (ownership, archive
rules, the foreign keys, delete, and that a move or archive leaves the retention clock alone).

`Test/Js/workspace.test.cjs` runs the rail and the workspace script in jsdom against a fake chat and fake
endpoints (needs node and jsdom).
