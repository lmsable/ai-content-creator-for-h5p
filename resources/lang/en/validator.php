<?php
/**
 * Validator messages - English.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'json_too_large' => 'Pasted text is larger than 1 MB. This does not look like a valid chat response.',
	'json_parse_error' => 'Failed to parse JSON. Copy the entire code block from the chat (from { to }) and paste again. You can also paste this message into the chat and ask for a corrected JSON.',
	'schema_missing' => 'JSON does not have a "schema": "h5p-ai/v1" field. Use the prompt generated in step 1 — it contains the required format.',
	'prompt_pasted' => 'This is the prompt from step 1, not the answer. Paste the prompt into your AI chat, then paste the JSON from the chat\'s answer here.',
	'type_invalid' => 'The "type" field must be one of: %s.',
	'field_required' => '%s: field is required.',
	'field_too_short' => '%s: too short (min. %d %s).',
	'field_too_long' => '%s: too long (%d %s, max. %d).',
	'list_too_few' => '%s: too few items — has %d, required minimum %d.',
	'list_too_many' => '%s: too many items — has %d, allowed maximum %d.',
	'blanks_notation_missing' => '%s: text with blanks does not contain any blank in *answer* notation.',
	'blanks_notation_unmatched' => '%s: unmatched asterisks — each blank must have an opening and closing asterisk.',
	'blanks_notation_double' => '%s: double asterisks (**) are not allowed — use asterisks only to mark blanks: *answer*.',
	'blanks_answer_separator' => '%s: the blank *%s* could never be answered correctly - inside a blank ":" starts a hint and "/" separates alternative answers. Write the answer without these characters or blank a different word.',
	'blanks_answer_empty' => '%s: the blank *%s* has no answer. Write the answer between the asterisks: *answer*.',
	'blanks_asterisk_misuse' => '%s: *%s* does not look like a blank. Use asterisks only around an answer (*answer*, without a space after the first asterisk), not for bullets or multiplication (write 2 × 3).',
	'answer_not_object' => '%s: answer %d must be an object {"text": ..., "correct": ...}.',
	'no_correct_answer' => '%s: no answer has "correct": true.',
	'card_not_object' => '%s: must be an object {"front": ..., "back": ...}.',
	'panel_not_object' => '%s: must be an object {"title": ..., "content": ...}.',
	'block_not_object' => '%s: must be an object {"text_with_blanks": ...}.',
	'correct_invalid' => '%s: "correct" must be true or false.',
	'truefalse_correct_required' => 'The "correct" (true/false) field is required.',
	'char_sing' => 'character',
	'char_few' => 'characters',
	'char_many' => 'characters',
	'lbl_title' => 'Title ("title")',
	'lbl_cards' => 'Flashcards ("cards")',
	'lbl_panels' => 'Panels ("panels")',
	'lbl_blocks' => 'Text blocks ("blocks")',
	'lbl_statement' => 'Statement ("statement")',
	'lbl_text_blanks' => 'Text with blanks ("text_with_blanks")',
	'lbl_question_bare' => 'Question',
	'lbl_n_card' => 'Flashcard %d',
	'lbl_n_panel' => 'Panel %d',
	'lbl_n_block' => 'Block %d',
	'lbl_sub_n_answer' => '%s: answer %d',
	'lbl_sub_content' => ': content ("content")',
	'lbl_sub_front' => ': front ("front")',
	'lbl_sub_back' => ': back ("back")',
	'lbl_sub_title' => ': title ("title")',
	'lbl_sub_answers' => ': answers ("answers")',
	'lbl_sub_question' => ': question ("question")',
	'lbl_sub_text_blanks' => ': text with blanks ("text_with_blanks")',
	'lbl_sub_feedback' => ': feedback ("feedback")',
	'lbl_feedback_correct' => 'Feedback on the correct answer ("feedback_correct")',
	'lbl_feedback_wrong' => 'Feedback on the wrong answer ("feedback_wrong")',
	'lbl_instruction' => 'Instruction ("instruction")',
	'lbl_description' => 'Description ("description")',
	'lbl_sub_tip' => ': hint ("tip")',
	'errors_intro' => 'The JSON has errors:',
	'errors_outro' => 'Paste this list into the chat and ask for a corrected JSON.',
);
