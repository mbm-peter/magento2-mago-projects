<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

/**
 * The shape of a project and of a chat in the JSON the endpoints answer with. Rows from the database
 * never go out as they are, so a new column does not leak into the answer.
 */
class Presenter
{
    /**
     * @param array<string, mixed> $row a row of mago_project, with chat_count when it was listed
     * @return array{id: int, name: string, instructions: string, addons: list<string>, welcome: array{title: string, text: string, starters: list<string>}, archived: bool, chat_count: int, updated_at: string}
     */
    public function project(array $row): array
    {
        $addons = json_decode((string)($row['addons'] ?? ''), true);

        return [
            'id' => (int)$row['entity_id'],
            'name' => (string)$row['name'],
            'instructions' => (string)($row['instructions'] ?? ''),
            'addons' => is_array($addons) ? array_values(array_filter($addons, 'is_string')) : [],
            'welcome' => $this->welcome($row['welcome'] ?? null),
            'archived' => ($row['archived_at'] ?? null) !== null,
            'chat_count' => (int)($row['chat_count'] ?? 0),
            'updated_at' => (string)($row['updated_at'] ?? ''),
        ];
    }

    /**
     * @param mixed $stored the welcome column: JSON, or null when the project has none
     * @return array{title: string, text: string, starters: list<string>}
     */
    private function welcome(mixed $stored): array
    {
        $welcome = is_string($stored) ? json_decode($stored, true) : null;
        $welcome = is_array($welcome) ? $welcome : [];
        $starters = $welcome['starters'] ?? [];

        return [
            'title' => (string)($welcome['title'] ?? ''),
            'text' => (string)($welcome['text'] ?? ''),
            'starters' => is_array($starters) ? array_values(array_filter($starters, 'is_string')) : [],
        ];
    }

    /**
     * @param array{entity_id: int, title: string, updated_at: string, project_id: int|null} $row
     * @return array{id: int, title: string, updated_at: string, project_id: int|null}
     */
    public function chat(array $row): array
    {
        return [
            'id' => $row['entity_id'],
            'title' => $row['title'],
            'updated_at' => $row['updated_at'],
            'project_id' => $row['project_id'],
        ];
    }
}
