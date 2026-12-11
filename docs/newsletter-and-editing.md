# Content and newsletter editing

## Newsletter

Keep **MC4WP: Mailchimp for WordPress** active with its existing connection. Go to **MC4WP → Forms**, choose or create a form that subscribes to the intended newsletter audience, and retain its consent/confirmation settings. Select one intended audience, rather than all unrelated audiences.

In **Appearance → Newsletter**, select that form as the General newsletter form. Select a separate Contact form if available, or reuse the general form. The theme renders MC4WP's actual form on its newsletter placements; MC4WP handles submission, validation and Mailchimp. The General form should contain Email and Subscribe. Contact can additionally receive an optional Name field using the configured merge tag, normally `FNAME`. Ensure that merge field exists in the connected audience.

Placements also support `[jahson_newsletter]` and `[jahson_newsletter name="yes"]`. A friendly availability message appears if MC4WP is inactive. There is no separate Jahson newsletter connector to install, and no new API key to configure in the theme.

## Page editing

Use **Pages → Edit**. Select the Jahson Designed Section block, using List View if helpful. A **Section images & backgrounds** panel appears above its visual preview. Find the thumbnail labelled **Section background image**, click **Change background image**, choose an image from the Media Library, and save/update the page. Other images have a **Replace image** button; videos have **Change video poster**, which changes the placeholder without replacing the video. This works with existing section blocks and requires no reimport. Text remains editable in the visual preview. Use its HTML mode only for structural changes. Use ordinary Posts, Products and Events screens for records that populate dynamic lists.

The Jahson Event List block is available in the block inserter. Choose its event count in the block settings; the frontend reads live The Events Calendar data rather than saved example dates.

## Typography

Open **Appearance → Jahson Typography**. Change the desktop, tablet and mobile values for the available text roles, then save. Reset returns the theme defaults. These settings generate CSS variables; they do not rewrite stored page content. Use the SCSS source for introducing a new component or text role.

## Updating

Upload the new theme ZIP and choose to replace the current theme. Keep the existing theme folder `jahson-scientist`. Clear page/CDN caches and check the frontend. A normal theme update does not require rerunning the importer. Reapply a page design only when you intentionally want to replace its content; its previous version is backed up by the setup screen.
