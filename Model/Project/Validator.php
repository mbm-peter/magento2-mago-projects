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
