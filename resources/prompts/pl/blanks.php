<?php
/**
 * Prompt specification for the "blanks" content type - Polish.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Przygotuj ćwiczenie uzupełniania luk złożone z %d bloków tekstu. Każdy blok to 1-3 zdania z 1-3 lukami. Luki umieszczaj na słowach kluczowych dla tematu (terminy, liczby, nazwy), nigdy na przypadkowych słowach.',

	'rules' => [
		'Luka to słowo lub krótka fraza ujęta w gwiazdki: *odpowiedź*. Alternatywne poprawne odpowiedzi (także liczby i skróty, np. *dwóch/2*) oddzielaj ukośnikiem. Podpowiedź po dwukropku: *odpowiedź:podpowiedź*.',
		'Nigdy nie umieszczaj dwukropka ani ukośnika w samej odpowiedzi: godzina (8:30), jednostka (km/h), ułamek (1/2) ani adres strony nie mogą być luką, bo H5P odczytuje ":" jako podpowiedź, a "/" jako inny wariant odpowiedzi. Zrób lukę na innym słowie albo zapisz odpowiedź słownie.',
		'Gwiazdek używaj WYŁĄCZNIE do oznaczania luk - żadnego pogrubiania ani wypunktowań gwiazdkami.',
		'W polach "text_with_blanks" nie używaj znaczników HTML - czysty tekst z notacją luk.',
		'Odpowiedź w luce ma być krótka (1-3 słowa) i jednoznaczna w danym kontekście.',
	],

	'schema' => '{
  "schema": "h5p-ai/v1",
  "type": "blanks",
  "title": "Tytuł ćwiczenia (maks. 150 znaków)",
  "instruction": "Polecenie dla uczestnika (opcjonalne, maks. 300 znaków)",
  "blocks": [
    { "text_with_blanks": "Tekst z lukami w notacji *odpowiedź*. Warianty: *odp1/odp2*, podpowiedź: *odpowiedź:podpowiedź*." },
    { "text_with_blanks": "Kolejny blok tekstu z co najmniej jedną *luką*." }
  ]
}',

	'example' => '{
  "schema": "h5p-ai/v1",
  "type": "blanks",
  "title": "Zasady tworzenia kopii zapasowych",
  "instruction": "Uzupełnij luki w tekście o kopiach zapasowych.",
  "blocks": [
    { "text_with_blanks": "Reguła 3-2-1 oznacza: trzy kopie danych, na *dwóch/2* różnych nośnikach, w tym jedna kopia poza *firmą/biurem:miejsce pracy*." },
    { "text_with_blanks": "Kopie zapasowe należy regularnie *testować*, bo kopia, której nie da się odtworzyć, jest bezwartościowa." }
  ]
}',
];
