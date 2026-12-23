<?php
/**
 * Prompt specification for the "dialog-cards" content type - Czech.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Vytvoř sadu %d vzdělávacích flash kartiček (otázky na přední straně, odpovědi na zadní straně). Každá kartička má učit jeden koncept nebo rozlišení. Přední strana je krátká (koncept, otázka, klíčová slova); zadní strana obsahuje úplné, ale stručné vysvětlení s praktickým kontextem. Volitelné tipy pomáhají před odhalením odpovědi.',

	'rules' => [
		'Každá kartička: „front" (koncept/otázka, max 150 znaků), „back" (definice/odpověď, max 300 znaků), „tip" (volitelný tip, prázdný řetězec pokud není).',
		'Přední strana: krátký koncept, otázka, klíčová slova — čtení v 3-5 sekundách.',
		'Zadní strana: praktické vysvětlení nebo definice, zahrň kontext (např. „v kanceláři", „v IT systémech", „v právu").',
		'Tip („tip"): jeden poradit, který napovídá bez prozrazení odpovědi.',
		'Žádné duplikáty konceptů — každá kartička učí něco jiného.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "dialog-cards",
  "title": "Nadpis kartiček (max. 150 znaků)",
  "description": "Volitelný popis, prázdný řetězec pokud není potřeba",
  "cards": [
    { "front": "Otázka nebo koncept (max. 150 znaků)", "back": "Odpověď nebo definice (max. 300 znaků)", "tip": "Volitelný tip (prázdný řetězec pokud není)" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "dialog-cards",
  "title": "GDPR — pojmy v kancelářské praxi",
  "description": "Kartičky učí rozpoznávat klíčové termíny GDPR v reálných kancelářských scénářích.",
  "cards": [
    { "front": "Správce dat", "back": "Osoba nebo organizace, která rozhoduje o účelech a způsobech zpracování osobních údajů. V podniku — obvykle sám podnik (zaměstnavatel).", "tip": "Myšlenka: kdo má rozhodovací pravomoc?" },
    { "front": "Zpracovatel dat", "back": "Osoba jednající na pokyn správce a zpracovávající údaje (např. HR, účetnictví, IT). Samostatně nerozhoduje o datech.", "tip": "Myšlenka: kdo provádí na pokyn?" },
    { "front": "Osobní údaje", "back": "Jakákoli informace o identifikované nebo identifikovatelné fyzické osobě. Např. jméno, rodné číslo, e-mail, IP, foto, dokonce přezdívka.", "tip": "Myšlenka: lze identifikovat osobu?" },
    { "front": "Souhlas", "back": "Dobrovolné, jednoznačné a vědomé prohlášení vůle subjektu údajů. Musí být výslovné — předem zaškrtnuté políčko nestačí.", "tip": "Myšlenka: měla osoba skutečnou volbu?" },
    { "front": "Právo být zapomenuto", "back": "Právo na smazání osobních údajů. Správce musí smazat údaje na žádost, pokud zákony nevyžadují jejich uchovávání (např. daňové doklady 5 let).", "tip": "Myšlenka: existuje právní důvod k uchování?" },
    { "front": "Porušení ochrany dat", "back": "Incident vedoucí ke zničení, ztrátě, změně nebo zveřejnění osobních údajů. Vážné porušení se hlásí úřadu do 72 hodin od zjištění.", "tip": "Myšlenka: koho informovat a v jakém čase?" }
  ]
}
JSON,
];
