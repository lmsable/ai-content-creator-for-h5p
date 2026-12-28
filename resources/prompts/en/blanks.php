<?php
/**
 * Prompt specification for the "blanks" content type - English.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Create a fill-in-the-blanks exercise with %d text blocks. Each block is 1-3 sentences with 1-3 blanks. Place blanks on key words for the topic (terms, numbers, names), never on random words.',

	'rules' => [
		'A blank is a word or short phrase in asterisks: *answer*. Alternative correct answers (including numbers and abbreviations, e.g., *two/2*) separated by slash. Hint after colon: *answer:hint*.',
		'Never put a colon or a slash inside the answer itself: a time (8:30), a unit (km/h), a fraction (1/2) or a web address cannot be a blank, because H5P reads ":" as a hint and "/" as an alternative. Blank a different word or write the answer in words.',
		'Use asterisks ONLY for blanks - no bold or bullet formatting with asterisks.',
		'Do not use HTML tags in "text_with_blanks" - use plain text with blank notation.',
		'Answers should be short (1-3 words) and unambiguous in context.',
	],

	'schema' => '{
  "schema": "h5p-ai/v1",
  "type": "blanks",
  "title": "Exercise title (max. 150 characters)",
  "instruction": "Instructions for participant (optional, max. 300 characters)",
  "blocks": [
    { "text_with_blanks": "Text with blanks in *answer* notation. Variants: *answer1/answer2*, hint: *answer:hint*." },
    { "text_with_blanks": "Another text block with at least one *blank*." }
  ]
}',

	'example' => '{
  "schema": "h5p-ai/v1",
  "type": "blanks",
  "title": "Backup principles",
  "instruction": "Fill in the blanks about data backup strategies.",
  "blocks": [
    { "text_with_blanks": "The 3-2-1 rule means: three copies of data, on *two/2* different media, with one copy stored *offsite/off-site:away from main location*." },
    { "text_with_blanks": "Backups should be *tested* regularly, because a backup you cannot restore is worthless." }
  ]
}',
];
