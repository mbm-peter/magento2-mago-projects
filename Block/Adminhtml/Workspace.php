<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Block\Adminhtml;

use MadeByMouses\MagoProjects\Model\Project\AddonRegistry;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * What the workspace page hands to its script: the endpoint urls (with the admin secret key, as
 * Magento builds them), the form key for the POSTs, the chat the url asks for, and the strings.
 */
class Workspace extends Template
{
    private const ENDPOINTS = [
        'rail' => 'projects/rail',
        'index' => 'projects/index',
        'conversations' => 'projects/conversations',
        'save' => 'projects/save',
        'archive' => 'projects/archive',
        'delete' => 'projects/delete',
        'assignChat' => 'projects/assignChat',
        'archiveChat' => 'projects/archiveChat',
        'renameChat' => 'projects/renameChat',
        'generateWelcome' => 'projects/generateWelcome',
    ];

    public function __construct(
        Context $context,
        private readonly Json $json,
        private readonly AddonRegistry $addons,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getDashboardUrl(): string
    {
        return $this->getUrl('adminhtml/dashboard');
    }

    /**
     * window.MAGO_PROJECTS, as JSON for the page's inline script.
     */
    public function getWorkspaceConfigJson(): string
    {
        $urls = [];
        foreach (self::ENDPOINTS as $name => $path) {
            $urls[$name] = $this->getUrl('mago_projects/' . $path);
        }

        return (string)$this->json->serialize([
            'urls' => $urls,
            'formKey' => $this->getFormKey(),
            'addons' => $this->addons->all(),
            'selected' => [
                'project' => (int)$this->getRequest()->getParam('project', 0),
                'chat' => (int)$this->getRequest()->getParam('chat', 0),
                'view' => in_array($this->getRequest()->getParam('view'), ['overview', 'projects'], true)
                    ? $this->getRequest()->getParam('view')
                    : '',
            ],
            'i18n' => $this->getStrings(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function getStrings(): array
    {
        $strings = [
            'No project', 'New chat', 'New chat in this project', 'Collapse', 'Expand',
            'No chats yet', 'Could not load your projects. Try again.', 'Untitled chat',
            'Moving this chat into the project failed.',
            'Chat options', 'Edit project', 'New project', 'Name', 'Instructions for Mago in this project',
            'Save', 'Cancel', 'Archive project', 'Archive chat', 'Restore', 'Delete permanently', 'Archived',
            'Delete this project and all its chats? This cannot be undone.', 'Move', 'Project', 'Title', 'Nothing matches your search',
            'Instructions', 'Chats', 'Start a chat in this project…', 'Send', 'No instructions yet. Add some to tell Mago how to work in this project.',
            'No instructions yet.', 'Add-ons', 'All projects', 'chat', 'chats', 'Updated',
            'Welcome title', 'Welcome text', 'Starter questions, one per line', 'Generate', 'Generating…',
            'Suggest with AI',
            'No projects yet. Create one to keep related chats together and give Mago standing instructions.',
        ];

        return array_combine($strings, array_map(static fn (string $s): string => (string)__($s), $strings));
    }
}
