=== LMSable AI Content Creator for H5P ===
Contributors: etechnologie, kkwasniewskietechnologiepl
Tags: h5p, ai, chatgpt, e-learning, quiz
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create H5P quizzes, flashcards and accordions with your own ChatGPT, Claude or other chatbot. No API key, no external calls from your site.

== Description ==

Writing interactive exercises by hand takes time. LMSable AI Content Creator for H5P lets you prepare them with the chatbot you already use, and turns the answer into native H5P content on your site.

It works in three steps:

1. **Brief**: choose a content type, enter the topic, audience, level, learning objective, content language and tone. Optionally paste source material or say that you will attach a file in the chat.
2. **Prompt**: the plugin builds a detailed prompt. Copy it (or download it as .md) and paste it into ChatGPT, Claude, Gemini, Copilot or any other chatbot.
3. **Create**: paste the JSON answer back. The plugin validates it, lists every problem it finds (so you can paste the list back into the chat) and creates the H5P content. You get the shortcode, a preview link and a link to the regular H5P editor, where you can refine the content (for example, add images).

= Supported content types =

* Multiple Choice (H5P.MultiChoice): one question with 2-5 answers and feedback; more than one correct answer switches to multiple select.
* True/False Question (H5P.TrueFalse): one statement with feedback.
* Fill in the Blanks (H5P.Blanks): 1-10 text blocks with gaps, alternative answers and tips.
* Flashcards (H5P.Dialogcards): 4-50 cards with a front, a back and an optional tip.
* Accordion (H5P.Accordion): 2-15 panels, for FAQ or topic sections.

= Content language =

The content can be generated in English, Polish, Czech, German, Spanish, French, Italian, Dutch, Norwegian (Bokmal), Portuguese (Brazil), Swedish or Ukrainian. Exercise buttons (such as "Check") follow the content language when the matching H5P library translation is installed. If it is missing, the plugin says so after saving. The prompt itself is written in English, Polish or Czech.

= Requirements =

* The official [H5P plugin](https://wordpress.org/plugins/h5p/), active.
* The H5P content types you want to create, installed in H5P (H5P Content > Add New > Get, or H5P Content > Libraries > Upload). Types that are not installed are marked in the list.
* A chatbot account of your own (any provider).

= Privacy =

The plugin does not call any AI service or other external server, does not load external scripts or fonts and does not send any data anywhere. You copy the prompt to your chatbot yourself, so what you share with the chatbot provider is under your control and covered by that provider's terms. The plugin stores the H5P content you create, which is saved by the H5P plugin like content created in the H5P editor. For one hour it also keeps the ID of the content you have just saved, so that repeating the request does not create a second copy. The brief you type and the answer you paste stay in your browser tab until you close it.

= More from LMSable =

This plugin is a free part of [LMSable](https://lmsable.com), an e-learning product made by [eTechnologie](https://etechnologie.pl/en/). In LMSable you will also find more content types, SCORM export and a course editor.

== Installation ==

1. Install and activate the H5P plugin.
2. Install LMSable AI Content Creator for H5P from Plugins > Add New, or upload the plugin folder to `/wp-content/plugins/`, and activate it.
3. Install the H5P content types you need (Multiple Choice, True/False Question, Fill in the Blanks, Dialog Cards, Accordion) from H5P Content > Add New.
4. Open H5P Content > AI Content Creator.

== Frequently Asked Questions ==

= Does the plugin call an AI API? =

No. The plugin never contacts an AI service and needs no API key. It builds a prompt; you paste it into your own chatbot and paste the answer back. No usage limits and no costs on the plugin side.

= Which content types are supported? =

Five: Multiple Choice, True/False Question, Fill in the Blanks, Dialog Cards (flashcards) and Accordion.

= Which chatbots work? =

Any chatbot that can follow instructions and answer with a JSON code block, for example ChatGPT, Claude, Gemini or Microsoft Copilot.

= The chatbot added text around the JSON. Is that a problem? =

No. The plugin ignores code fences and text before or after the JSON object.

= The JSON was rejected. What now? =

The plugin lists every problem, for example "too few items" or a missing field. Copy the list into the same chat and ask for a corrected JSON.

= A content type is grayed out in the list. =

It is not installed in H5P, or it is restricted on your site. To install it, go to H5P Content > Add New, select it and click Get. Then reload the creator.

= Who can use the creator? =

Users who can create H5P content (the H5P capability `edit_h5p_contents`). Developers can change this with the `accfh_user_can` filter.

= Is it translated? =

The plugin is translation-ready. Translations of the plugin screen come from [translate.wordpress.org](https://translate.wordpress.org/), where anyone can contribute. Prompts and validation messages are included in English, Polish and Czech.

= Is this an official H5P plugin? =

No. It is an independent add-on for the H5P plugin and is not affiliated with or endorsed by H5P Group. H5P is a registered trademark of H5P Group.

== Screenshots ==

1. Step 1: the brief and the generated prompt.
2. Step 2: the pasted JSON answer and the created content.
3. The created flashcards on the front end.

== Changelog ==

= 1.0.7 =
* Translations of the plugin screen now come from WordPress.org instead of files in the plugin. Until a translation is available there, the screen is in English.

= 1.0.6 =
* A second click, or a retry within an hour after a lost connection, returns the content that was already saved instead of a second copy. Errors of the server and of the connection have separate messages.
* If another plugin fails after the content is saved, you get the saved content and a note instead of an error.
* Fill in the Blanks: more answers that H5P would mark as wrong are reported before saving, for example HTTP/2, PL/SQL, mg/dl or C:. A time is allowed in the tip. A gap that would accept an empty field, for example /home, is reported too. Short answers with "/", for example A/B, are listed after saving as alternatives, so you can check them.
* Fill in the Blanks: single line breaks in the text are kept.
* Multiple Choice: repeated answers are reported before saving. If all answers are marked as correct, you are told about it after saving.
* "True" and "False" with a capital letter are accepted. A value that is not text, where text is required, has its own message.
* JSON errors name the cause: a cut-off answer, typographic quotes or a comma before a closing bracket.
* A corrected answer is found also after a long broken draft.
* Titles longer than the H5P editor accepts are reported before saving. HTML tags in a title are always kept as plain text.
* The language of the exercise buttons is visible in step 2. If H5P has no translation of a content type, you are told about it.
* The brief and the pasted answer survive a page reload. A note appears when the prompt no longer matches the brief.
* Content types that are not installed or are restricted are marked in the list, before you use the chat.
* Accessibility: errors are linked to their fields, the keyboard focus is not lost, Enter in the topic generates the prompt, messages are marked for screen readers, animations respect the reduced motion setting, texts and buttons keep enough contrast in all admin color schemes.
* The preview and the editor open in a new tab. New button: Copy shortcode.
* Fidelity to the source has three positions, one for each kind of instruction, and is shown only with source material.

= 1.0.5 =
* If the chat corrects its answer without a code block, the corrected JSON is used instead of the first one. Other JSON pasted after the answer is ignored.
* If H5P saves the content but cannot prepare its preview, a warning is shown instead of the success message.
* If the browser blocks copying the prompt, the text is selected and you are asked to copy it manually.

= 1.0.4 =
* Words separated only by a line break or a paragraph tag no longer run together in answers, feedback and tips. Empty lines and line breaks in plain text are kept.
* Fill in the Blanks: empty blanks, bullets and multiplication written with asterisks are reported before saving. More answers that H5P would split are reported too, for example 9:00-17:00, W/m2 or TCP/IP.
* The JSON answer is found when the text before it contains braces. If you paste several answers, the last one is used. Pasting the prompt instead of the answer gives a clear message.
* Questions about HTML: tags such as <p> can be used as answers and card texts.
* The content language chosen for the prompt is kept after the page is reloaded.

= 1.0.3 =
* New name: LMSable AI Content Creator for H5P (previously AI Content Creator for H5P). The features are the same.
* The plugin folder has a new name too. If you installed an earlier version from a ZIP file, deactivate and delete it, then install this one. Your H5P content stays.

= 1.0.2 =
* Fill in the Blanks: answers that contain ":" or "/" (for example 8:30 or km/h) are now reported before saving, because H5P could never mark them as correct. Markdown bold (**) in the text is reported too.
* Lists and headings in questions and flashcards become separate paragraphs, so their items no longer run together.
* Text such as "%20" or "x<5" is no longer cut from the brief or the content, and numbers in the JSON answer are accepted as text.
* The JSON answer is found even when the chat adds other text or several code blocks around it.
* New content uses the default display options of your H5P settings.
* A double click no longer creates the content twice. An expired session and unexpected errors now show a clear message.
* Clearer prompts: allowed HTML and level for each content type.

= 1.0.1 =
* Polish translation: Multiple Choice is now "Test wielokrotnego wyboru"; punctuation fix in the Polish Dialog Cards prompt.

= 1.0.0 =
* First public release: Multiple Choice, True/False Question, Fill in the Blanks, Dialog Cards and Accordion.

== Upgrade Notice ==

= 1.0.7 =
Translations of the plugin screen now come from WordPress.org.

= 1.0.6 =
A repeated request no longer creates a second copy, and more gaps that H5P could not grade are reported before saving.

= 1.0.5 =
Uses the corrected JSON when the chat answers more than once, and warns when H5P cannot prepare the preview.

= 1.0.4 =
Fixes joined words, accidental blanks and reading the JSON answer from longer chat text.

= 1.0.3 =
New plugin name and folder. Deactivate and delete the earlier version first; your H5P content stays.

= 1.0.2 =
Fixes gaps that could not be marked as correct, joined list items and duplicate content after a double click.

= 1.0.1 =
Polish translation fixes.

= 1.0.0 =
First public release.
