<?php
/**
 * Prompt specification for the "multichoice" content type - English.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Create ONE multiple-choice question with %d answer options. If more than one answer should be correct, mark them all with "correct": true — the exercise auto-switches to multiple-select mode. Add brief feedback for each answer explaining why it is correct or incorrect.',

	'rules' => [
		'Answers ("answers") are an array of 2-5 objects { "text", "correct", "feedback" }.',
		'At least one answer must have "correct": true.',
		'Incorrect answers should be plausible — typical mistakes, not absurdities.',
		'Answer text max. 200 characters, feedback concise (1-2 sentences).',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "multichoice",
  "title": "Exercise title (max. 150 characters)",
  "question": "Question text (max. 300 characters)",
  "answers": [
    { "text": "Correct answer", "correct": true, "feedback": "Message upon selection (optional)" },
    { "text": "Incorrect answer", "correct": false, "feedback": "Why this is wrong (optional)" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "multichoice",
  "title": "Response to a suspicious email",
  "question": "You receive an email with a link to “urgent employee data update”. The sender looks familiar, but the address is from an external domain. What do you do?",
  "answers": [
    { "text": "Report the message to IT and do not click the link.", "correct": true, "feedback": "Right — reporting protects other employees too." },
    { "text": "Click the link but don't enter your password.", "correct": false, "feedback": "Just opening the link can execute malicious code or confirm the address is active." },
    { "text": "Reply to the sender asking if the message is real.", "correct": false, "feedback": "You are now replying to the attacker — they will confirm the message is “real”." },
    { "text": "Delete the message and tell nobody about it.", "correct": false, "feedback": "Without reporting, other employees may fall for the same message." }
  ]
}
JSON,
];
