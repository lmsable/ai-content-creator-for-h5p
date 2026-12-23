<?php
/**
 * Prompt specification for the "multichoice" content type - Czech.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Vytvoř JEDNU otázku s výběrem s %d možnostmi odpovědí. Pokud má být správných více než jedna odpověď, označ je všechny „correct”: true — cvičení se automaticky přepne do režimu vícenásobného výběru. Ke každé odpovědi přidej krátkou zpětnou vazbu vysvětlující, proč je správná či chybná.',

	'rules' => [
		'Odpovědi („answers”) jsou pole 2-5 objektů { „text”, „correct”, „feedback” }.',
		'Alespoň jednaodpověď musí mít „correct”: true.',
		'Nesprávné odpovědi mají být věrohodné — typické chyby, ne nesmysly.',
		'Text odpovědi max. 200 znaků, zpětná vazba stručná (1-2 věty).',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "multichoice",
  "title": "Nadpis cvičení (max. 150 znaků)",
  "question": "Text otázky (max. 300 znaků)",
  "answers": [
    { "text": "Správná odpověď", "correct": true, "feedback": "Zpráva při výběru (volitelný)" },
    { "text": "Nesprávná odpověď", "correct": false, "feedback": "Proč je to špatně (volitelně)" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "multichoice",
  "title": "Odpověď na podezřelý e-mail",
  "question": "Obdržíš e-mail s odkazem na „pilnou aktualizaci údajů zaměstnanců”. Odesílatel vypadá povědomě, ale adresa je z externí domény. Co uděláš?",
  "answers": [
    { "text": "Nahlásím zprávu IT a neklikám na odkaz.", "correct": true, "feedback": "Správně — nahlášení chrání také ostatní zaměstnance." },
    { "text": "Kliknu na odkaz, ale nezadám heslo.", "correct": false, "feedback": "Pouhé otevření odkazu může spustit škodlivý kód nebo potvrdit aktivnost adresy." },
    { "text": "Odpovím odesílateli, zda je zpráva skutečná.", "correct": false, "feedback": "Odpovídáš útočníkovi — potvrdí, že je zpráva „skutečná”." },
    { "text": "Zmažu zprávu a nikomu o ní neřeknu.", "correct": false, "feedback": "Bez nahlášení se ostatní zaměstnanci mohou na stejný podvod chytit." }
  ]
}
JSON,
];
