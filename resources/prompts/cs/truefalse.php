<?php
/**
 * Prompt specification for the "truefalse" content type - Czech.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Vytvoř JEDNO tvrzení typu pravda/nepravda. Tvrzení má prověřovat porozumění tématu, ne paměť detailů — vyhýbej se záludným otázkám založeným na jediném slově.',

	'rules' => [
		'Pole „correct" říká, zda je tvrzení PRAVDIVÉ (true) nebo NEPRAVDIVÉ (false).',
		'Přidej obě zpětnovazební pole: „feedback_correct" a „feedback_wrong" — po 1-2 větách vysvětlení.',
		'Tvrzení má být jednoznačné — bez „obvykle", „někdy" a dvojitých zápořů.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "truefalse",
  "title": "Nadpis cvičení (max. 150 znaků)",
  "statement": "Tvrzení k vyhodnocení (max. 300 znaků)",
  "correct": true,
  "feedback_correct": "Komentář ke správné odpovědi (volitelný)",
  "feedback_wrong": "Komentář k chybné odpovědi (volitelný)"
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "truefalse",
  "title": "Hesla v práci na dálku",
  "statement": "Uložení hesla do správce hesel je bezpečnější než zapamatování jednoho jednoduchého hesla používaného všude.",
  "correct": true,
  "feedback_correct": "Ano — správce hesel ti umožní mít jiné, silné heslo na každý systém.",
  "feedback_wrong": "Jedno sdílené heslo znamená, že porušení jednoho servisu otvírá všechny zbývající."
}
JSON,
];
