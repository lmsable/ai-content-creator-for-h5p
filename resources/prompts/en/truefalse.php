<?php
/**
 * Prompt specification for the "truefalse" content type - English.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Create ONE true/false statement. The statement should test understanding of the topic, not memory of details — avoid trick questions based on a single word.',

	'rules' => [
		'Field "correct" indicates whether the statement is TRUE (true) or FALSE (false).',
		'Add both feedback fields: "feedback_correct" and "feedback_wrong" — 1-2 sentences each.',
		'The statement should be unambiguous — no "usually", "sometimes", or double negatives.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "truefalse",
  "title": "Exercise title (max. 150 characters)",
  "statement": "Statement to evaluate (max. 300 characters)",
  "correct": true,
  "feedback_correct": "Comment on correct answer (optional)",
  "feedback_wrong": "Comment on incorrect answer (optional)"
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "truefalse",
  "title": "Passwords in remote work",
  "statement": "Storing a password in a password manager is more secure than remembering one simple password used everywhere.",
  "correct": true,
  "feedback_correct": "Correct — a password manager lets you use a different strong password for every system.",
  "feedback_wrong": "One shared password means a breach of one service opens all others to attack."
}
JSON,
];
