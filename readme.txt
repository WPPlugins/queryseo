=== QuerySEO – Pillar Pages, Clusters & Internal Links ===
Contributors: pacocarbonell
Tags: internal links, pillar pages, topic clusters, cannibalization, seo
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pillar pages, topic clusters and the internal links each topic is missing. Finds orphan pages and pages that compete for the same search.

== Description ==

QuerySEO reads your WordPress site, understands how it is organized and helps you link it the way search engines expect: every topic with its **pillar page**, every **cluster** page linked to it, and no two pages competing for the same search.

Everything it adds to your site has its own switch with three positions, so you can try it on your real site first:

* **Off**: QuerySEO only reads your site and shows you the map in the dashboard. Nothing is added.
* **Preview**: only administrators see it on the site, while logged in. Visitors and search engines see nothing.
* **Published**: everyone sees it. Directory pages also have a middle step, **published without indexing**.

**Your content is never modified.** Links and blocks are added when a page is shown, never saved into your posts. If you deactivate QuerySEO, your site is exactly as it was.

= The map of your site =

* **Pillars and clusters**: your posts and pages are grouped by what they talk about, whatever their category, and QuerySEO suggests the pillar page of each topic. You can choose another one, move a page to another topic, take it out or join two topics. Your choices always win.
* **How well each topic is linked**: whether every cluster links to its pillar and whether the pillar links back.
* **Cannibalization**: pages with the same focus keyword or very similar titles are flagged, with a suggested main page. QuerySEO never merges, deletes or redirects anything: the decision is yours.
* **Orphan pages**: pages that no other page links to.
* **Sales pages**: pages with a buy button are kept apart, so your articles can send readers to them.

= Topic links =

At the end of each page of a topic, a short block links to its pillar and to the other pages of the same topic that it does not link to yet. Off by default; try it in preview first.

= Directory pages =

For directory and catalog sites, QuerySEO can create one page per category, per city and per category in a city, linked to each other and from every listing, with their own title, description, canonical address, structured data (CollectionPage and BreadcrumbList) and sitemap. Pages with too few listings stay out of search results. Off by default.

= Structured data of your listings =

Tell QuerySEO what your listings are (a local business and its kind, a product, a property or a course) and which field holds the price, the address or the phone, and each listing page gets its Schema.org data. With Rank Math or Yoast SEO it goes inside their graph instead of adding a second one. Off by default.

= Works with your SEO plugin =

QuerySEO does not replace Rank Math or Yoast SEO: it does what they don't. It reads the focus keyword and the noindex you set in them, adds the directory pages to their sitemap and extends their structured data instead of duplicating it. It also understands Advanced Custom Fields and Polylang.

= The QueryPress family: plugins that connect on their own =

QuerySEO is part of a family of plugins by the same author, made to work together. Install only the ones you need: they detect your fields and records on their own, with nothing to connect or set up.

* **<a href="https://wordpress.org/plugins/paco-live-search/">Paco Live Search &amp; Directory</a>** (free): build a searchable directory with your own fields. Its records, categories and city field are used by QuerySEO for the directory pages and the structured data automatically.
* **<a href="https://wordpress.org/plugins/querycompare/">QueryCompare</a>** (free): visitors compare listings side by side.
* **<a href="https://wordpress.org/plugins/querylinkhealth/">QueryLinkHealth</a>** (free): finds broken links and expired listings in your directory.

You will find all of them, with their status and an install button, in <strong>QuerySEO &gt; QueryPress family</strong> (or in <strong>Live Search &gt; QueryPress family</strong> when Paco Live Search &amp; Directory is active, so the family is never shown twice). That page only shows information: nothing is installed or sent anywhere on its own.

QuerySEO also works on its own on any blog or website: pillars, clusters, cannibalization, orphan pages and topic links don't need a directory.

= Your data stays on your site =

* The analysis runs on your own server. QuerySEO does not connect to any external service and sends no data anywhere.
* While topic links or directory pages are in preview or published, the map is updated once a day in the background, in short turns that never hit your hosting's time limit.
* Deleting the plugin removes all its settings and the saved map. Your content was never changed, so nothing else is left behind.

= About =

Developed and maintained by Paco Carbonell. Guides, demos and help are available at <a href="https://querypress.es/en/">querypress.es</a>.

== Installation ==

1. Install and activate the plugin.
2. Go to **QuerySEO** in your dashboard menu and click **Analyze my site**. The map is built in a few seconds; nothing is changed.
3. Review your pillars, clusters, cannibalization and orphan pages, and adjust the topics if you want.
4. In **Settings**, put topic links, directory pages or structured data in **Preview** to see them on your site as an administrator, and publish them when you are happy.

== Frequently Asked Questions ==

= Does it change the text of my posts? =

No. Links and blocks are added when a page is shown and are never saved into your content. If you deactivate the plugin, everything is as it was.

= Does it merge, delete or redirect pages? =

Never. When it finds a problem, such as two pages competing for the same search, it suggests what to do and the decision is yours.

= Is it compatible with Rank Math or Yoast SEO? =

Yes. It reads their focus keyword and noindex settings, adds the directory pages to their sitemap and extends their structured data instead of duplicating it.

= Do I need Paco Live Search & Directory? =

No. Pillars, clusters, cannibalization, orphan pages and topic links work on any site. Directory pages and listing structured data work with any content type, with fields from Paco Live Search &amp; Directory, Advanced Custom Fields or taxonomies.

= How often is the map updated? =

When you click "Analyze again" and, while topic links or directory pages are in preview or published, once a day in the background.

= What happens if I deactivate or delete it? =

Deactivating removes the topic link blocks, the directory pages and the structured data from your site at once. Deleting it from the Plugins screen also removes its settings and the saved map.

== Screenshots ==

1. Summary: how many pages QuerySEO read, your topics with a pillar page, orphan pages, possible cannibalization and how well each topic is linked.
2. Pillars and clusters: QuerySEO groups your pages by topic and suggests a pillar. Choose another pillar or move a page to another topic, and it keeps your choice.
3. Cannibalization: pages that may compete for the same search, with the reason and the suggested main page. Nothing is merged, deleted or redirected.
4. Orphan pages: pages no other page links to from its content.
5. Directory: the category, city and category-in-city pages QuerySEO can build from your listings. Only pages with enough listings are shown to Google.
6. Settings: everything starts in preview, so only administrators see the changes until you publish them.
7. What visitors see at the end of a topic page: links to its pillar and to its closest sister pages.
8. A directory page built from your listings, linked to its category and its city.

== Changelog ==

= 1.0.0 =
* First stable version on WordPress.org.
* New "QueryPress family" page in the QuerySEO menu: the other plugins of the family, whether they are installed and active, and a button to install or activate them with the standard WordPress screens. It only shows information on its own page: nothing is installed or sent anywhere on its own. If Paco Live Search & Directory is active, the page is not added, because Live Search already shows the family.
* A small, dismissible message on the QuerySEO screen asks for a review once the plugin has been in use for a week and has analyzed your site. It can be postponed or closed for good.
* The address of the directory pages starts as "explore" on sites in English and other languages, and as "explorar" on sites in Spanish. Sites that already saved an address keep it.
* Readme: screenshots.

= 0.7.1 =
* The addresses of the directory pages are only added while the directory pages are turned on, and never when a page or post already uses that address. A page or post always wins over a directory page.
* Structured data is printed with safe JSON encoding.

= 0.7.0 =
* First version submitted to WordPress.org: map of pillars and clusters, cannibalization, orphan pages, topic links, directory pages and structured data of listings, each with its own off / preview / published switch.
* Translations are loaded from translate.wordpress.org.
