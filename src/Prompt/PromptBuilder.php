<?php
/**
 * Brief -> chatbot prompt.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace LMSable\AiContentCreatorH5P\Prompt;

use LMSable\AiContentCreatorH5P\Support\Lang;
use LMSable\AiContentCreatorH5P\Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the prompt the user pastes into their own chatbot. The prompt asks for a
 * single h5p-ai/v1 JSON block; the prompt language (en, pl, cs) is independent from
 * the content language.
 */
final class PromptBuilder {

	/**
	 * Common string in the prompt locale, English fallback.
	 *
	 * @param string $locale Prompt locale.
	 * @param string $key    Key.
	 */
	private static function common( string $locale, string $key ): string {
		$rules = Lang::loadPrompt( $locale, 'common' );
		if ( ! isset( $rules[ $key ] ) ) {
			$rules = Lang::loadPrompt( 'en', 'common' );
		}
		return isset( $rules[ $key ] ) && is_string( $rules[ $key ] ) ? $rules[ $key ] : '';
	}

	/**
	 * Content language rule: catalog of the prompt locale, then English, then a
	 * sentence built from the language name, so an unknown code never turns into
	 * a rule for another language.
	 *
	 * @param string $lang   Content language code.
	 * @param string $locale Prompt locale.
	 */
	private static function langRule( string $lang, string $locale ): string {
		$rule = self::common( $locale, 'lang_rule_' . $lang );
		if ( '' !== $rule ) {
			return $rule;
		}
		$en    = Lang::loadPrompt( 'en', 'common' );
		$names = isset( $en['lang_names'] ) ? (array) $en['lang_names'] : array();
		$name  = isset( $names[ $lang ] ) ? $names[ $lang ] : strtoupper( $lang );

		return 'All exercise content (title, texts, questions, answers, feedback) in '
			. $name . ' at native speaker level. JSON keys and structure remain unchanged.';
	}

	/**
	 * Tone: array( label for the context, rule for the chatbot ).
	 *
	 * @param string $tone   Tone key.
	 * @param string $locale Prompt locale.
	 * @return string[]
	 */
	public static function toneSpec( string $tone, string $locale ): array {
		$tone = in_array( $tone, array( 'neutral', 'compliance', 'sales', 'onboarding' ), true ) ? $tone : 'neutral';
		return array(
			self::common( $locale, 'tone_' . $tone . '_label' ),
			self::common( $locale, 'tone_' . $tone . '_rule' ),
		);
	}

	/**
	 * Instruction for working with source material, by fidelity (1-5).
	 *
	 * @param int    $fidelity 1-5.
	 * @param string $locale   Prompt locale.
	 * @param string $where    'inline' (pasted in the prompt) or 'file' (attached in the chat).
	 */
	private static function fidelityInstruction( int $fidelity, string $locale, string $where ): string {
		$level = $fidelity <= 2 ? 'low' : ( $fidelity >= 4 ? 'high' : 'medium' );
		return self::common( $locale, 'file' === $where ? 'fidelity_file_' . $level : 'fidelity_' . $level );
	}

	/**
	 * Source material mode: 'none' | 'text' | 'file'. Without a valid mode, non-empty
	 * source text means 'text'.
	 *
	 * @param array $brief Brief.
	 */
	public static function sourceMode( array $brief ): string {
		$mode = isset( $brief['source_mode'] ) ? (string) $brief['source_mode'] : '';
		if ( in_array( $mode, array( 'none', 'text', 'file' ), true ) ) {
			return $mode;
		}
		$text = isset( $brief['source_text'] ) ? trim( (string) $brief['source_text'] ) : '';
		return '' !== $text ? 'text' : 'none';
	}

	/**
	 * Builds the prompt.
	 *
	 * @param string $type  Type slug (one of Types::all()).
	 * @param array  $brief Brief: topic, audience?, level? (basic, intermediate, advanced), goal?, lang, tone, fidelity, count,
	 *                      source_mode, source_text, prompt_locale.
	 */
	public static function build( string $type, array $brief ): string {
		list( $min, $max, $default ) = Types::countBounds( $type );

		$wanted = isset( $brief['count'] ) ? (int) $brief['count'] : 0;
		$count  = $wanted > 0 ? max( $min, min( $max, $wanted ) ) : $default;

		$locale = isset( $brief['prompt_locale'] ) && in_array( $brief['prompt_locale'], Lang::LOCALES, true ) ? $brief['prompt_locale'] : 'en';
		$spec   = Lang::loadPrompt( $locale, $type );
		if ( empty( $spec['task'] ) ) {
			$spec = Lang::loadPrompt( 'en', $type );
		}
		$task = (string) $spec['task'];
		if ( false !== strpos( $task, '%d' ) ) {
			$task = sprintf( $task, $count );
		}

		$lang     = isset( $brief['lang'] ) ? (string) $brief['lang'] : 'en';
		$tone     = self::toneSpec( isset( $brief['tone'] ) ? (string) $brief['tone'] : 'neutral', $locale );
		$fidelity = isset( $brief['fidelity'] ) ? (int) $brief['fidelity'] : 3;

		$ctx = array( self::common( $locale, 'ctx_topic' ) . ( isset( $brief['topic'] ) ? $brief['topic'] : '' ) );
		if ( '' !== (string) ( $brief['audience'] ?? '' ) ) {
			$ctx[] = self::common( $locale, 'ctx_audience' ) . $brief['audience'];
		}
		if ( ! empty( $brief['level'] ) ) {
			$level = self::common( $locale, 'level_' . $brief['level'] );
			$ctx[] = self::common( $locale, 'ctx_level' ) . ( '' !== $level ? $level : $brief['level'] );
		}
		if ( '' !== (string) ( $brief['goal'] ?? '' ) ) {
			$ctx[] = self::common( $locale, 'ctx_goal' ) . $brief['goal'];
		}
		$ctx[] = self::common( $locale, 'ctx_tone' ) . $tone[0];

		$rules = array_merge(
			array(
				self::common( $locale, 'rule_json_only' ),
				sprintf( self::common( $locale, 'rule_schema_type' ), $type ),
				self::langRule( $lang, $locale ),
				$tone[1],
				// Only the accordion's text field keeps lists and headings (see the H5P semantics).
				self::common( $locale, 'accordion' === $type ? 'rule_html_tags' : 'rule_html_tags_simple' ),
				self::common( $locale, 'rule_no_media' ),
			),
			isset( $spec['rules'] ) ? (array) $spec['rules'] : array()
		);
		$rules_md = '';
		foreach ( $rules as $i => $r ) {
			$rules_md .= ( $i + 1 ) . '. ' . $r . "\n";
		}

		// The material must not close its own block.
		$source      = isset( $brief['source_text'] ) ? str_ireplace( '</source_material', '< /source_material', trim( (string) $brief['source_text'] ) ) : '';
		$source_mode = self::sourceMode( $brief );
		$source_md   = '';
		if ( 'file' === $source_mode ) {
			// The material is attached in the chat window; nothing of it is sent here.
			$source_md = '## ' . self::common( $locale, 'source_header' ) . "\n"
				. self::common( $locale, 'source_file_instruction' ) . "\n"
				. self::fidelityInstruction( $fidelity, $locale, 'file' ) . "\n\n";
		} elseif ( 'text' === $source_mode && '' !== $source ) {
			$source_md = '## ' . self::common( $locale, 'source_header' ) . "\n"
				. self::fidelityInstruction( $fidelity, $locale, 'inline' ) . "\n"
				. self::common( $locale, 'source_inline_note' ) . "\n\n"
				. "<source_material>\n" . $source . "\n</source_material>\n\n";
		}

		return self::common( $locale, 'intro_text' ) . "\n\n"
			. '## ' . self::common( $locale, 'context_header' ) . "\n- " . implode( "\n- ", $ctx ) . "\n\n"
			. $source_md
			. '## ' . self::common( $locale, 'task_header' ) . "\n" . $task . "\n\n"
			. '## ' . self::common( $locale, 'rules_header' ) . "\n" . $rules_md . "\n"
			. '## ' . self::common( $locale, 'schema_header' ) . "\n```json\n" . $spec['schema'] . "\n```\n\n"
			. '## ' . self::common( $locale, 'example_header' ) . "\n```json\n" . $spec['example'] . "\n```\n";
	}
}
