<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

use MadeByMouses\MagoProjects\Model\Prompt\ProjectContext;
use Magento\Framework\Exception\LocalizedException;

/**
 * The rules for what an administrator may type into a project.
 */
class Validator
{
    public const MAX_NAME_LENGTH = 255;

    public const MAX_WELCOME_TITLE_LENGTH = 255;
    public const MAX_WELCOME_TEXT_LENGTH = 500;
    public const MAX_STARTERS = 6;
    public const MAX_STARTER_LENGTH = 200;

    /** The length of core's mago_conversation.title column */
    public const MAX_CHAT_TITLE_LENGTH = 255;

    /**
     * @throws LocalizedException
     */
    public function name(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new LocalizedException(__('A project needs a name.'));
        }
        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new LocalizedException(
                __('A project name can be at most %1 characters.', self::MAX_NAME_LENGTH)
            );
        }

        return $name;
    }

    /**
     * A chat title is one line, so line breaks and runs of spaces collapse into single spaces.
     *
     * @throws LocalizedException
     */
    public function chatTitle(string $title): string
    {
        $title = trim((string)preg_replace('/\s+/u', ' ', $title));
        if ($title === '') {
            throw new LocalizedException(__('A chat needs a title.'));
        }
        if (mb_strlen($title) > self::MAX_CHAT_TITLE_LENGTH) {
            throw new LocalizedException(
                __('A chat title can be at most %1 characters.', self::MAX_CHAT_TITLE_LENGTH)
            );
        }

        return $title;
    }

    /**
     * The welcome state of a project's new chats: a title, a text and starter questions. Each part is
     * optional; a part left empty keeps Mago's own. Nothing at all means no welcome of its own (null).
     * The starters may come as a list or as one text with a question on every line.
     *
     * @param array{title?: mixed, text?: mixed, starters?: mixed} $welcome
     * @return array{title: string, text: string, starters: list<string>}|null
     * @throws LocalizedException
     */
    public function welcome(array $welcome): ?array
    {
        $title = trim((string)($welcome['title'] ?? ''));
        $text = trim((string)($welcome['text'] ?? ''));
        $starters = $welcome['starters'] ?? [];
        if (is_string($starters)) {
            $starters = preg_split('/\R/u', $starters) ?: [];
        }
        $starters = array_values(array_filter(
            array_map(static fn ($line): string => trim((string)$line), (array)$starters),
            'strlen'
        ));

        if (mb_strlen($title) > self::MAX_WELCOME_TITLE_LENGTH) {
            throw new LocalizedException(
                __('A welcome title can be at most %1 characters.', self::MAX_WELCOME_TITLE_LENGTH)
            );
        }
        if (mb_strlen($text) > self::MAX_WELCOME_TEXT_LENGTH) {
            throw new LocalizedException(
                __('A welcome text can be at most %1 characters.', self::MAX_WELCOME_TEXT_LENGTH)
            );
        }
        if (count($starters) > self::MAX_STARTERS) {
            throw new LocalizedException(__('A project can have at most %1 starter questions.', self::MAX_STARTERS));
        }
        foreach ($starters as $starter) {
            if (mb_strlen($starter) > self::MAX_STARTER_LENGTH) {
                throw new LocalizedException(
                    __('A starter question can be at most %1 characters.', self::MAX_STARTER_LENGTH)
                );
            }
        }

        if ($title === '' && $text === '' && $starters === []) {
            return null;
        }

        return ['title' => $title, 'text' => $text, 'starters' => $starters];
    }

    /**
     * An empty text means no instructions.
     *
     * @throws LocalizedException
     */
    public function instructions(?string $instructions): ?string
    {
        $instructions = trim((string)$instructions);
        if ($instructions === '') {
            return null;
        }
        if (mb_strlen($instructions) > ProjectContext::MAX_LENGTH) {
            throw new LocalizedException(
                __('Instructions can be at most %1 characters.', ProjectContext::MAX_LENGTH)
            );
        }

        return $instructions;
    }
}
