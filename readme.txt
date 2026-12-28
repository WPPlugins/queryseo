=== Paco Live Search & Directory ===
Contributors: pacocarbonell
Tags: live search, directory, business directory, listings, video
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live search for your directory, posts and pages, with your own fields and filters. Turn your records and posts into short videos.

== Description ==

Paco Live Search & Directory lets you build a searchable directory for any kind of site: businesses, products, properties, courses, events, members... You define the fields, add your records, and show the search anywhere with a block or a shortcode. It can also search your posts, pages and other content, alone or together with your records. No code needed. And every record or post can become a short video with one click, ready for your website, YouTube or social networks.

🔍 [Live demo](https://querypress.es/en/#demos) · 📘 [Guides and help](https://querypress.es/en/) · ⭐ [QueryPress Pro add-on](https://querypress.es/en/querypress-pro-addon/)

https://www.youtube.com/watch?v=f8JIO-yBa0o

= What you can build =

* 🏪 **Business directories:** restaurants, shops, services or professionals in your area, filtered by city, type or price.
* 🏠 **Real estate listings:** properties with price, bedrooms, area and location filters.
* 🛒 **Product catalogs:** products with brand, price and features, without needing an online shop.
* 📅 **Events and courses:** agendas and training catalogs with dates, places and categories.
* 📰 **A better search for your blog:** live results for your posts and pages, with their date, a short summary and a category filter.

Each of them is ready in one click with the Quick start templates, and you can then adapt it to your needs.

= Main features =

* **Videos of your records and posts.** One click turns a record or a post into a 15-second video with its photo, its data and music, made in your own browser. Save it to the Media Library or download it as MP4.
* **Search your posts and pages too.** Turn on "Search also in" in the settings and choose, in each search, where it looks: your records, your posts, your pages, other content types, or all of them together. Each result shows what it is (post, page...), posts show their date and a short summary, and a "Content type" filter appears when a search mixes types. A search page never shows itself in its own results.
* **Quick start templates.** Business directory, real estate, product catalog or events: a working directory with sample records in one click.
* **Your own fields.** Create text, number, phone, email and website fields (price, brand, city...) and choose for each one whether it is searchable, shown as a filter, and shown in the results card.
* **Clickable contact details.** Phone numbers call, emails open the mail app and websites open in a new tab, in the results and on each record page.
* **Ready for SEO.** Each record page gets its own description for Google and for social networks, written automatically. With Rank Math or Yoast SEO, your fields become variables for your titles and descriptions, and the plugin never adds a second set of tags. Sample records stay out of Google.
* **A block for the editor.** Add the **Live Search** block to any page and choose where it searches, the category, the width, the results per page and the filters in the sidebar, with a preview. The shortcode keeps working too.
* **Live search.** Results update while the visitor types, without reloading the page. It still works as a normal form if JavaScript is disabled.
* **Fast on large catalogs.** The plugin keeps its own search index (MySQL FULLTEXT when available) instead of scanning every record on each search. Tested with 35,000 records on ordinary shared hosting: every search, results included, answers in less than 50 milliseconds.
* **Light on your site.** Styles and scripts load only on the pages that show the search. Our own site, querypress.es, has the search on its home page and scores 100 in performance, accessibility, best practices and SEO in Google PageSpeed Insights, on mobile and desktop (December 2026). Don't take our word for it: [check it yourself](https://pagespeed.web.dev/analysis?url=https%3A%2F%2Fquerypress.es%2F).
* **Forgiving search.** Ignores accents and capital letters and matches the beginning of words, so "mad" finds "Madrid".
* **Filters.** Dropdown filters, minimum/maximum ranges for numbers, and a category filter.
* **Full-width or compact search box.** Show the search and the filters across the whole page, in two rows, so the results are visible at once. Or keep the classic compact box.
* **Categories and pagination.**
* **Record page.** Each record gets its own page that shows its fields in a clean table.
* **Your own URLs.** Choose the URL base (for example /directory/ or /products/) and the names used for one record and for all records.
* **Mobile first.** Responsive layout styled with CSS variables, so it is easy to adapt to your theme.
* **Translation ready.** Fully prepared to be translated into any language.
* **Safe uninstall.** Your data is kept when you delete the plugin, unless you explicitly tick the option to remove everything.

= How to use it =

The fastest way: open Live Search > Quick start, pick a template (business directory, real estate, product catalog or events) and you get the fields, categories, sample records and a search page in one click.

Or build it yourself:

1. Go to Live Search > Fields and create the fields your records need.
2. Go to Live Search > Records and add your records.
3. Add the **Live Search** block to any page, or the shortcode `[querypress]` if you prefer.

You will find everything under **Live Search** in your WordPress menu. The width of the search box is chosen in **Live Search > Settings**.

To search your posts and pages too, tick them in **Live Search > Settings > Search also in**, and then choose them in the "Search in" option of the block, or use `[querypress source="post,page"]`.

= Shortcode options =

* `per_page` - number of results per page.
* `category` - show only records from a category (slug).
* `show_filters` - `yes` or `no`.
* `show_category_filter` - `yes` or `no`.
* `form` - `wide` (full width) or `compact`. If you leave it out, the width chosen in the settings is used.
* `source` - where the search looks: `records` (the default), one or more content types turned on in "Search also in" separated by commas (for example `post,page`), `records,post`, or `all`.
* `exclude` - IDs of posts or pages to leave out of the results, separated by commas. The page that shows the search is always left out.

Examples: `[querypress per_page="12" category="restaurants"]` · `[querypress source="post"]` · `[querypress source="records,post,page"]`

= Videos of your records and posts =

Turn any record or post into a short video, ready for your website, YouTube, Instagram or TikTok, without any video editor.

https://www.youtube.com/watch?v=l9BSxKgbs_o

* **One click from each record or post.** The "Video" box of the edit screen takes you to **Live Search > Videos** with that content ready.
* **Made with your own data.** A record shows its photo, its category and up to four of its fields (city, price, phone, website…). A post shows its featured image and its headings as a numbered list, or its summary.
* **Beautiful without a photo too.** Content without a featured image gets a design of its own, with its colours and its initial.
* **Change the texts before you create it.** Title, label, data, points of the article and closing text, with a live preview of each scene. Your content is not modified.
* **Royalty-free music.** Two CC0 tracks you can use in any video, also on YouTube and in commercial videos. Listen to them before you choose.
* **Made in your browser.** The video is created on your own computer, in a few seconds: your server does no work and nothing is sent to any outside service. It needs a recent version of Chrome, Edge, Safari or Firefox.
* **Linked to its content.** Saved videos go to the Media Library and appear in the "Video" box of their record or post.

= Works with your SEO plugin =

Paco Live Search does not compete with your SEO plugin: it works with it.

* **With Rank Math or Yoast SEO**, every field becomes a variable you can use in the title and the description of your records. For example, the title template `%title% in %qp_city% %sep% %sitename%` gives "Penthouse with sea views in Valencia - My site" in Rank Math (in Yoast SEO, write `%%qp_city%%`). There are also `%qp_category%` and `%qp_summary%`, a summary of the record data that is perfect for descriptions. You will find your variables in **Live Search > Fields**.
* **Without an SEO plugin**, each record page gets a description for Google and the title and image shown when it is shared on WhatsApp or social networks. With an SEO plugin, the plugin prints none of these tags: it only fills the description when the SEO plugin would leave it empty. You can turn it off in **Live Search > Settings**.
* **Sample records stay out of Google.** The records created by Quick start get "noindex" and are left out of the sitemaps of WordPress, Rank Math and Yoast SEO, so they never show up in search results if you forget to delete them. Your own records are never affected.

= The QueryPress family: plugins that connect on their own =

Paco Live Search & Directory is the base of a family of plugins by the same author, made to work together. Install only the ones you need: they detect your fields and records on their own, with nothing to connect or set up. No more plugins from a dozen authors that clash with each other.

* **[QueryCompare](https://wordpress.org/plugins/querycompare/)** (free): visitors compare records side by side, with the differences highlighted. The fields of your records (price, city, rating…) appear in QueryCompare automatically, ready to tick.
* **<a href="https://wordpress.org/plugins/querylinkhealth/">QueryLinkHealth</a>** (free): finds broken website and booking links in your records, plus expired records and records nobody has reviewed, in one health panel. Your link fields are detected automatically.
* **[QuerySEO](https://wordpress.org/plugins/queryseo/)** (free): pillar pages, topic clusters and the internal links each topic is missing. With your records it can build a page per category and per city, linked to every record, with its structured data.
* More plugins of the family are on the way, and each new one will connect to your directory in the same way.

You will find them all, with their status and an install button, in **Live Search > QueryPress family**.

= Your data stays on your site =

* All records, fields and settings are stored in your own WordPress database. The plugin does not send any data to external servers.
* Videos are made in your own browser. They are uploaded to your own Media Library only when you click "Save to the Media Library".
* Updates keep your fields, records and settings as they are.

= Optional add-on =

This plugin is complete and free, with no limits on records, fields or searches. If you want more design options, contact buttons, CSV import or featured records, there is an optional paid add-on, QueryPress Pro. If you ever stop renewing it, everything keeps working: you only stop receiving updates and support.

= For developers =

The plugin offers hooks and filters (prefixed `querypress_`) to extend fields, sanitization, the record page and the post type arguments. See the FAQ for the full list.

= About =

Developed and maintained by Paco Carbonell. Guides, demos and help are available at [querypress.es](https://querypress.es).

= Credits =

* Videos are packaged with [mp4-muxer](https://github.com/Vanilagy/mp4-muxer) by Vanilagy, MIT License.
* Music, dedicated to the public domain ([CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/)): "[Tropical Welcome intro](https://freemusicarchive.org/music/Ondrosik/no-words/tropical-welcome-intro/)" and "[Fresh start](https://freemusicarchive.org/music/Ondrosik/burnout/fresh-start/)" by Ondrosik. Details in `admin/music/CREDITS.txt`.

== Installation ==

1. Upload the `paco-live-search` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin.
3. Create your fields in Live Search > Fields.
4. Add records and place `[querypress]` on a page.

If you import records directly into the database or restore a backup, open Live Search > Search index and click "Rebuild index".

== Frequently Asked Questions ==

= Where do I find the plugin after activating it? =

In your WordPress menu, under **Live Search**: Fields, your records, Categories, Settings, Search index, Quick start, Videos and QueryPress family.

= How do I make the search box full width? =

Go to **Live Search > Settings** and choose "Full width" in "Search box width". The search goes in the first row and the filters in the second one, across the whole page. To change it in one search only, use `[querypress form="wide"]` or `[querypress form="compact"]`.

= Is there a block for the editor? =

Yes. In the block editor, add the **Live Search** block (search for "Live Search" or "directory"). In its sidebar you choose where it searches (your records, your posts, your pages...), the category, the search box width, the results per page and whether the filters are shown. It works exactly like the `[querypress]` shortcode.

= Can it search my posts and pages too? =

Yes. Go to **Live Search > Settings**, tick the content types in "Search also in" and save; the search index is updated on its own. Then choose them in each search: in the "Search in" option of the block, or with `[querypress source="post,page"]`. Your directory searches are not affected: a search without `source` keeps showing only your records. When a search shows only posts, its category filter uses the categories of your posts.

= Does it search WooCommerce products? =

Not yet. Products need their price, stock and catalog visibility to be shown well, so they are left out of "Search also in" for now.

= How do I make a video of a record or a post? =

Open the record or post and click **Create video** in the "Video" box of the sidebar, or go to **Live Search > Videos** and choose it from the list. Change the texts and the music if you like and click **Create video**. Then download the MP4 or save it to the Media Library.

= Can I use the music on YouTube and in commercial videos? =

Yes. The included tracks are dedicated to the public domain (CC0 1.0): you can use them in any video, also commercial ones, with no attribution required. Their sources are listed in the Credits section and in `admin/music/CREDITS.txt`.

= Which browsers can create videos? =

Recent versions of Chrome, Edge, Safari and Firefox. If a browser cannot add the music, the video is made without it and you are told so. Chrome and Edge give the best results.

= Is my content sent anywhere to make the video? =

No. The video is made in your own browser, on your own computer. It is uploaded to your own Media Library only when you click "Save to the Media Library".

= How fast is it with thousands of records? =

We tested it with 35,000 records on ordinary shared hosting (PHP 8.3 and MariaDB). Every search answered in less than 50 milliseconds, including building the results. Compared with the standard WordPress query for the same search, a filter by city was about 13 times faster and a filter by a price range more than 50 times faster, while searches of words were 2 to 6 times faster.

= Does it slow down my site? =

No. Styles and scripts load only on the pages that show the search, and searches use the plugin's own index. Our own site, querypress.es, has the search on its home page and scores 100 in performance in Google PageSpeed Insights, on mobile and desktop. You can [check it yourself](https://pagespeed.web.dev/analysis?url=https%3A%2F%2Fquerypress.es%2F). The score of each site also depends on its theme and hosting.

= Does it work with any theme? =

Yes. It uses your theme's page and single templates and adds its own scoped styles.

= Why is a search result missing? =

Open Live Search > Search index. If it says some records are missing, click "Rebuild index".

= Can I change the URL of the records? =

Yes, in Live Search > Settings. If your site is already live and indexed, set up redirects from the old URLs.

= What happens to my data if I delete the plugin? =

Nothing, by default. Your fields, settings and records are kept. To remove everything, tick "Delete all the plugin data when the plugin is deleted" in Live Search > Settings before deleting the plugin.

= Does the plugin send any data to external servers? =

No. Everything is stored in your own WordPress database and the search runs on your own site. Videos are made in your own browser.

= Can visitors compare records? =

Yes, with the free QueryCompare plugin. It adds an "Add to compare" button to your records and a side-by-side table, and it detects the fields of your records automatically.

= Does it work with Rank Math and Yoast SEO? =

Yes. Your fields become variables for the titles and descriptions of your records: `%qp_city%`, `%qp_price%`, `%qp_category%`, `%qp_summary%`… (in Yoast SEO, with two % signs: `%%qp_city%%`). Add them in the title templates of your records, in Rank Math > Titles & Meta or in Yoast SEO > Settings. The list of your variables is in Live Search > Fields. With an SEO plugin active, Paco Live Search never prints its own description or social tags, so there are no duplicates.

= Will the sample records appear in Google? =

No. The sample records of Quick start get "noindex" and are left out of the sitemaps of WordPress, Rank Math and Yoast SEO. When you delete them, or create your own records, nothing else changes: your own records are indexed as usual.

= Is there a Pro version? =

Yes, an optional paid add-on that adds design options, contact buttons, CSV import, featured records, structured data for Google and more. The free plugin does not need it and is not limited in any way. If you stop renewing the add-on, it keeps working; you only stop receiving updates and support.

= Does it add anything to my front end on other pages? =

No. Styles and scripts load only on pages that contain the shortcode.

= Can developers extend the plugin? =

Yes. Besides the existing filters and actions, the plugin offers these hooks:

* `querypress_field_value_html` - change the HTML of a value in the cards and on the record page (for example, to make a phone number a link).
* `querypress_filter_option_label` - change the text of the options of a filter dropdown.
* `querypress_container_classes` and `querypress_card_classes` - add CSS classes to the search box and to each result card.
* `querypress_card_start` and `querypress_card_end` - print extra content inside each result card.
* `querypress_sort_rules` - change the order of the results (records first, by a field, by title or by date).
* `querypress_default_form_width` - the search box width used while nothing has been saved in the settings.
* `querypress_wide_align` - whether the full-width search uses the wide size of block themes (true by default in block themes).
* `querypress_seo_vars` and `querypress_seo_var_value` - add SEO variables or change their values.
* `querypress_seo_description` - change the automatic description of a record.
* `querypress_seo_plugin_active` - tell the plugin that another SEO plugin prints the description.
* `querypress_video_post_types` - the content types that can become a video (records and posts by default).
* `querypress_video_tracks` - add music tracks for the videos.
* `querypress_extra_content_types` - the content types offered in "Search also in" (all public types except records and media by default).

== Screenshots ==

1. Full-width search: the search box on top, the filters below and the results visible at once.
2. Live search: the results update while the visitor types, without reloading the page.
3. Filters: dropdowns, minimum and maximum ranges for numbers, and categories, all combined.
4. The compact search box, for pages with a sidebar or if you prefer the classic look.
5. The page of a record, with its data in a clean table and a "Back to results" link.
6. Ready for phones: the search, the filters and the record pages fit any screen.
7. Works with QueryCompare: visitors compare your records side by side, with the differences highlighted.
8. Quick start: a business directory, real estate listings, a product catalog or events in one click.
9. The Fields screen: text, number, phone, email or website fields, with an optional prefix or suffix, searchable, shown as a filter or in the results card.
10. Editing a record: the title, the description and its own fields in the details box.
11. Where to find it: the Live Search menu. In Settings you choose the URL base, the names, the results per page and the search box width.
12. The Search index screen: the plugin keeps its own index so searches stay fast.
13. The Live Search block: add it from the block inserter and choose where it searches, the category, the width, the results per page and the filters in the sidebar.
14. The QueryPress family page: the other plugins of the family, their status and what they already detect from your directory.
15. Ready for SEO: your fields become variables for the titles and descriptions of Rank Math or Yoast SEO, listed in Live Search > Fields.
16. Description for Google: each record page gets its own description automatically. With an SEO plugin active, it only fills the descriptions it leaves empty.
17. Videos: turn a record or a post into a short video with its photo, its data and music, and change its texts with a live preview.
18. A video of a post: its headings appear as a numbered list.
19. Search your posts and pages too: each result shows its type, posts show their date and a summary, and the "Content type" filter narrows the results.
20. "Search also in" in the settings: choose which content types the search can use besides your records.

== Changelog ==

= 1.7.1 =
* The QueryPress family page now includes QuerySEO, the new free plugin for pillar pages, topic clusters and internal links, and tells you whether it already uses your records.

= 1.7.0 =
* New: search your posts, pages and other content types too. Tick them in **Live Search > Settings > Search also in**, and choose in each search where it looks with the new `source` option (`post`, `post,page`, `records,post` or `all`). Searches without `source` keep showing only your records, as before.
* The Live Search block has a new "Search in" option.
* Results of posts and pages show their type, posts show their date, and both show a short summary.
* A new "Content type" filter appears when a search mixes types. When a search shows only posts, the category filter uses the categories of your posts.
* The page that shows the search no longer appears in its own results. New `exclude` option to leave out other posts or pages.
* The search index now also stores the content type, so searches limited to one type stay as fast as before. The index is rebuilt on its own once after updating.
* New hook for developers: `querypress_extra_content_types`.

= 1.6.1 =
* Faster search on large directories: the number of results is now counted in the same query as the results, so searches with categories, filters or common words take about half the time. Tested with 35,000 records.
* Searches with several words ignore filler words such as "el", "la", "de" or "the": "hotel el olivo" finds the same as "hotel olivo".
* Searches of one or two letters, which run while the visitor starts typing, are faster: about twice as fast with many records.
* A search that only limits the results to a category, with nothing typed and no filters, now uses the normal WordPress query, which is the fastest for that case.

= 1.6.0 =
* New: videos of your records and posts. A new **Live Search > Videos** screen and a "Video" box on the edit screen of each record and post turn them into a 15-second MP4 video with their photo, data and music, made in your own browser. Videos can be downloaded or saved to the Media Library, where they are linked to their content.
* Records show their category and up to four fields; posts show their headings as a numbered list, or their summary. Content without a featured image gets a design of its own.
* The texts of each video can be changed before creating it, with a live preview of the cover, the details and the closing scenes. Your content is not modified.
* Two royalty-free CC0 music tracks, with a button to listen to them first.
* New hooks for developers: `querypress_video_post_types` and `querypress_video_tracks`.
* The Live Search block now uses version 3 of the block API, ready for the editor of WordPress 7.0 and later.

= 1.5.4 =
* Full-width search in block themes (Twenty Twenty-Five and others): the search now uses the wide size of the theme, so the search, the filters and the results really spread across the page instead of staying in the narrow text column. Classic themes are not affected. Developers can turn it off with the new `querypress_wide_align` filter.

= 1.5.3 =
* The Business directory template of Quick start now has a Website field, and its sample records use example addresses (example.com, example.org and example.net, reserved for examples). Plugins of the family such as QueryLinkHealth and QueryCompare have something to work with right away. Directories you already created are not changed.

= 1.5.2 =
* The "Optional Pro add-ons" section of the QueryPress family page now includes QueryLinkHealth Pro.

= 1.5.1 =
* The QueryPress family page now includes QueryLinkHealth, the new free plugin that finds broken links and expired records in your directory, and tells you whether it is already checking your records.
* QueryPress family page: the name of your records is written in lower case in the middle of a sentence, and the note at the bottom lines up with the cards.

= 1.5.0 =
* Your fields as SEO variables: with Rank Math or Yoast SEO, use %qp_city%, %qp_price%… (one per field), %qp_category% and %qp_summary% in the title and description templates of your records. Rank Math shows a real value of your records in its preview. The list is in Live Search > Fields.
* New "Description for Google" option in Live Search > Settings, on by default: each record page gets a description (from its excerpt, its text or its data) and, without an SEO plugin, the title and image shown when it is shared. With an SEO plugin active, nothing is printed: it only fills the description that plugin would leave empty. It used to be part of QueryPress Pro.
* The sample records of Quick start get "noindex" and are left out of the sitemaps of WordPress, Rank Math and Yoast SEO. Your own records are not affected.
* With an older version of QueryPress Pro (before 0.20.0) active, the Pro keeps writing the description, so it never appears twice.

= 1.4.1 =
* With the block editor, the search page created by Quick start now uses the Live Search block, so its options are at hand.
* The Fields screen mentions the Live Search block.
* The QueryPress family page also lists the Pro Directory plan.

= 1.4.0 =
* New "Live Search" block for the block editor: add the search to any page without a shortcode, and choose the category, the search box width, the results per page and the filters in the sidebar, with a live preview. It uses the same code as the [querypress] shortcode, so both work the same.

= 1.3.0 =
* New field types: Phone, Email and Website. Their values are clickable in the results and on the record page (call, write an email or open the website). The Business directory template now uses a Phone field. Fields of these types created with QueryPress Pro keep working as they are.
* New "QueryPress family" page in Live Search: the other plugins of the family, whether they are installed and active, what they already detect from your directory, and a button to install or activate them with the standard WordPress screens. It only shows information on its own page: nothing is installed or sent anywhere on its own.

= 1.2.0 =
* New "Search box width" option in Live Search > Settings: Compact (as before) or Full width, with the search and the filters in two rows so the results are visible at once. It can also be set per search: [querypress form="wide"].

= 1.1.0 =
* New Quick start screen: create a business directory, real estate listings, a product catalog or an events list in one click, with fields, categories, sample records and a search page.
* Sample records can be deleted with one button when you no longer need them. Your own fields, records and categories are never changed.
* On an empty site, the plugin's screens point to the Quick start templates.
* A filter is no longer shown when no record (in the categories of that search) has a value for it.

= 1.0.1 =
* Fields of a type that comes from an add-on that is not active are now shown read-only in the record editor, with a note. Their values are kept and are not changed when you save.
* The Fields screen now marks those fields as "add-on not active" instead of showing the internal type name.

= 1.0.0 =
* First stable version on WordPress.org.
* A small, dismissible message on the plugin's own screens asks for a review once the plugin has been in use for a week and has a few records. It can be postponed or closed for good.

= 0.2.1 =
* Plugin renamed to Paco Live Search & Directory.
* Password-protected records are no longer included in the search index or in the results.
* The search index tables now install correctly on older MySQL and MariaDB versions.
* Translations are now loaded from translate.wordpress.org.

= 0.2.0 =
* New hooks for developers: value HTML, filter option labels, container and card classes, card content and result ordering.
* The colours of the search box border and of the button text now use CSS variables.
* Removed an unused duplicate file.

= 0.1.3 =
* Units: optional prefix and suffix for fields (for example € or m²).
* Min/Max range filters, filters limited to the selected category.
* "Back to results" link on the record page.
* Fixes and performance improvements.

= 0.1.0 =
* First public version.
