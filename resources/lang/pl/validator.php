<?php
/**
 * Validator messages - Polish.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'json_too_large' => 'Wklejony tekst jest większy niż 1 MB. To nie wygląda na poprawną odpowiedź czatu.',
	'json_parse_error' => 'Nie udało się odczytać JSON-a. Skopiuj z czatu CAŁY blok kodu (od { do }) i wklej ponownie. Możesz też wkleić ten komunikat do czatu i poprosić o poprawny JSON.',
	'schema_missing' => 'JSON nie ma pola "schema": "h5p-ai/v1". Użyj promptu wygenerowanego w kroku 1 - zawiera wymagany format.',
	'prompt_pasted' => 'To jest prompt z kroku 1, a nie odpowiedź. Wklej prompt do swojego czatu AI, a tutaj wklej JSON z odpowiedzi czatu.',
	'type_invalid' => 'Pole "type" musi być jednym z: %s.',
	'field_required' => '%s: pole jest wymagane.',
	'field_too_short' => '%s: za krótkie (min. %d %s).',
	'field_too_long' => '%s: za długie (%d %s, maks. %d).',
	'list_too_few' => '%s: za mało pozycji - jest %d, wymagane minimum %d.',
	'list_too_many' => '%s: za dużo pozycji - jest %d, dozwolone maksimum %d.',
	'blanks_notation_missing' => '%s: tekst z lukami nie zawiera żadnej luki w notacji *odpowiedź*.',
	'blanks_notation_unmatched' => '%s: nieparzysta liczba gwiazdek - każda luka musi mieć gwiazdkę otwierającą i zamykającą.',
	'blanks_notation_double' => '%s: podwójne gwiazdki (**) są niedozwolone - gwiazdek używaj wyłącznie do oznaczania luk: *odpowiedź*.',
	'blanks_answer_separator' => '%s: luki *%s* nie da się poprawnie uzupełnić - w luce znak ":" rozpoczyna podpowiedź, a "/" oddziela warianty odpowiedzi. Zapisz odpowiedź bez tych znaków albo zrób lukę na innym słowie.',
	'blanks_answer_empty' => '%s: luka *%s* nie ma odpowiedzi. Wpisz odpowiedź między gwiazdkami: *odpowiedź*.',
	'blanks_asterisk_misuse' => '%s: *%s* nie wygląda na lukę. Gwiazdkami oznaczaj tylko odpowiedź (*odpowiedź*, bez spacji po pierwszej gwiazdce), a nie wypunktowanie ani mnożenie (zapisz 2 × 3).',
	'answer_not_object' => '%s: odpowiedź %d musi być obiektem {"text": ..., "correct": ...}.',
	'no_correct_answer' => '%s: żadna odpowiedź nie ma "correct": true.',
	'card_not_object' => '%s: musi być obiektem {"front": ..., "back": ...}.',
	'panel_not_object' => '%s: musi być obiektem {"title": ..., "content": ...}.',
	'block_not_object' => '%s: musi być obiektem {"text_with_blanks": ...}.',
	'correct_invalid' => '%s: pole "correct" musi mieć wartość true albo false.',
	'truefalse_correct_required' => 'Pole "correct" (true/false) jest wymagane.',
	'char_sing' => 'znak',
	'char_few' => 'znaki',
	'char_many' => 'znaków',
	'lbl_title' => 'Tytuł ("title")',
	'lbl_cards' => 'Fiszki ("cards")',
	'lbl_panels' => 'Panele ("panels")',
	'lbl_blocks' => 'Bloki tekstu ("blocks")',
	'lbl_statement' => 'Stwierdzenie ("statement")',
	'lbl_text_blanks' => 'Tekst z lukami ("text_with_blanks")',
	'lbl_question_bare' => 'Pytanie',
	'lbl_n_card' => 'Fiszka %d',
	'lbl_n_panel' => 'Panel %d',
	'lbl_n_block' => 'Blok %d',
	'lbl_sub_n_answer' => '%s: odpowiedź %d',
	'lbl_sub_content' => ': treść ("content")',
	'lbl_sub_front' => ': przód ("front")',
	'lbl_sub_back' => ': tył ("back")',
	'lbl_sub_title' => ': tytuł ("title")',
	'lbl_sub_answers' => ': odpowiedzi ("answers")',
	'lbl_sub_question' => ': pytanie ("question")',
	'lbl_sub_text_blanks' => ': tekst z lukami ("text_with_blanks")',
	'lbl_sub_feedback' => ': komentarz ("feedback")',
	'lbl_feedback_correct' => 'Komentarz do poprawnej odpowiedzi ("feedback_correct")',
	'lbl_feedback_wrong' => 'Komentarz do błędnej odpowiedzi ("feedback_wrong")',
	'lbl_instruction' => 'Polecenie ("instruction")',
	'lbl_description' => 'Opis ("description")',
	'lbl_sub_tip' => ': podpowiedź ("tip")',
	'errors_intro' => 'JSON ma błędy:',
	'errors_outro' => 'Wklej tę listę do czatu i poproś o poprawiony JSON.',
);
