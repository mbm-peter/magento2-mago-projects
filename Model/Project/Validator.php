<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

use MadeByMouses\MagoProjects\Model\Prompt\ProjectInstructions;
use Magento\Framework\Exception\LocalizedException;

/**
 * The rules for what an administrator may type into a project.
 */
class Validator
{
    public const MAX_NAME_LENGTH = 255;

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
        if (mb_strlen($instructions) > ProjectInstructions::MAX_LENGTH) {
            throw new LocalizedException(
                __('Instructions can be at most %1 characters.', ProjectInstructions::MAX_LENGTH)
            );
        }

        return $instructions;
    }
}
