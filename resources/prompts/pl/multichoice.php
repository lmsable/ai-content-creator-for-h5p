<?php
/**
 * Prompt specification for the "multichoice" content type - Polish.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Przygotuj JEDNO pytanie wyboru z %d odpowiedziami. Jeśli poprawna ma być więcej niż jedna odpowiedź, oznacz je wszystkie "correct": true - ćwiczenie samo przełączy się w tryb wielokrotnego wyboru. Do każdej odpowiedzi dodaj krótki feedback wyjaśniający, dlaczego jest poprawna lub błędna.',

	'rules' => [
		'Odpowiedzi ("answers") to tablica 2-5 obiektów { "text", "correct", "feedback" }.',
		'Co najmniej jedna odpowiedź musi mieć "correct": true.',
		'Błędne odpowiedzi mają być wiarygodne - typowe pomyłki, nie absurdy.',
		'Tekst odpowiedzi maks. 200 znaków, feedback zwięzły (1-2 zdania).',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "multichoice",
  "title": "Tytuł ćwiczenia (maks. 150 znaków)",
  "question": "Treść pytania (maks. 300 znaków)",
  "answers": [
    { "text": "Odpowiedź poprawna", "correct": true, "feedback": "Komentarz po wybraniu (opcjonalny)" },
    { "text": "Odpowiedź błędna", "correct": false, "feedback": "Dlaczego to błąd (opcjonalnie)" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "multichoice",
  "title": "Reakcja na podejrzany e-mail",
  "question": "Otrzymujesz e-mail z linkiem do „pilnej aktualizacji danych kadrowych”. Nadawca wygląda znajomo, ale adres jest z zewnętrznej domeny. Co robisz?",
  "answers": [
    { "text": "Zgłaszam wiadomość do działu IT i nie klikam w link.", "correct": true, "feedback": "Tak - zgłoszenie pozwala ochronić także innych pracowników." },
    { "text": "Klikam w link, ale nie podaję hasła.", "correct": false, "feedback": "Samo otwarcie linku może uruchomić złośliwy kod lub potwierdzić aktywność adresu." },
    { "text": "Odpowiadam nadawcy z pytaniem, czy wiadomość jest prawdziwa.", "correct": false, "feedback": "Odpowiadasz przestępcy - potwierdzi, że wiadomość jest „prawdziwa”." },
    { "text": "Usuwam wiadomość i nikomu o niej nie mówię.", "correct": false, "feedback": "Bez zgłoszenia inni pracownicy mogą dać się złapać na tę samą wiadomość." }
  ]
}
JSON,
];
