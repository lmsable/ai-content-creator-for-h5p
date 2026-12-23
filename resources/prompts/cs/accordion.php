<?php
/**
 * Prompt specification for the "accordion" content type - Czech.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'task' => 'Vytvoř akordeon s %d panely (FAQ nebo tematické sekce). Každý panel odpovídá na jednu běžnou otázku nebo vysvětluje jednu zásadu — stručně, ale úplně.',

	'rules' => [
		'Každý panel má „title" (nadpis, max. 150 znaků) a „content" (obsah, max. 2000 znaků).',
		'Panely v konvenci FAQ (otázka-odpověď) nebo tematické sekce — vždy praktické, ne abstraktní.',
		'Začni nejčastější otázkou, skončí panelem shrnujícím klíčové zásady.',
	],

	'schema' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "accordion",
  "title": "Nadpis akordeonů (max. 150 znaků)",
  "panels": [
    { "title": "Nadpis sekce (max. 150 znaků)", "content": "<p>Obsah sekce v HTML, max. 2000 znaků.</p>" },
    { "title": "Druhá sekce", "content": "<p>Podrobné vysvětlení.</p><ul><li>bod 1</li><li>bod 2</li></ul>" }
  ]
}
JSON,

	'example' => <<<'JSON'
{
  "schema": "h5p-ai/v1",
  "type": "accordion",
  "title": "Často kladené otázky: Bezpečná práce na dálku",
  "panels": [
    {
      "title": "Mohu používat Wi-Fi v kavárně?",
      "content": "<p>Vyhýbej se veřejným sítím bez hesla. Pokud to musíš, používej <strong>VPN</strong> — šifruje veškerou komunikaci.</p><p>V kanceláři používej pouze firemní Wi-Fi (heslo ti poskytne správce).</p>"
    },
    {
      "title": "Jak bezpečně odesílat dokumenty?",
      "content": "<p>Místo příloh v e-mailu používej <strong>firemní úložiště</strong> (např. SharePoint, OneDrive) a sdílej odkaz s omezeným přístupem.</p><p>Před odesláním zkontroluj, že dokument neobsahuje citlivá data (hesla, rodná čísla, čísla účtů).</p>"
    },
    {
      "title": "Mohu sdílet heslo se spolupracovníky?",
      "content": "<p><strong>Ne.</strong> Každý zaměstnanec má vlastní účet — díky tomu je vidět, kdo co udělal.</p><p>Pokud někdo potřebuje přístup, měl by požádat správce o udělení oprávnění, ne si půjčit heslo.</p>"
    },
    {
      "title": "Co dělat, když se někdo vydávál za mě v e-mailu?",
      "content": "<p>Okamžitě změň heslo, zapni dvoustupňové ověřování a upozorni správce.</p><p>Také zkontroluj historii přihlášení — správce může odhlásit a zablokovat podezřelé relace.</p>"
    }
  ]
}
JSON,
];
