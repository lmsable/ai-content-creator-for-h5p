<?php
/**
 * Prompt specification for the "accordion" content type - Polish.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Przygotuj akordeon złożony z %d paneli (FAQ lub sekcje tematyczne). Każdy panel odpowiada na jedno typowe pytanie albo wyjaśnia jedną zasadę - zwięźle, ale kompletnie.',

	'rules' => [
		'Każdy panel ma "title" (nagłówek, maks. 150 znaków) i "content" (treść, maks. 2000 znaków).',
		'Panele w konwencji FAQ (pytanie-odpowiedź) albo sekcji tematycznych - zawsze praktyczne, nie abstrakcyjne.',
		'Zacznij od najczęściej zadawanego pytania, zakończ panelem podsumowującym najważniejsze zasady.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "accordion",
  "title": "Tytuł akordeonów (maks. 150 znaków)",
  "panels": [
    { "title": "Nagłówek sekcji (maks. 150 znaków)", "content": "<p>Treść sekcji w HTML, maks. 2000 znaków.</p>" },
    { "title": "Druga sekcja", "content": "<p>Szczegółowe wyjaśnienie.</p><ul><li>punkt 1</li><li>punkt 2</li></ul>" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "accordion",
  "title": "FAQ: Bezpieczna praca zdalna",
  "panels": [
    {
      "title": "Czy mogę korzystać z Wi-Fi w kawiarni?",
      "content": "<p>Unikaj publicznych sieci bez hasła. Jeśli musisz, używaj <strong>VPN</strong> - to szyfruje całą komunikację.</p><p>W biurze używaj tylko firmowego Wi-Fi (hasło Ci poda administrator).</p>"
    },
    {
      "title": "Jak bezpiecznie przesyłać dokumenty?",
      "content": "<p>Zamiast załączników w mailu używaj <strong>firmowego dysku</strong> (np. SharePoint, OneDrive) i udostępniaj link z ograniczonym dostępem.</p><p>Przed wysłaniem sprawdź, czy dokument nie zawiera danych wrażliwych (hasła, PESEL, numery kont).</p>"
    },
    {
      "title": "Czy mogę udostępniać hasła współpracownikom?",
      "content": "<p><strong>Nie.</strong> Każdy pracownik ma własne konto - dzięki temu wiadomo, kto wykonał jaką operację.</p><p>Jeśli ktoś potrzebuje dostępu, powinien poprosić administratora o nadanie uprawnień, a nie pożyczać hasło.</p>"
    },
    {
      "title": "Co zrobić, gdy ktoś podszył się pode mnie w mailu?",
      "content": "<p>Natychmiast zmień hasło, włącz weryfikację dwuetapową i powiadom administratora.</p><p>Sprawdź też historię logowań na koncie - podejrzane sesje administrator może wylogować i zablokować.</p>"
    }
  ]
}
JSON,
];
