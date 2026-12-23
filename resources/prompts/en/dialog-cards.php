<?php
/**
 * Prompt specification for the "dialog-cards" content type - English.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Create a set of %d educational flashcards (questions on front, answers on back). Each card should teach one concept or distinction. Keep the front short (concept, question, keywords); the back contains a full but concise definition with practical context. Optional hints help before revealing the answer.',

	'rules' => [
		'Each card: "front" (concept/question, max 150 characters), "back" (definition/answer, max 300 characters), "tip" (optional hint, empty string if none).',
		'Front: short concept, question, keywords — read in 3-5 seconds.',
		'Back: practical definition or explanation, include context (e.g., "in the office", "in IT systems", "in law").',
		'Hint ("tip"): one clue that guides without giving away the answer.',
		'No duplicate concepts — each card teaches something different.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "dialog-cards",
  "title": "Flashcard title (max. 150 characters)",
  "description": "Optional description, empty string if not needed",
  "cards": [
    { "front": "Question or concept (max. 150 characters)", "back": "Answer or definition (max. 300 characters)", "tip": "Optional hint (empty string if none)" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "dialog-cards",
  "title": "GDPR — concepts in business practice",
  "description": "Flashcards teach recognizing key GDPR terms in real office scenarios.",
  "cards": [
    { "front": "Data controller", "back": "The person or organization that decides the purposes and methods of personal data processing. In a company, usually the company itself (employer).", "tip": "Think: who has decision-making power?" },
    { "front": "Data processor", "back": "A person acting on the controller's instructions and processing data (e.g., HR, accounting, IT). Does not make independent data decisions.", "tip": "Think: who executes on command?" },
    { "front": "Personal data", "back": "Any information about an identified or identifiable natural person. E.g., name, national ID, email, IP, photo, even nickname.", "tip": "Think: can you identify the person?" },
    { "front": "Consent", "back": "A voluntary, explicit, and informed statement of will by the data subject. Must be clearly given — a pre-checked checkbox is not enough.", "tip": "Think: did the person have a real choice?" },
    { "front": "Right to be forgotten", "back": "Right to have personal data erased. The controller must delete data on request, unless laws require retention (e.g., tax documents for 5 years).", "tip": "Think: is there a legal reason to keep the data?" },
    { "front": "Data breach", "back": "An incident causing destruction, loss, alteration, or disclosure of personal data. Serious breaches must be reported to the DPA within 72 hours of discovery.", "tip": "Think: who must be notified and in how long?" }
  ]
}
JSON,
];
