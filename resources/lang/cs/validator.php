<?php
/**
 * Validator messages - Czech.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'json_too_large' => 'Vložený text je větší než 1 MB. Toto nevypadá jako správná odpověď z chatu.',
	'json_parse_error' => 'Nepodařilo se analyzovat JSON. Zkopíruj celý blok kódu z chatu (od { do }) a vložte znovu. Nebo vložte tuto zprávu do chatu a požádej o opravenou JSON.',
	'schema_missing' => 'JSON nemá pole „schema": „h5p-ai/v1". Použij prompt z kroku 1 — obsahuje požadovaný formát.',
	'prompt_pasted' => 'Toto je prompt z kroku 1, ne odpověď. Vlož prompt do svého AI chatu a sem vlož JSON z odpovědi chatu.',
	'type_invalid' => 'Pole „type" musí být jedním z: %s.',
	'field_required' => '%s: pole je povinné.',
	'field_too_short' => '%s: příliš krátké (minimálně %d %s).',
	'field_too_long' => '%s: příliš dlouhé (%d %s, maximálně %d).',
	'list_too_few' => '%s: příliš málo položek — je %d, požadované minimum %d.',
	'list_too_many' => '%s: příliš mnoho položek — je %d, povolené maximum %d.',
	'blanks_notation_missing' => '%s: text s mezerami neobsahuje žádnou mezeru v notaci *odpověď*.',
	'blanks_notation_unmatched' => '%s: nesouladné hvězdičky — každá mezera musí mít otevírací a uzavírací hvězdičku.',
	'blanks_notation_double' => '%s: dvojité hvězdičky (**) nejsou povoleny — hvězdičky používejte pouze k označení mezer: *odpověď*.',
	'blanks_answer_separator' => '%s: mezeru *%s* nelze správně vyplnit - v mezeře znak ":" začíná nápovědu a "/" odděluje varianty odpovědi. Napiš odpověď bez těchto znaků nebo vynech jiné slovo.',
	'blanks_answer_empty' => '%s: mezera *%s* nemá odpověď. Napiš odpověď mezi hvězdičky: *odpověď*.',
	'blanks_asterisk_misuse' => '%s: *%s* nevypadá jako mezera. Hvězdičkami označuj pouze odpověď (*odpověď*, bez mezery za první hvězdičkou), ne odrážky ani násobení (napiš 2 × 3).',
	'answer_not_object' => '%s: odpověď %d musí být objektem {"text": ..., "correct": ...}.',
	'no_correct_answer' => '%s: žádná odpověď nemá „correct": true.',
	'card_not_object' => '%s: musí být objektem {"front": ..., "back": ...}.',
	'panel_not_object' => '%s: musí být objektem {"title": ..., "content": ...}.',
	'block_not_object' => '%s: musí být objektem {"text_with_blanks": ...}.',
	'correct_invalid' => '%s: pole "correct" musí mít hodnotu true nebo false.',
	'truefalse_correct_required' => 'Pole „correct" (true/false) je povinné.',
	'char_sing' => 'znak',
	'char_few' => 'znaky',
	'char_many' => 'znaků',
	'lbl_title' => 'Název ("title")',
	'lbl_cards' => 'Kartičky ("cards")',
	'lbl_panels' => 'Panely ("panels")',
	'lbl_blocks' => 'Textové bloky ("blocks")',
	'lbl_statement' => 'Tvrzení ("statement")',
	'lbl_text_blanks' => 'Text s mezerami ("text_with_blanks")',
	'lbl_question_bare' => 'Otázka',
	'lbl_n_card' => 'Kartička %d',
	'lbl_n_panel' => 'Panel %d',
	'lbl_n_block' => 'Blok %d',
	'lbl_sub_n_answer' => '%s: odpověď %d',
	'lbl_sub_content' => ': obsah ("content")',
	'lbl_sub_front' => ': přední strana ("front")',
	'lbl_sub_back' => ': zadní strana ("back")',
	'lbl_sub_title' => ': název ("title")',
	'lbl_sub_answers' => ': odpovědi ("answers")',
	'lbl_sub_question' => ': otázka ("question")',
	'lbl_sub_text_blanks' => ': text s mezerami ("text_with_blanks")',
	'lbl_sub_feedback' => ': zpětná vazba ("feedback")',
	'lbl_feedback_correct' => 'Zpětná vazba ke správné odpovědi ("feedback_correct")',
	'lbl_feedback_wrong' => 'Zpětná vazba k nesprávné odpovědi ("feedback_wrong")',
	'lbl_instruction' => 'Pokyn ("instruction")',
	'lbl_description' => 'Popis ("description")',
	'lbl_sub_tip' => ': nápověda ("tip")',
	'errors_intro' => 'JSON obsahuje chyby:',
	'errors_outro' => 'Vložte tento seznam do chatu a požádejte o opravený JSON.',
);
