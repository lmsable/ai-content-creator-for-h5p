<?php
/**
 * Prompt specification for the "accordion" content type - English.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Create an accordion with %d panels (FAQ or thematic sections). Each panel answers one common question or explains one principle — concisely but completely.',

	'rules' => [
		'Each panel has "title" (heading, max. 150 characters) and "content" (text, max. 2000 characters).',
		'Panels follow FAQ (question-answer) or thematic section format — always practical, not abstract.',
		'Start with the most frequently asked question, end with a panel summarizing key principles.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "accordion",
  "title": "Accordion title (max. 150 characters)",
  "panels": [
    { "title": "Section heading (max. 150 characters)", "content": "<p>Section content in HTML, max. 2000 characters.</p>" },
    { "title": "Second section", "content": "<p>Detailed explanation.</p><ul><li>point 1</li><li>point 2</li></ul>" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "accordion",
  "title": "FAQ: Secure remote work",
  "panels": [
    {
      "title": "Can I use public Wi-Fi in a café?",
      "content": "<p>Avoid public networks without a password. If you must connect, use <strong>VPN</strong> — it encrypts all communication.</p><p>At the office, use only company Wi-Fi (your administrator will provide the password).</p>"
    },
    {
      "title": "How do I securely send documents?",
      "content": "<p>Instead of email attachments, use your <strong>company file storage</strong> (e.g., SharePoint, OneDrive) and share links with limited access.</p><p>Before sending, check that the document does not contain sensitive data (passwords, national IDs, account numbers).</p>"
    },
    {
      "title": "Can I share my password with colleagues?",
      "content": "<p><strong>No.</strong> Each employee has their own account — this creates an audit trail of who did what.</p><p>If someone needs access, they should ask the administrator to grant permissions, not borrow your password.</p>"
    },
    {
      "title": "What should I do if someone impersonated me in email?",
      "content": "<p>Immediately change your password, enable two-factor authentication, and notify the administrator.</p><p>Also check your login history — the administrator can logout and block suspicious sessions.</p>"
    }
  ]
}
JSON,
];
