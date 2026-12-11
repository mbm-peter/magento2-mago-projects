<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Welcome;

use MadeByMouses\MagoProjects\Model\Project\Validator;
use Magento\Framework\Exception\LocalizedException;
use MagoAssistant\Mago\Api\ChatServiceInterface;
use Psr\Log\LoggerInterface;

/**
 * Suggests one part of a project's welcome (its title, its text or its starter questions) from the
 * project's name and instructions. Only text the administrator typed into the project goes to the model,
 * and nothing is stored: the suggestion goes into the form, where it can be changed before it is saved.
 *
 * The model is asked to answer in <welcome> tags. The chat service reports a failure as a sentence in
 * "content", not as an exception, so a reply without tags counts only when it carries token usage:
 * a failure sentence never lands in the form.
 */
class Generator
{
    public const PART_TITLE = 'title';
    public const PART_TEXT = 'text';
    public const PART_STARTERS = 'starters';

    private const MAX_INSTRUCTIONS_SENT = 2000;

    public function __construct(
        private readonly ChatServiceInterface $chatService,
        private readonly Validator $validator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param string $part one of the PART_ constants
     * @param string $name the project name as typed in the form
     * @param string|null $instructions the project instructions as typed in the form
     * @param array{title?: string, text?: string, starters?: string} $current the welcome fields as they are in the form
     * @return string the suggestion; for the starters, one question on every line
     * @throws LocalizedException when there is nothing to base it on, or the model gave no usable answer
     */
    public function generate(string $part, string $name, ?string $instructions, array $current, int $adminUserId): string
    {
        if (!in_array($part, [self::PART_TITLE, self::PART_TEXT, self::PART_STARTERS], true)) {
            throw new LocalizedException(__('Unknown part of the welcome.'));
        }
        $name = $this->validator->name($name);

        $response = $this->chatService->processMessage(
            [['role' => 'user', 'content' => $this->prompt($part, $name, (string)$instructions, $current)]],
            null,
            $adminUserId
        );

        // A reply that asks for a tool or a confirmation is not an answer to this
        $asked = ($response['tool_calls'] ?? []) !== [] || !empty($response['pending_confirmation']);
        $content = (string)($response['content'] ?? '');
        $answer = '';
        if (!$asked) {
            if (preg_match('~<welcome>(.*?)</welcome>~s', $content, $found) === 1) {
                $answer = $found[1];
            } elseif (isset($response['usage'])) {
                // A model does not always keep to the tags. A reply that carries token usage came from
                // the model, so it is the answer; a failure sentence the chat service wrote has none.
                $answer = $content;
            }
        }
        $value = $this->clean($part, $answer);
        if ($value === '') {
            $this->logger->warning('Mago Projects: no welcome suggestion for part "' . $part . '"', [
                'asked_for_a_tool' => $asked,
                'content' => mb_substr((string)($response['content'] ?? ''), 0, 300),
            ]);

            throw new LocalizedException(__('Mago did not come up with a suggestion. Try again.'));
        }
        // The same limits as a save, so a suggestion that is too long says so here and not on Save
        $this->validator->welcome([$part => $value]);

        return $value;
    }

    /**
     * @param array{title?: string, text?: string, starters?: string} $current
     */
    private function prompt(string $part, string $name, string $instructions, array $current): string
    {
        $what = [
            self::PART_TITLE => 'a short greeting of at most 8 words, no quotes',
            self::PART_TEXT => 'one or two sentences of at most 250 characters that tell the admin what you can help with here',
            self::PART_STARTERS => '4 questions or requests an admin could send first, each under 100 '
                . 'characters, one per line, without numbers or bullets',
        ][$part];

        $lines = [
            'Write the welcome screen of a project in the Mago admin assistant. It is shown above the chat when '
            . 'an admin starts a new chat in the project. Do not use any tools.',
            'Project name: ' . $name,
            'Project instructions (what Mago follows in this project): '
                . ($instructions === '' ? '(none)' : mb_substr($instructions, 0, self::MAX_INSTRUCTIONS_SENT)),
        ];
        foreach (['title' => 'Welcome title', 'text' => 'Welcome text', 'starters' => 'Starter questions'] as $key => $label) {
            $value = trim((string)($current[$key] ?? ''));
            if ($key !== $part && $value !== '') {
                $lines[] = $label . " already chosen:\n" . $value;
            }
        }
        $lines[] = 'Write ' . $what . '. Write in the language the project instructions ask for, otherwise in '
            . 'English. Make it fit the project and the choices above. Do not repeat the instructions as rules: '
            . 'the admin reads this as a friendly welcome, not as a policy.';
        $lines[] = 'Reply with only the result between <welcome> and </welcome> tags.';

        return implode("\n\n", $lines);
    }

    private function clean(string $part, string $raw): string
    {
        $raw = trim($raw);
        if ($part !== self::PART_STARTERS) {
            return trim((string)preg_replace('/\s+/u', ' ', $raw), " \t\"'“”");
        }

        $lines = [];
        foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
            $line = trim((string)preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', $line), " \t\"'“”");
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return implode("\n", array_slice($lines, 0, Validator::MAX_STARTERS));
    }
}
