<?php
/**
 * Prompt specification for the "blanks" content type - Czech.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Vytvoř cvičení doplňování mezer skladající se z %d bloků textu. Každý blok je 1-3 věty s 1-3 mezerami. Umisťuj mezery na klíčová slova tématu (termíny, čísla, jména), nikdy na náhodná slova.',

	'rules' => [
		'Mezera je slovo nebo krátká fráze v hvězdičkách: *odpověď*. Alternativní správné odpovědi (včetně čísel a zkratek, např. *dva/2*) oddělené lomítkem. Nápověda za dvojtečkou: *odpověď:nápověda*.',
		'Nikdy nedávej dvojtečku ani lomítko přímo do odpovědi: čas (8:30), jednotka (km/h), zlomek (1/2) ani webová adresa nemohou být mezerou, protože H5P čte ":" jako nápovědu a "/" jako další variantu odpovědi. Vynech jiné slovo nebo napiš odpověď slovy.',
		'Používej hvězdičky VÝHRADNĚ pro mezery - žádné tučné písmo ani seznamy hvězdičkami.',
		'Nepoužívej HTML značky v „text_with_blanks" - čistý text s notací mezer.',
		'Odpověď v mezeře má být krátká (1-3 slova) a jednoznačná v kontextu.',
	],

	'schema' => '{
  "schema": "h5p-ai/v1",
  "type": "blanks",
  "title": "Nadpis cvičení (max. 150 znaků)",
  "instruction": "Pokyny pro účastníka (volitelné, max. 300 znaků)",
  "blocks": [
    { "text_with_blanks": "Text s mezerami v notaci *odpověď*. Varianty: *odp1/odp2*, nápověda: *odpověď:nápověda*." },
    { "text_with_blanks": "Další blok textu s alespoň jednou *mezerou*." }
  ]
}',

	'example' => '{
  "schema": "h5p-ai/v1",
  "type": "blanks",
  "title": "Zásady zálohování dat",
  "instruction": "Vyplň mezery v textu o zálohách dat.",
  "blocks": [
    { "text_with_blanks": "Pravidlo 3-2-1 znamená: tři kopie dat, na *dvou/2* různých médiích, s jednou kopií uloženou *mimo firmu:mimo kancelář*." },
    { "text_with_blanks": "Zálohy by měly být pravidelně *testovány*, protože záloha, kterou nelze obnovit, je bezcenná." }
  ]
}',
];
