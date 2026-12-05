=== MNPR Client Portal ===
Contributors: mnprweb
Tags: client portal, frontend editing, custom fields, front end, agency
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Frontend content editing for your clients: a branded portal to update events, services, news and more, without wp-admin.

== Description ==

You build the website. Your client keeps it up to date.

MNPR Client Portal gives your clients a clean, simple portal at yoursite.com/portal/ where they can add and edit exactly the content you choose, such as events, services, team members, news, opening hours or the text on their About page. They log in, change what they need and log out. They never see wp-admin, so they can't break the design, install plugins or get lost in menus.

Everything is set up on one Content screen, with no code, no extra plugins and no pages to build. Pick a starter, adjust the pages, lists and fields, add your client as a Portal user, and they're ready.

= A finished portal, not a form kit =

* **Ready straight away.** The portal has its own login, password reset, dashboard, lists, search and My account page. You don't build any pages.
* **Branded.** Add your client's logo, choose an accent colour, name the portal and add a message to the login page.
* **Easy for clients.** Big clear forms, helpful messages, a "Show on the website" switch, Live and Draft tags in every list, and it works well on phones.
* **Kept out of wp-admin.** Portal users are sent to the portal if they try to reach the dashboard, and the admin bar is hidden for them.

= Safe changes for clients =

* **Drafts and preview.** Clients can save changes as a draft, look around the whole website with their changes in place, then publish when they're happy. Only they see the draft; visitors see the live site until it's published.
* **Version history.** The last 10 versions of every page, list item and Business details are kept, so any change can be looked at and put back.
* **See the portal as a client.** Administrators can see the portal exactly as a chosen client does, without being able to change anything.
* **Approval with Pro.** With MNPR Client Portal Pro, changes to the pages, lists and Business details you choose wait for your approval before they go live.

= Pages, lists and fields, your way =

* **Pages** for content that appears once, such as the About page text or a home page intro. Each page gets its own simple form in the portal.
* **Lists** for content with many items. Make new lists such as Events or Services, or let clients edit a content type you already have.
* **20 field types, all free:** text, long text, rich text, number, email, web address, phone, dropdown, radio buttons, tick boxes, on/off switch, date, time, date and time, image, gallery, file, video link, group and repeater.
* **Repeaters and groups** for price lists, line-ups, opening hours and anything else that comes in rows.
* **Business details** for things like the phone number, address, opening hours, logo and social links that appear across the whole site.
* **Two free starters:** Small Business (news, services, testimonials, contact details) and Events & News (events, news, galleries, contact details).
* **Add the client's copy yourself.** Fill in a page or Business details from wp-admin on the Content tab, using the same form as the portal.
* **Control who sees what.** Choose which roles can use the portal, and optionally let each person see only the entries they added.

= Show it on your website, however the site is built =

* **Automatically.** Each list can add its fields to every item's own page. Choose which fields appear on the page and which appear in lists.
* **Blocks.** "Client Portal list" and "Client Portal field" blocks with live previews.
* **Shortcodes** that work in any editor, widget or page builder.
* **Page builders** such as Breakdance, Elementor and Bricks can read list fields directly, because values are saved as standard custom fields.
* **Theme templates** with simple PHP functions.
* **Display formats.** Add wording around a value, such as "Doors %value%" or "From £%value%", and choose text to show when a field is blank, such as "Ask for a quote".
* **Images that fit phones.** Let clients add a separate image for phones, and tap the important part of a photo so it stays in view when the design crops it.
* **Copy-ready snippets.** Every field has a Copy shortcode button, and each page and list has an "On your website" tab with its shortcodes, field names and PHP, each with a Copy button. Client Portal → Tools has the full reference.

= Built in =

* **Event search-engine data.** Events can include schema.org Event data, so search engines can show dates, venues and ticket links.
* **Coming soon mode.** Hide the site behind a simple holding page, or one of your own pages, while it's built. Logged-in editors and portal users still see the real site, and a private link lets others preview it.
* **Cache clearing.** Common caching plugins are cleared when clients save, so changes show straight away.
* **Contact email routing.** Send form plugin emails to an address your client manages in Business details.
* **AI agent ready.** Set up in minutes, or ask your AI agent to do it for you. On WordPress 6.9 and later, agents connected through the MCP Adapter can set up pages, lists and fields, fill in pages and Business details, add content, and save changes as drafts to publish later. Only administrators can use this, and every change gets the same checks as the admin screens.
* **Export and import** setups between sites, plus WP-CLI commands.
* **Translation-ready** and accessible, with suggested privacy policy text.

= Your content stays yours =

Values are stored as normal WordPress post meta and options under the field names you choose. If you ever remove the plugin, your content stays exactly where it is.

== Installation ==

1. In your dashboard, go to Plugins → Add New, search for "MNPR Client Portal", then install and activate it. Or upload the plugin folder to /wp-content/plugins/ and activate it.
2. Go to Client Portal → Content and pick a starter, or start from scratch.
3. Add the pages, lists and fields the site needs, then click Save changes.
4. Optional: add a logo, colour and login message under Client Portal → Portal.
5. Add your client under Users → Add New with the role "Portal user", and send them to yoursite.com/portal/.
6. Show the content on your site automatically, with the blocks or shortcodes, or with your page builder. Each page and list's "On your website" tab on the Content screen has copy-ready snippets.

== Frequently Asked Questions ==

= Do my clients need a WordPress account? =

Yes. Each client gets a normal WordPress user account with the "Portal user" role, so you manage them under Users like anyone else. They log in at /portal/ with their email address or username.

= Can portal users get into wp-admin? =

No. Portal users are redirected to the portal if they try to open the dashboard, the admin bar is hidden for them, and they can't make changes through the REST API. Administrators can use both the portal and wp-admin.

= Will it change how my website looks? =

No. The portal has its own simple design, separate from your theme. On the website, content appears inside your theme wherever you choose to show it.

= Does it work with my theme or page builder? =

It works with block themes and classic themes. Page builders that can show custom fields (post meta), such as Breakdance, Elementor and Bricks, can display the values directly using each field's name. The shortcodes work anywhere shortcodes do.

= How do I show the fields on a page? =

There are four ways: automatic display on each item's page, the two blocks, shortcodes, or your page builder. On the Content screen, every field has a Copy shortcode button, and each page and list has an "On your website" tab with ready-made shortcodes and field names. Client Portal → Tools has the full reference.

= What are the shortcodes? =

* `[mnprcp_page page="about" name="intro"]` shows a field from a page, such as the About page.
* `[mnprcp_list section="events" show="upcoming"]` lists a list's items. Options: show (all, upcoming, past), layout (list, cards), limit, fields, image, link, empty.
* `[mnprcp_field name="venue"]` shows one field of the current item. Add `post_id="123"` to show it from another item.
* `[mnprcp_site name="phone"]` shows a Business details field anywhere.

Each shortcode can be used on as many pages as you like, for example opening hours on the About page and in a sidebar. If a field has a display format, add `plain="1"` to show just the value.

= Can I use it in my theme templates? =

Yes. Use `mnprcp_the_field( 'venue' )` to print a field of the current item, formatted for the website, or `mnprcp_get_field( 'venue' )` to get the raw value. For pages, use `mnprcp_the_page_field( 'about', 'intro' )` or `mnprcp_get_page_field( 'about', 'intro' )`. For Business details, use `mnprcp_the_site_detail( 'phone' )` or `mnprcp_get_site_detail( 'phone' )`. Values are also normal post meta, so `get_post_meta()` works too.

= Can clients check their changes before they go live? =

Yes. On a page, a list item that's already live, or Business details, the client can click "Save as draft" instead of "Publish changes", then Preview. They can browse the whole website and see their changes wherever that content appears, while visitors still see the live site. When they're happy, they publish from the bar at the bottom of the screen or from the portal. "Preview opens on" in each page's Settings tab only chooses which page of the website opens first.

= Can a change be undone? =

Yes. The last 10 versions of every page, list item and Business details are kept. Open History in the portal (or on the Content screen in wp-admin), look at an older version and click Restore. Restoring saves it as a new version, so nothing is lost.

= Can I see what my client sees? =

Yes. Site administrators can choose "See as a client" in the portal menu, or "See the portal as them" on the Users screen, and see the portal exactly as that client does. Nothing can be saved or deleted while viewing, and Stop takes you back.

= Can clients upload images and files? =

Yes. Images are checked to be real images, and other files must be types WordPress allows. Uploads go into the Media Library, and portal users can only use files they uploaded themselves or files already on the item they're editing.

= Can I let clients edit content types I already have? =

Yes. When adding a list, choose "Use an existing content type". Any existing custom fields with the same names as your portal fields are picked up automatically.

= What happens to my content if I delete the plugin? =

List items (posts) and their values are always kept. The plugin's settings, page content, Business details and version history are only removed if you first tick "Also delete the portal setup, appearance settings, page content, Business details and version history" under Client Portal → Tools.

= Can an AI agent set it up for me? =

Yes, on WordPress 6.9 and later. The plugin registers its own abilities with the WordPress Abilities API, so an AI agent connected to your site through the MCP Adapter plugin can see the setup, apply a starter, add, change and remove pages, lists and fields, fill in pages and Business details, add and edit entries, save changes as drafts and publish or discard them, change the portal's appearance and switch Coming soon mode. Only administrators can use them. Every change goes through the same checks as the admin screens, anything that removes something needs a confirmation, and content is never deleted: removed pages, lists and fields keep their stored values, and entries go to the bin.

= Is it translation-ready? =

Yes. All text can be translated, and a translation template is included in the languages folder.

== Screenshots ==

1. The client's dashboard in the portal.
2. Editing an event: clear forms for every field type, with Show on the website and Save always in view.
3. Lists show what's live and what's a draft, with Edit, View and Delete tucked into a menu.
4. Business details: the client keeps the phone number, address, opening hours and logo up to date.
5. The Content screen: set up pages, lists and fields without code, and copy any field's shortcode in one click.
6. Add your client's copy yourself on the Content tab, using the same form as the portal.
7. On your website: every way to show a page or list on the site, with Copy buttons.
8. Upcoming events on the website, shown as cards with the Client Portal list block.

== Changelog ==

= 1.5.0 =
* New: drafts and preview. On pages, live list items and Business details, clients can "Save as draft" instead of publishing straight away, then Preview the whole website with their changes in place. Only they see the draft. A bar at the bottom of the website lets them Publish, go back to the portal or exit the preview, and the form has Discard draft. Lists show an "Unpublished changes" tag, and the Content screen in wp-admin warns when a draft is waiting.
* New: "Preview opens on" in the Settings tab of each page and Business details chooses which page of the website opens first when Preview is clicked. The home page is used if it isn't set.
* New: version history. The last 10 versions of every page, list item and Business details are kept. Open History in the portal or on the Content screen, look at a version and Restore it (restoring saves a new version).
* New: See the portal as a client. Site administrators can see the portal exactly as a chosen client does, from "See as a client" in the portal menu, "See the portal as them" on the Users screen, or the card on Client Portal → Portal. Saving, deleting, restoring, publishing and preview are blocked while viewing.
* New: "If empty, show" and "Display format" on every field, under "How it shows on the website" in the setup builder. A display format puts wording around the value with %value%, such as "Doors %value%". Both are blank by default, so existing sites don't change. Add `plain="1"` to a shortcode, or choose "Just the value" on the field block, to show the value alone.
* New: Image fields can let the client add a mobile version (used on screens up to 767px wide) and choose the focus point by tapping the important part of the photo. Both are tick boxes on the field in the setup builder.
* New: the Client Portal field block can show a field from one of your pages, as well as from the current entry or Business details.
* New: AI agent abilities can save changes as drafts (`as_draft`), and the new publish-draft and discard-draft abilities publish or discard them.
* New: groundwork for approval of client changes in MNPR Client Portal Pro 1.0.0. Without Pro nothing changes.
* Changed: "preview" can no longer be used as the key of a page or list, because the portal uses /portal/preview/.
* Changed: "Start from scratch" on the Content screen now says "Build your own pages, lists and fields with the builder below."
* Fixed: saving the setup builder could show a critical error on PHP 8 after the setup had saved (1.4.1).
* For developers: new filters `mnprcp_preview_url`, `mnprcp_can_view_as`, `mnprcp_needs_approval`, `mnprcp_can_delete_entry`, `mnprcp_builder_extra_settings`, `mnprcp_validate_site_details` and `mnprcp_mobile_media`, and new actions `mnprcp_draft_published`, `mnprcp_draft_submitted`, `mnprcp_draft_returned`, `mnprcp_entry_submitted`, `mnprcp_draft_banner_after` and `mnprcp_edit_side_after`.

= 1.4.1 =
* For developers: a new `mnprcp_can_manage_site_details` filter decides who can edit Business details in the portal. MNPR Client Portal Pro uses it so Events only logins don't see Business details.
* For developers: a new `mnprcp_preset_applied` action fires after a preset is applied, so add-ons can set up anything else it needs.
* For developers: a new `mnprcp_dashboard_after_groups` action prints a section on the portal dashboard, after the groups of cards.

= 1.4.0 =
* New: Pages, for content that appears once, such as the About page text or a home page intro. Each page has its own form in the portal, and its fields show on the site with the new `[mnprcp_page]` shortcode or `mnprcp_the_page_field()`.
* New: a redesigned Content screen in wp-admin (formerly Sections & fields). Pages, lists and Business details are listed on the left, with Fields, Content, On your website and Settings tabs on the right. Every field has a Copy shortcode button.
* New: fill in a page or Business details from wp-admin on the Content tab, using the same form as the portal, so you can add your client's copy yourself.
* Changed: Site details is now called Business details. Existing fields, values, `[mnprcp_site]` and `mnprcp_get_site_detail()` work as before.
* Changed: the Client Portal menu now has four items: Content, Portal (how the portal looks and who can log in), Coming soon and Tools. Displaying content has moved to the Content screen's On your website tab, with a full reference on Tools. Old admin addresses redirect.
* Improved: a lighter, more modern look across wp-admin and the portal, using one shared set of styles.
* Improved: the portal menu is grouped into Pages, Lists and Settings. Lists show a Live, Draft or Scheduled tag, open with a click anywhere on the row, and keep Edit, View on website and Delete in a "…" menu.
* Improved: the portal's edit form has a side panel with Show on the website, Save, View on website and Delete. On phones, Save stays at the bottom of the screen.
* Improved: Business details is split into small cards, repeater rows are more compact, My account is in two cards, and saving shows a small "Changes saved." message.
* New: a small note about Pro on the Content screen, which can be dismissed. It's hidden when Pro is active or with the `mnprcp_show_go_pro` filter.
* New: AI agent abilities for pages (save-page, remove-page, get-page-content and update-page-content). save-field and remove-field also accept page keys.
* New: developer hooks `mnprcp_portal_nav_group`, `mnprcp_tools_top`, `mnprcp_presets_after`, `mnprcp_portal_screen_after`, `mnprcp_validate_page`, `mnprcp_can_manage_page` and `mnprcp_saved_page_values`.
* Fixed: red buttons that are links in the portal now have white text.

= 1.3.0 =
* New: a redesigned portal dashboard. Content is grouped into clear sections, each card shows how many items there are with a quick Add link, and there's a Recently updated list and a View website button. Site details has its own Settings row.
* New: the dashboard can show notices that need the client's attention, such as orders waiting to be posted.
* New: a Remove link button in the editor. Toolbar buttons now show which formatting is applied, and the toolbar stays in view on long text.
* Improved: pasting from Word, Google Docs or a web page keeps paragraphs, bold, italic, lists and links, and removes everything else (headings, fonts, colours, sizes, images and tables), so pasted text matches the site.
* Improved: formatted text saved in the portal is limited to what the editor toolbar can create. Formatting a developer has already added to an item, such as a heading, is kept. Saving in wp-admin is unchanged.
* New: developer filters `mnprcp_dashboard_items`, `mnprcp_dashboard_groups`, `mnprcp_dashboard_group`, `mnprcp_dashboard_attention` and `mnprcp_rich_text_allowed_html`. The `mnprcp_dashboard_cards` action still works.

= 1.2.1 =
* New: Client Portal → Go Pro, a short page about the Pro add-on. It's hidden once Pro is active, and the mnprcp_show_go_pro filter hides it on client sites.
* Fixed: the update-appearance and update-coming-soon abilities now accept a call with no settings.

= 1.2.0 =
* New: AI agent support. On WordPress 6.9 and later, AI agents (for example through the MCP Adapter) can set up the portal and add content using the plugin's abilities. Administrators only; every change is checked like the admin screens, and removals need a confirmation.
* New: developer methods `MNPRCP_Config::stored()` and `MNPRCP_Settings::update()`, and the `mnprcp_abilities` filter for add-ons.
* Fixed: the `post_id` shortcode example in the readme showed curly quotes on WordPress.org.

= 1.1.1 =
* Security: setup JSON from the builder, imports and setup files is sanitised as soon as it's decoded.
* Security: event data for search engines escapes tags inside its script block.
* New: Displaying content shows the address to use in a form plugin to send emails to a Site details email field.
* Fixed: an item with no main image showed a Remove button in the portal.

= 1.1.0 =
* New: Coming soon mode. Hide the website behind a simple holding page (or one of your own pages) while it's built or worked on, with a maintenance option and a private preview link. The portal keeps working.
* New: hooks for add-ons (portal screens, portal menu, dashboard cards, admin menu and portal page areas).
* Improved: presets are grouped by type when add-ons provide more.

= 1.0.0 =
* First public release.

== Upgrade Notice ==

= 1.5.0 =
Drafts and preview, version history, See the portal as a client, display formats and mobile images. Also fixes a critical error after saving the setup builder on PHP 8.

= 1.4.0 =
A redesigned Content screen and portal, plus Pages for content that appears once, such as an About page. Site details is now called Business details.

= 1.3.0 =
A redesigned dashboard and a tidier editor, with cleaner pasting from Word and Google Docs.

= 1.2.1 =
Adds a Go Pro page to the Client Portal menu and a small fix for AI agents.

= 1.2.0 =
Adds AI agent support: on WordPress 6.9 and later, agents can set up the portal and add content.

= 1.0.0 =
First public release.
