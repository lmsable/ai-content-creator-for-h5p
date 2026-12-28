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
	$title = __( 'AI Content Creator', 'lmsable-ai-content-creator-for-h5p' );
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
		array_unshift( $links, '<a href="' . esc_url( accfh_page_url() ) . '">' . esc_html__( 'Open creator', 'lmsable-ai-content-creator-for-h5p' ) . '</a>' );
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
		'multichoice'  => __( 'Number of answers', 'lmsable-ai-content-creator-for-h5p' ),
		'truefalse'    => __( 'Number of items (not applicable)', 'lmsable-ai-content-creator-for-h5p' ),
		'blanks'       => __( 'Number of text blocks', 'lmsable-ai-content-creator-for-h5p' ),
		'dialog-cards' => __( 'Number of flashcards', 'lmsable-ai-content-creator-for-h5p' ),
		'accordion'    => __( 'Number of panels', 'lmsable-ai-content-creator-for-h5p' ),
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
			'user'        => (string) get_current_user_id(),
			'maxInput'    => \LMSable\AiContentCreatorH5P\Validate\Validator::MAX_INPUT,
			'countLabels' => $count_labels,
			'bounds'      => $bounds,
			'i18n'        => array(
				'connection' => __( 'No answer from the server. Check your connection and try again. The same answer will not be saved twice.', 'lmsable-ai-content-creator-for-h5p' ),
				/* translators: %d: HTTP status code, e.g. 500 */
				'server'     => __( 'The server returned an error (%d). Try again in a moment. The same answer will not be saved twice.', 'lmsable-ai-content-creator-for-h5p' ),
				'tooLarge'   => __( 'Pasted text is larger than 1 MB. This does not look like a valid chat response.', 'lmsable-ai-content-creator-for-h5p' ),
				'topic'      => __( 'Please enter a topic. The prompt cannot be generated without it.', 'lmsable-ai-content-creator-for-h5p' ),
				'source'     => __( 'Paste the source material or choose another option above.', 'lmsable-ai-content-creator-for-h5p' ),
				/* translators: 1: minimum number, 2: maximum number */
				'count'      => __( 'Enter a whole number from %1$d to %2$d, or leave the field empty.', 'lmsable-ai-content-creator-for-h5p' ),
				'expired'    => __( 'Your session has expired. Copy your text, reload the page and try again.', 'lmsable-ai-content-creator-for-h5p' ),
				'unknown'    => __( 'Unknown error.', 'lmsable-ai-content-creator-for-h5p' ),
				'created'    => __( 'Created H5P content:', 'lmsable-ai-content-creator-for-h5p' ),
				'existing'   => __( 'This answer is already saved as:', 'lmsable-ai-content-creator-for-h5p' ),
				'shortcode'  => __( 'Shortcode to insert in a post or lesson:', 'lmsable-ai-content-creator-for-h5p' ),
				'preview'    => __( 'Preview', 'lmsable-ai-content-creator-for-h5p' ),
				'edit'       => __( 'Open in H5P Editor', 'lmsable-ai-content-creator-for-h5p' ),
				'copy'       => __( 'Copy shortcode', 'lmsable-ai-content-creator-for-h5p' ),
				'copied'     => __( 'Copied.', 'lmsable-ai-content-creator-for-h5p' ),
				'newTab'     => __( '(opens in a new tab)', 'lmsable-ai-content-creator-for-h5p' ),
				/* translators: 1: minimum number, 2: maximum number */
				'range'      => __( 'Allowed: %1$d to %2$d. Leave empty for the default.', 'lmsable-ai-content-creator-for-h5p' ),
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
		wp_die( esc_html__( 'You are not allowed to create H5P content.', 'lmsable-ai-content-creator-for-h5p' ) );
	}
	if ( ! accfh_h5p_active() ) {
		wp_die( esc_html__( 'The H5P plugin is not active.', 'lmsable-ai-content-creator-for-h5p' ) );
	}
	$default_lang = accfh_default_content_lang();
	$unavailable  = accfh_unavailable_types();
	$selected     = current( array_merge( array_diff( array_keys( accfh_type_labels() ), array_keys( $unavailable ) ), array( 'multichoice' ) ) );
	?>
	<div class="wrap accfh-wrap">
		<h1><?php esc_html_e( 'LMSable AI Content Creator for H5P', 'lmsable-ai-content-creator-for-h5p' ); ?></h1>
		<p class="accfh-sub"><?php esc_html_e( 'Fill in the brief in step 1, copy the prompt and paste it into your own ChatGPT, Claude or another chatbot. Then paste the JSON answer in step 2. You can refine the created content in the regular H5P editor afterwards (for example, add images).', 'lmsable-ai-content-creator-for-h5p' ); ?></p>

		<form class="accfh-card" id="accfh-brief" novalidate>
			<h2><span class="accfh-step">1</span> <?php esc_html_e( 'Brief and prompt', 'lmsable-ai-content-creator-for-h5p' ); ?></h2>
			<p class="accfh-card-desc"><?php esc_html_e( 'We will turn your answers into a ready prompt for the chat.', 'lmsable-ai-content-creator-for-h5p' ); ?></p>

			<div class="accfh-grid">
				<div class="accfh-field">
					<label for="accfh-type"><?php esc_html_e( 'Content type', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-type">
						<?php foreach ( accfh_type_labels() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $slug, $selected ); ?> <?php disabled( isset( $unavailable[ $slug ] ) ); ?>>
								<?php
								if ( ! isset( $unavailable[ $slug ] ) ) {
									echo esc_html( $label );
								} elseif ( 'missing' === $unavailable[ $slug ] ) {
									/* translators: %s: content type */
									echo esc_html( sprintf( __( '%s - not installed in H5P', 'lmsable-ai-content-creator-for-h5p' ), $label ) );
								} else {
									/* translators: %s: content type */
									echo esc_html( sprintf( __( '%s - restricted on this site', 'lmsable-ai-content-creator-for-h5p' ), $label ) );
								}
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php if ( in_array( 'missing', $unavailable, true ) ) : ?>
						<p class="accfh-hint">
							<?php
							printf(
								/* translators: %s: link to H5P Content > Add New */
								esc_html__( 'To use a type that is not installed, open %s, select it and click "Get". Then reload this page.', 'lmsable-ai-content-creator-for-h5p' ),
								'<a href="' . esc_url( admin_url( 'admin.php?page=h5p_new' ) ) . '">' . esc_html__( 'H5P Content > Add New', 'lmsable-ai-content-creator-for-h5p' ) . '</a>'
							);
							?>
						</p>
					<?php endif; ?>
				</div>
				<div class="accfh-field">
					<label for="accfh-count" id="accfh-count-label"><?php esc_html_e( 'Number of answers', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<input type="number" id="accfh-count" min="1" max="50" step="1" placeholder="<?php esc_attr_e( 'default', 'lmsable-ai-content-creator-for-h5p' ); ?>" aria-describedby="accfh-count-hint">
					<p class="accfh-hint" id="accfh-count-hint"></p>
				</div>
				<div class="accfh-field accfh-field--full">
					<label for="accfh-topic"><?php esc_html_e( 'Topic', 'lmsable-ai-content-creator-for-h5p' ); ?> <span class="accfh-req" aria-hidden="true">*</span></label>
					<input type="text" id="accfh-topic" required placeholder="<?php esc_attr_e( 'e.g. Secure passwords at work', 'lmsable-ai-content-creator-for-h5p' ); ?>">
				</div>
				<div class="accfh-field">
					<label for="accfh-audience"><?php esc_html_e( 'Target audience', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<input type="text" id="accfh-audience" placeholder="<?php esc_attr_e( 'e.g. office staff, no technical knowledge', 'lmsable-ai-content-creator-for-h5p' ); ?>">
				</div>
				<div class="accfh-field">
					<label for="accfh-level"><?php esc_html_e( 'Level', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-level">
						<option value=""><?php esc_html_e( '- select -', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
						<option value="basic"><?php esc_html_e( 'Basic', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
						<option value="intermediate"><?php esc_html_e( 'Intermediate', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
						<option value="advanced"><?php esc_html_e( 'Advanced', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
					</select>
				</div>
				<div class="accfh-field accfh-field--full">
					<label for="accfh-goal"><?php esc_html_e( 'Learning objective', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<input type="text" id="accfh-goal" placeholder="<?php esc_attr_e( 'e.g. learner creates a strong password and recognizes weak ones', 'lmsable-ai-content-creator-for-h5p' ); ?>">
				</div>
				<div class="accfh-field">
					<label for="accfh-lang"><?php esc_html_e( 'Content language', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-lang">
						<?php foreach ( accfh_content_languages() as $code => $label ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $default_lang ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="accfh-hint"><?php esc_html_e( 'The language of the generated content. Exercise buttons (e.g. "Check") follow this language too, if the matching H5P library translations are installed.', 'lmsable-ai-content-creator-for-h5p' ); ?></p>
				</div>
				<div class="accfh-field">
					<label for="accfh-tone"><?php esc_html_e( 'Tone', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<select id="accfh-tone">
						<option value="neutral" selected><?php esc_html_e( 'Neutral', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
						<option value="compliance"><?php esc_html_e( 'Compliance / Regulatory', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
						<option value="sales"><?php esc_html_e( 'Sales / Motivational', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
						<option value="onboarding"><?php esc_html_e( 'Onboarding / Friendly', 'lmsable-ai-content-creator-for-h5p' ); ?></option>
					</select>
				</div>
				<div class="accfh-field accfh-field--full">
					<fieldset class="accfh-radios">
						<legend class="accfh-label"><?php esc_html_e( 'Source material (optional)', 'lmsable-ai-content-creator-for-h5p' ); ?></legend>
						<label><input type="radio" name="accfh-source-mode" value="none" checked> <?php esc_html_e( 'None - the chat writes from general knowledge of the topic', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
						<label><input type="radio" name="accfh-source-mode" value="text"> <?php esc_html_e( 'I will paste the material as text (below)', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
						<label><input type="radio" name="accfh-source-mode" value="file"> <?php esc_html_e( 'I will attach a file (PDF, DOCX...) directly in the chat window', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					</fieldset>
					<div id="accfh-file-hint" class="accfh-hintbox" hidden>
						<?php esc_html_e( 'After copying the prompt, open your chatbot, attach the file to your message (paperclip / "Attach") and paste the prompt. The chat reads the material from the file; nothing is uploaded to this site.', 'lmsable-ai-content-creator-for-h5p' ); ?>
					</div>
					<label class="screen-reader-text" for="accfh-source"><?php esc_html_e( 'Source material', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<textarea id="accfh-source" rows="6" hidden placeholder="<?php esc_attr_e( 'Paste a fragment of a procedure, notes or an article for the chat to base the content on.', 'lmsable-ai-content-creator-for-h5p' ); ?>"></textarea>
				</div>
				<div class="accfh-field accfh-field--full" id="accfh-fidelity-field">
					<label for="accfh-fidelity"><?php esc_html_e( 'Fidelity to the source', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
					<input type="range" id="accfh-fidelity" min="1" max="5" step="2" value="3">
					<div class="accfh-fidelity-labels" aria-hidden="true"><span><?php esc_html_e( 'Strictly per source', 'lmsable-ai-content-creator-for-h5p' ); ?></span><span><?php esc_html_e( 'Balanced', 'lmsable-ai-content-creator-for-h5p' ); ?></span><span><?php esc_html_e( 'Free interpretation', 'lmsable-ai-content-creator-for-h5p' ); ?></span></div>
				</div>
			</div>

			<p class="accfh-actions">
				<button type="submit" class="button button-primary button-hero" id="accfh-gen"><?php esc_html_e( 'Generate prompt', 'lmsable-ai-content-creator-for-h5p' ); ?></button>
				<span class="spinner" id="accfh-spin1"></span>
			</p>
			<div role="alert"><div id="accfh-msg1" class="accfh-err" hidden></div></div>
			<div id="accfh-prompt-box" hidden>
				<label class="screen-reader-text" for="accfh-prompt"><?php esc_html_e( 'Prompt', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
				<div role="status"><div id="accfh-stale" class="accfh-hintbox" hidden><?php esc_html_e( 'The brief has changed. This prompt still uses the previous answers. Generate it again.', 'lmsable-ai-content-creator-for-h5p' ); ?></div></div>
				<textarea id="accfh-prompt" rows="12" readonly dir="auto"></textarea>
				<p class="accfh-actions">
					<button type="button" class="button" id="accfh-copy"><?php esc_html_e( 'Copy to clipboard', 'lmsable-ai-content-creator-for-h5p' ); ?></button>
					<button type="button" class="button" id="accfh-download"><?php esc_html_e( 'Download as .md', 'lmsable-ai-content-creator-for-h5p' ); ?></button>
					<span role="status">
						<span id="accfh-manual" hidden><?php esc_html_e( 'Copy the selected text manually (Ctrl+C or Cmd+C).', 'lmsable-ai-content-creator-for-h5p' ); ?></span>
						<span id="accfh-copied" hidden><?php esc_html_e( 'Copied.', 'lmsable-ai-content-creator-for-h5p' ); ?></span>
					</span>
				</p>
				<div id="accfh-remind" class="accfh-hintbox" hidden><?php esc_html_e( 'Remember to attach the source document (PDF, DOCX...) to the chat conversation. Without it the chatbot cannot read the material.', 'lmsable-ai-content-creator-for-h5p' ); ?></div>
				<p class="accfh-hint"><?php esc_html_e( 'Paste the prompt into your chatbot, wait for the answer and copy the entire JSON block from it.', 'lmsable-ai-content-creator-for-h5p' ); ?></p>
			</div>
		</form>

		<div class="accfh-card">
			<h2><span class="accfh-step">2</span> <?php esc_html_e( 'Paste the JSON from the chat', 'lmsable-ai-content-creator-for-h5p' ); ?></h2>
			<p class="accfh-card-desc"><?php esc_html_e( 'We will validate the answer and turn it into native H5P content.', 'lmsable-ai-content-creator-for-h5p' ); ?></p>
			<label class="screen-reader-text" for="accfh-payload"><?php esc_html_e( 'JSON answer', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
			<textarea id="accfh-payload" rows="10" dir="auto" placeholder="<?php esc_attr_e( 'Paste the chat answer: the entire JSON block starting with {"schema": "h5p-ai/v1", ...}', 'lmsable-ai-content-creator-for-h5p' ); ?>"></textarea>
			<div class="accfh-field accfh-field--lang">
				<label for="accfh-create-lang"><?php esc_html_e( 'Language of the exercise buttons', 'lmsable-ai-content-creator-for-h5p' ); ?></label>
				<select id="accfh-create-lang" aria-describedby="accfh-create-lang-hint">
					<?php foreach ( accfh_content_languages() as $code => $label ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $default_lang ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="accfh-hint" id="accfh-create-lang-hint"><?php esc_html_e( 'Use the language of the pasted answer. It follows the content language from step 1.', 'lmsable-ai-content-creator-for-h5p' ); ?></p>
			</div>
			<p class="accfh-actions">
				<button type="button" class="button button-primary button-hero" id="accfh-create"><?php esc_html_e( 'Validate and create H5P content', 'lmsable-ai-content-creator-for-h5p' ); ?></button>
				<span class="spinner" id="accfh-spin2"></span>
			</p>
			<div role="status"><div id="accfh-result" hidden></div></div>
		</div>
	</div>
	<?php
}
