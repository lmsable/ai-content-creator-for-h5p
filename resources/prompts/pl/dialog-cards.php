<?php
/**
 * Prompt specification for the "dialog-cards" content type - Polish.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Przygotuj zestaw %d fiszek edukacyjnych (pytania na przodzie, odpowiedzi na tyle). Każda fiszka powinna uczyć jednego pojęcia lub rozróżnienia. Przód niech będzie krótki (pojęcie, pytanie, słowa kluczowe), tył zawiera pełną, ale zwięzłą definicję z kontekstem praktycznym. Opcjonalne wskazówki pomagają przed odsłonięciem odpowiedzi.',

	'rules' => [
		'Każda fiszka: "front" (pojęcie/pytanie, max 150 znaków), "back" (definicja/odpowiedź, max 300 znaków), "tip" (opcjonalna podpowiedź, pusty string jeśli nie potrzebna).',
		'Przód: krótkie pojęcie, pytanie, słowa klucze - czytaj się w 3-5 sekund.',
		'Tył: praktyczna definicja lub wyjaśnienie, zawieraj kontekst (np. "w biurze", "w systemach IT", "w prawie").',
		'Wskazówka ("tip"): jedna podpowiedź, która naprowadza bez zdradzania odpowiedzi.',
		'Nie dubluj pojęć - każda fiszka uczy czegoś innego.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "dialog-cards",
  "title": "Tytuł fiszek (maks. 150 znaków)",
  "description": "Opcjonalny opis, pusty string jeśli nie potrzebny",
  "cards": [
    { "front": "Pytanie lub pojęcie (maks. 150 znaków)", "back": "Odpowiedź lub definicja (maks. 300 znaków)", "tip": "Opcjonalna podpowiedź (pusty string jeśli brak)" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "dialog-cards",
  "title": "RODO - pojęcia w praktyce biurowej",
  "description": "Fiszki uczą rozpoznawać kluczowe terminy RODO w rzeczywistych scenariuszach biurowych.",
  "cards": [
    { "front": "Administrator danych", "back": "Osoba lub organizacja, która decyduje o celach i sposobach przetwarzania danych osobowych. W firmie - najczęściej sama firma (pracodawca).", "tip": "Myśl: kto ma władzę decyzyjną?" },
    { "front": "Pracownik przetwarzający dane", "back": "Osoba działająca na polecenie administratora i przetwarzająca dane (np. HR, księgowość, IT). Nie podejmuje samodzielnie decyzji o danych.", "tip": "Myśl: kto wykonuje na polecenie?" },
    { "front": "Dane osobowe", "back": "Każda informacja o zidentyfikowanej lub możliwej do zidentyfikowania osobie fizycznej. Np. imię, PESEL, email, IP, zdjęcie, nawet pseudonim.", "tip": "Myśl: czy można zidentyfikować osobę?" },
    { "front": "Zgoda", "back": "Dobrowolne, jednoznaczne i świadome oświadczenie woli osoby, której dane dotyczą. Musi być wyraźna - domyślnie zaznaczony checkbox to za mało.", "tip": "Myśl: czy osoba realnie miała wybór?" },
    { "front": "Prawo do bycia zapomnianym", "back": "Prawo do usunięcia danych osobowych. Administrator musi usunąć dane na żądanie, chyba że przepisy nakazują je przechowywać (np. dokumenty podatkowe przez 5 lat).", "tip": "Myśl: czy istnieje prawny powód, by dane zatrzymać?" },
    { "front": "Naruszenie ochrony danych", "back": "Incydent prowadzący do zniszczenia, utraty, zmiany lub ujawnienia danych osobowych. Poważne naruszenie zgłasza się do UODO w ciągu 72 godzin od wykrycia.", "tip": "Myśl: kogo trzeba powiadomić i w jakim czasie?" }
  ]
}
JSON,
];
