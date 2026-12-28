# LMSable AI Content Creator for H5P: user guide

LMSable AI Content Creator for H5P turns an answer from your own chatbot (ChatGPT, Claude, Gemini, Copilot or similar) into native H5P content. The plugin never calls an AI service itself.

## Before you start

1. The official **H5P** plugin is installed and active.
2. The content types you want are installed in H5P. Go to **H5P Content > Add New**, select the type (for example *Multiple Choice*) and click **Get**. Repeat for *True/False Question*, *Fill in the Blanks*, *Dialog Cards* and *Accordion* as needed.
3. Your user role can create H5P content (Administrators, Editors, Authors and Contributors can by default).

Open **H5P Content > AI Content Creator** (or **Open creator** under the plugin on the Plugins screen).

## Step 1: brief and prompt

| Field | What to enter |
|---|---|
| Content type | Multiple Choice, True/False Question, Fill in the Blanks, Flashcards (Dialog Cards) or Accordion. Types that are not installed in H5P, or are restricted on the site, are marked and cannot be selected |
| Number of ... | How many answers, text blocks, cards or panels. Leave empty for the default; the allowed range is shown under the field |
| Topic (required) | What the exercise is about, e.g. *Secure passwords at work* |
| Target audience, Level, Learning objective | Optional context that makes the content fit your learners |
| Content language | Language of the generated texts. H5P buttons (e.g. *Check*) follow it when the H5P library translations for that language are installed. If one is missing, you are told after saving |
| Tone | Neutral, Compliance / Regulatory, Sales / Motivational, Onboarding / Friendly |
| Source material | *None* (general knowledge), *paste as text* (a textarea appears) or *attach a file in the chat* (you attach the PDF/DOCX in the chatbot; nothing is uploaded to your site) |
| Fidelity to the source | *Strictly per source* (no facts from outside the material), *balanced* or *free interpretation*. Shown only with source material |

Click **Generate prompt**, then **Copy to clipboard** (or **Download as .md**). If you change the brief later, a note reminds you to generate the prompt again. The brief and the pasted answer stay in the browser tab after a reload, until you close the tab. The next user who logs in there does not see them.

## In your chatbot

Paste the prompt into a new conversation. If you chose *attach a file*, attach the document to the same message. The chatbot answers with one JSON code block. Copy the whole block.

## Step 2: paste the JSON

Paste the answer into the field in step 2, check **Language of the exercise buttons** and click **Validate and create H5P content**. Text around the JSON and code fences are ignored.

- **Success**: you see the title, the content ID and the shortcode, e.g. `[h5p id="12"]`, plus **Preview**, **Open in H5P Editor** and **Copy shortcode**. Insert the shortcode in a post, page or lesson. Under the message you may see remarks, for example a list of gaps with alternative answers to check, or a note that all answers are marked as correct.
- **Validation errors**: every problem is listed (for example *Flashcards ("cards"): too few items - has 1, required minimum 4.*). Copy the list into the same chat, ask for a corrected JSON and paste the new answer.
- **Library not installed**: install the named content type in H5P Content > Add New and try again.
- **Connection lost or server error**: click the button again. If the content was saved within the last hour, you get the saved one, not a second copy.

## Refine the content

The created content is regular H5P content. Open it in the H5P editor to add images, change behaviour settings or edit texts.

## Tips for blanks

In *Fill in the Blanks*, a gap is written as `*answer*`. Alternatives are separated by a slash (`*app/application*`) and a tip follows a colon (`*IT:the team that supports your computer*`).

Because of this notation the answer itself cannot contain a colon or a slash. A time (`*8:30*`), a unit (`*km/h*`), a fraction (`*1/2*`), a name such as `*HTTP/2*` or a web address is rejected with a message: write it in words or make a gap on another word. A time in the tip is fine (`*noon:12:00*`).

## Privacy

The plugin sends nothing to other servers. What you paste into your chatbot is shared with that chatbot's provider under its terms, so do not paste confidential material you are not allowed to share.
