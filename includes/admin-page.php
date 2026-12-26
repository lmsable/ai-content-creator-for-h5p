<?php
/**
 * Creator screen in wp-admin (H5P submenu): brief -> prompt -> pasted JSON -> H5P content.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL of the creator screen.
 */
function accfh_page_url() {
	return admin_url( 'admin.php?page=accfh-creator' );
}

/**
 * Registers the screen under the H5P Content menu.
 */
function accfh_admin_menu() {
	if ( ! accfh_h5p_active() ) {
		return;
	}
	$title = __( 'AI Content Creator', 'ai-content-creator-for-h5p' );
	// Access follows accfh_user_can() (default: edit_h5p_contents), so the filter controls the screen too.
	$capability = accfh_user_can() ? 'read' : 'do_not_allow';
	add_submenu_page( 'h5p', $title, $title, $capability, 'accfh-creator', 'accfh_render_admin_page' );
}
add_action( 'admin_menu', 'accfh_admin_menu', 20 );

/**
 * "Open creator" link on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function accfh_action_links( $links ) {
	if ( accfh_h5p_active() && accfh_user_can() ) {
		array_unshift( $links, '<a href="' . esc_url( accfh_page_url() ) . '">' . esc_html__( 'Open creator', 'ai-content-creator-for-h5p' ) . '</a>' );
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( ACCFH_FILE ), 'accfh_action_links' );

/**
 * Assets of the creator screen only.
 *
 * @param string $hook_suffix Screen hook.
 */
function accfh_enqueue_assets( $hook_suffix ) {
	if ( false === strpos( (string) $hook_suffix, 'accfh-creator' ) ) {
		return;
	}
	wp_enqueue_style( 'accfh-admin', ACCFH_URL . 'assets/admin.css', array(), ACCFH_VERSION );
	wp_enqueue_script( 'accfh-admin', ACCFH_URL . 'assets/admin.js', array(), ACCFH_VERSION, true );

	$count_labels = array(
		'multichoice'  => __( 'Number of answers', 'ai-content-creator-for-h5p' ),
		'truefalse'    => __( 'Number of items (not applicable)', 'ai-content-creator-for-h5p' ),
		'blanks'       => __( 'Number of text blocks', 'ai-content-creator-for-h5p' ),
		'dialog-cards' => __( 'Number of flashcards', 'ai-content-creator-for-h5p' ),
		'accordion'    => __( 'Number of panels', 'ai-content-creator-for-h5p' ),
	);
	$bounds       = array();
	foreach ( array_keys( \LMSable\AiContentCreatorH5P\Types::all() ) as $type ) {
		$bounds[ $type ] = \LMSable\AiContentCreatorH5P\Types::countBounds( $type );
	}

	wp_localize_script(
		'accfh-admin',
		'accfhConfig',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'accfh_admin' ),
			'defaultLang' => accfh_default_content_lang(),
			'countLabels' => $count_labels,
			'bounds'      => $bounds,
			'i18n'        => array(
				'connection' => __( 'Connection error. Please try again.', 'ai-content-creator-for-h5p' ),
				'expired'    => __( 'Your session has expired. Copy your text, reload the page and try again.', 'ai-content-creator-for-h5p' ),
				'unknown'    => __( 'Unknown error.', 'ai-content-creator-for-h5p' ),
				'created'    => __( 'Created H5P content:', 'ai-content-creator-for-h5p' ),
				'shortcode'  => __( 'Shortcode to insert in a post or lesson:', 'ai-content-creator-for-h5p' ),
				'preview'    => __( 'Preview', 'ai-content-creator-for-h5p' ),
				'edit'       => __( 'Open in H5P Editor', 'ai-content-creator-for-h5p' ),
				/* translators: 1: minimum number, 2: maximum number */
				'range'      => __('Allowed: %1$d to %2$d. Leave empty for the default.', 'ai-content-creator-for-h5p' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'accfh_enqueue_assets' );

/**
 * Renders the creator screen.
 */
function accfh_render_admin_page() {
	if ( ! accfh_user_can() ) {
		wp_die( esc_html__( 'You are not allowed to create H5P content.', 'ai-content-creator-for-h5p' ) );
	}
	if ( ! accfh_h5p_active() ) {
		wp_die( esc_html__( 'The H5P plugin is not active.', 'ai-content-creator-for-h5p' ) );
	}
	$default_lang = accfh_default_content_lang();
	?>
	<div class="wrap accfh-wrap">
		<h1><?php esc_html_e( 'AI Content Creator for H5P', 'ai-content-creator-for-h5p' ); ?></h1>
		<p class="accfh-sub"><?php esc_html_e( 'Create H5P content in three steps: fill in the brief and copy the prompt, paste it into your own ChatGPT, Claude or another chatbot, then paste the JSON answer in step 2. You can refine the created content in the regular H5P editor afterwards (for example, add images).', 'ai-content-creator-for-h5p' ); ?></p>

		<div class="accfh-card">
			<h2><span class="accfh-step">1</span> <?php esc_html_e( 'Brief and prompt', 'ai-content-creator-for-h5p' ); ?></h2>
			<p class="accfh-card-desc"><?php esc_html_e( 'We will turn your answers into a ready prompt for the chat.', 'ai-content-creator-for-h5p' ); ?></p>

			<div class="accfh-grid">
				<div class="accfh-field">
					<label for="accfh-type"><?php esc_html_e( 'Content type', 'ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-type">
						<?php foreach ( accfh_type_labels() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="accfh-field">
					<label for="accfh-count" id="accfh-count-label"><?php esc_html_e( 'Number of answers', 'ai-content-creator-for-h5p' ); ?></label>
					<input type="number" id="accfh-count" min="1" max="50" step="1" placeholder="<?php esc_attr_e( 'default', 'ai-content-creator-for-h5p' ); ?>" aria-describedby="accfh-count-hint">
					<p class="accfh-hint" id="accfh-count-hint"></p>
				</div>
				<div class="accfh-field accfh-field--full">
					<label for="accfh-topic"><?php esc_html_e( 'Topic', 'ai-content-creator-for-h5p' ); ?> <span class="accfh-req" aria-hidden="true">*</span></label>
					<input type="text" id="accfh-topic" required placeholder="<?php esc_attr_e( 'e.g. Secure passwords at work', 'ai-content-creator-for-h5p' ); ?>">
				</div>
				<div class="accfh-field">
					<label for="accfh-audience"><?php esc_html_e( 'Target audience', 'ai-content-creator-for-h5p' ); ?></label>
					<input type="text" id="accfh-audience" placeholder="<?php esc_attr_e( 'e.g. office staff, no technical knowledge', 'ai-content-creator-for-h5p' ); ?>">
				</div>
				<div class="accfh-field">
					<label for="accfh-level"><?php esc_html_e( 'Level', 'ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-level">
						<option value=""><?php esc_html_e( '- select -', 'ai-content-creator-for-h5p' ); ?></option>
						<option value="basic"><?php esc_html_e( 'Basic', 'ai-content-creator-for-h5p' ); ?></option>
						<option value="intermediate"><?php esc_html_e( 'Intermediate', 'ai-content-creator-for-h5p' ); ?></option>
						<option value="advanced"><?php esc_html_e( 'Advanced', 'ai-content-creator-for-h5p' ); ?></option>
					</select>
				</div>
				<div class="accfh-field accfh-field--full">
					<label for="accfh-goal"><?php esc_html_e( 'Learning objective', 'ai-content-creator-for-h5p' ); ?></label>
					<input type="text" id="accfh-goal" placeholder="<?php esc_attr_e( 'e.g. learner creates a strong password and recognizes weak ones', 'ai-content-creator-for-h5p' ); ?>">
				</div>
				<div class="accfh-field">
					<label for="accfh-lang"><?php esc_html_e( 'Content language', 'ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-lang">
						<?php foreach ( accfh_content_languages() as $code => $label ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $default_lang ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="accfh-hint"><?php esc_html_e( 'The language of the generated content. Exercise buttons (e.g. "Check") follow this language too, if the matching H5P library translations are installed.', 'ai-content-creator-for-h5p' ); ?></p>
				</div>
				<div class="accfh-field">
					<label for="accfh-tone"><?php esc_html_e( 'Tone', 'ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-tone">
						<option value="neutral" selected><?php esc_html_e( 'Neutral', 'ai-content-creator-for-h5p' ); ?></option>
						<option value="compliance"><?php esc_html_e( 'Compliance / Regulatory', 'ai-content-creator-for-h5p' ); ?></option>
						<option value="sales"><?php esc_html_e( 'Sales / Motivational', 'ai-content-creator-for-h5p' ); ?></option>
						<option value="onboarding"><?php esc_html_e( 'Onboarding / Friendly', 'ai-content-creator-for-h5p' ); ?></option>
					</select>
				</div>
				<div class="accfh-field accfh-field--full">
					<span class="accfh-label" id="accfh-source-label"><?php esc_html_e( 'Source material (optional)', 'ai-content-creator-for-h5p' ); ?></span>
					<fieldset class="accfh-radios" aria-labelledby="accfh-source-label">
						<label><input type="radio" name="accfh-source-mode" value="none" checked> <?php esc_html_e( 'None - the chat writes from general knowledge of the topic', 'ai-content-creator-for-h5p' ); ?></label>
						<label><input type="radio" name="accfh-source-mode" value="text"> <?php esc_html_e( 'I will paste the material as text (below)', 'ai-content-creator-for-h5p' ); ?></label>
						<label><input type="radio" name="accfh-source-mode" value="file"> <?php esc_html_e( 'I will attach a file (PDF, DOCX...) directly in the chat window', 'ai-content-creator-for-h5p' ); ?></label>
					</fieldset>
					<div id="accfh-file-hint" class="accfh-hintbox" hidden>
						<?php esc_html_e( 'After copying the prompt, open your chatbot, attach the file to your message (paperclip / "Attach") and paste the prompt. The chat reads the material from the file; nothing is uploaded to this site.', 'ai-content-creator-for-h5p' ); ?>
					</div>
					<label class="screen-reader-text" for="accfh-source"><?php esc_html_e( 'Source material', 'ai-content-creator-for-h5p' ); ?></label>
					<textarea id="accfh-source" rows="6" hidden placeholder="<?php esc_attr_e( 'Paste a fragment of a procedure, notes or an article for the chat to base the content on.', 'ai-content-creator-for-h5p' ); ?>"></textarea>
				</div>
				<div class="accfh-field accfh-field--full">
					<label for="accfh-fidelity"><?php esc_html_e( 'Fidelity to the source', 'ai-content-creator-for-h5p' ); ?></label>
					<input type="range" id="accfh-fidelity" min="1" max="5" step="1" value="3">
					<div class="accfh-fidelity-labels"><span><?php esc_html_e( 'Strictly per source', 'ai-content-creator-for-h5p' ); ?></span><span><?php esc_html_e( 'Balanced', 'ai-content-creator-for-h5p' ); ?></span><span><?php esc_html_e( 'Free interpretation', 'ai-content-creator-for-h5p' ); ?></span></div>
					<p class="accfh-hint"><?php esc_html_e( 'Matters only if you provide source material.', 'ai-content-creator-for-h5p' ); ?></p>
				</div>
			</div>

			<p class="accfh-actions">
				<button type="button" class="button button-primary button-hero" id="accfh-gen"><?php esc_html_e( 'Generate prompt', 'ai-content-creator-for-h5p' ); ?></button>
				<span class="spinner" id="accfh-spin1"></span>
			</p>
			<div id="accfh-msg1" class="accfh-err" role="alert" hidden></div>
			<div id="accfh-prompt-box" hidden>
				<label class="screen-reader-text" for="accfh-prompt"><?php esc_html_e( 'Prompt', 'ai-content-creator-for-h5p' ); ?></label>
				<textarea id="accfh-prompt" rows="12" readonly></textarea>
				<p class="accfh-actions">
					<button type="button" class="button" id="accfh-copy"><?php esc_html_e( 'Copy to clipboard', 'ai-content-creator-for-h5p' ); ?></button>
					<button type="button" class="button" id="accfh-download"><?php esc_html_e( 'Download as .md', 'ai-content-creator-for-h5p' ); ?></button>
					<span id="accfh-copied" role="status" hidden><?php esc_html_e( 'Copied.', 'ai-content-creator-for-h5p' ); ?></span>
				</p>
				<div id="accfh-remind" class="accfh-hintbox" hidden><?php esc_html_e( 'Remember to attach the source document (PDF, DOCX...) to the chat conversation. Without it the chatbot cannot read the material.', 'ai-content-creator-for-h5p' ); ?></div>
				<p class="accfh-hint"><?php esc_html_e( 'Paste the prompt into your chatbot, wait for the answer and copy the entire JSON block from it.', 'ai-content-creator-for-h5p' ); ?></p>
			</div>
		</div>

		<div class="accfh-card">
			<h2><span class="accfh-step">2</span> <?php esc_html_e( 'Paste the JSON from the chat', 'ai-content-creator-for-h5p' ); ?></h2>
			<p class="accfh-card-desc"><?php esc_html_e( 'We will validate the answer and turn it into native H5P content.', 'ai-content-creator-for-h5p' ); ?></p>
			<label class="screen-reader-text" for="accfh-payload"><?php esc_html_e( 'JSON answer', 'ai-content-creator-for-h5p' ); ?></label>
			<textarea id="accfh-payload" rows="10" placeholder="<?php esc_attr_e( 'Paste the chat answer: the entire JSON block starting with {"schema": "h5p-ai/v1", ...}', 'ai-content-creator-for-h5p' ); ?>"></textarea>
			<p class="accfh-actions">
				<button type="button" class="button button-primary button-hero" id="accfh-create"><?php esc_html_e( 'Validate and create H5P content', 'ai-content-creator-for-h5p' ); ?></button>
				<span class="spinner" id="accfh-spin2"></span>
			</p>
			<div id="accfh-result" role="status" hidden></div>
		</div>
	</div>
	<?php
}
