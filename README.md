# LMSable AI Content Creator for H5P

A WordPress plugin that creates H5P content with **your own** ChatGPT, Claude or other chatbot. The plugin builds a prompt from a short brief, you paste it into your chatbot, paste the JSON answer back, and the plugin validates it and saves native H5P content through the official [H5P plugin](https://wordpress.org/plugins/h5p/).

No API keys, no external requests from your site.

Supported content types: Multiple Choice, True/False Question, Fill in the Blanks, Dialog Cards, Accordion.

- User guide: [docs/user-guide.md](docs/user-guide.md)
- WordPress.org readme: [readme.txt](readme.txt)
- End-to-end tests (WordPress Playground + Playwright): [tests/playground/README.md](tests/playground/README.md)

## Structure

| Path | What it is |
|---|---|
| `lmsable-ai-content-creator-for-h5p.php` | Plugin header, autoloader, bootstrap |
| `includes/` | WordPress layer: admin screen, AJAX handlers, adapters to the H5P plugin |
| `src/` | Library (`LMSable\AiContentCreatorH5P`): prompt builder, validator, builders of H5P parameters |
| `resources/prompts/{en,pl,cs}/` | Prompt texts per content type |
| `resources/lang/{en,pl,cs}/` | Validator and builder messages |
| `assets/` | Admin CSS and JS |
| `languages/` | `.pot` template |
| `translations/` | Polish `.po`, to import on translate.wordpress.org; not in the release package |

## The `h5p-ai/v1` format

Every answer is one JSON object with `"schema": "h5p-ai/v1"`, a `"type"` (`multichoice`, `truefalse`, `blanks`, `dialog-cards`, `accordion`), a `"title"` and the type's fields. The prompt contains the full schema and an example for the chosen type (see `resources/prompts/en/`).

## Hooks

- `accfh_user_can` (filter, bool): who may use the creator. Default: `current_user_can( 'edit_h5p_contents' )`.
- `accfh_content_created` (action, `$content_id`, `$machine_name`): fires after content is created.

## Build a release ZIP

```sh
git -c core.autocrlf=false archive --prefix=lmsable-ai-content-creator-for-h5p/ -o lmsable-ai-content-creator-for-h5p-1.0.7.zip HEAD
```

`tests/`, `docs/`, `translations/`, `.wordpress-org/` and this file are excluded by `.gitattributes`.

## License

GPL-2.0-or-later. Made by [LMSable](https://lmsable.com). H5P is a registered trademark of H5P Group; this plugin is not affiliated with or endorsed by H5P Group.
