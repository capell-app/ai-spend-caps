# AI Spend Caps

<!-- prettier-ignore-start -->

## What it does

Spend limits for AI features. It adds a monthly site budget, a daily limit for each person, one warning email and an AI usage page.

It works on top of AI Orchestrator. Every AI request passes through a guardrail that adds up the estimated cost so far and refuses the request once a limit is reached and the hard stop is on.

## Where to review it

Go to **AI → AI usage** to see estimated spend for the month by model, task, person and site. Limits are set in the AI Spend Caps settings.

## Settings

Monthly budget and daily limit per person are in US dollars; a value of zero means no limit. The warning percentage and the warning email address control the one email sent each month. Turn off the hard stop to keep the warning and the page without blocking requests.

## Good to know

- Every request a Capell package sends to your AI provider is checked: text from AI Orchestrator and the features built on it, and images from SEO Suite.
- Costs are estimates. They come from the tokens each request used and the price list in the package configuration, so they can differ from your provider's invoice. Images are checked against the limits but are not priced, so they add nothing to the estimate.
- A refused request leaves content unchanged and tells the person which limit applied.
<!-- prettier-ignore-end -->
