<?php
/**
 * Prompt specification for the "truefalse" content type - Polish.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Przygotuj JEDNO stwierdzenie typu prawda/fałsz. Stwierdzenie ma sprawdzać zrozumienie tematu, a nie pamięć do szczegółów - unikaj pytań podchwytliwych opartych na pojedynczym słowie.',

	'rules' => [
		'Pole "correct" mówi, czy stwierdzenie jest PRAWDZIWE (true) czy FAŁSZYWE (false).',
		'Dodaj oba pola feedbacku: "feedback_correct" i "feedback_wrong" - po 1-2 zdania wyjaśnienia.',
		'Stwierdzenie ma być jednoznaczne - bez „zwykle", „czasami" i podwójnych przeczeń.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "truefalse",
  "title": "Tytuł ćwiczenia (maks. 150 znaków)",
  "statement": "Stwierdzenie do oceny (maks. 300 znaków)",
  "correct": true,
  "feedback_correct": "Komentarz przy poprawnej odpowiedzi (opcjonalny)",
  "feedback_wrong": "Komentarz przy błędnej odpowiedzi (opcjonalny)"
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "truefalse",
  "title": "Hasła w pracy zdalnej",
  "statement": "Zapisanie hasła w menedżerze haseł jest bezpieczniejsze niż zapamiętanie jednego prostego hasła używanego we wszystkich systemach.",
  "correct": true,
  "feedback_correct": "Tak - menedżer haseł pozwala mieć inne, silne hasło do każdego systemu.",
  "feedback_wrong": "Jedno wspólne hasło oznacza, że wyciek z jednego serwisu otwiera wszystkie pozostałe."
}
JSON,
];
