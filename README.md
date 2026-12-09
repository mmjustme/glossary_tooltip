# Glossary Tooltip

Drupal 11 module that automatically highlights published terms from the **Glossary** vocabulary in content and displays their descriptions in an accessible tooltip.

## Requirements

- Drupal 11
- Core modules: `taxonomy`, `filter`

## Installation

1. Place this module in `web/modules/custom/glossary_tooltip`.
2. Enable the module:
   ```bash
   drush en glossary_tooltip -y
   ```
   The **Glossary** taxonomy vocabulary (`glossary`) is created automatically on install.

## Configuration (Text Format Setup — REQUIRED)

Enabling the module does not automatically activate the filter on existing text formats. You must enable it on each text format where you want glossary terms highlighted:

1. Go to **Configuration → Content authoring → Text formats and editors** (`/admin/config/content/formats`).
2. Edit the text format(s) used by your content (for example, *Basic HTML* or *Full HTML*).
3. Under **Enabled filters**, check **Glossary Tooltip**.
4. **Important:** In the **Filter processing order** section, make sure **Glossary Tooltip** is placed **after** *Limit allowed HTML tags and correct faulty HTML* (if enabled), so tooltip markup (`<button>`, `aria-*`, `hidden`) is not stripped.
5. Click **Save configuration**.

## Usage

1. Go to **Structure → Taxonomy → Glossary** (`/admin/structure/taxonomy/manage/glossary/overview`).
2. Add published taxonomy terms with a **Name** and **Description**.
3. View any content rendered with a configured text format to see matching terms highlighted with interactive tooltips.

