=== Scheduled Posts Showcase ===
Contributors: fernandot, ayudawp
Tags: scheduled-posts, future-posts, upcoming-posts, editorial-calendar, content-schedule
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display your scheduled and future posts on the frontend without generating 404 links. Show visitors what's coming next.

== Description ==

**Scheduled Posts Showcase** lets you display your scheduled (future) posts on the frontend of your WordPress site without creating problematic links to unpublished content.

Unlike other solutions that link to scheduled posts and generate 404 errors for visitors, this plugin shows post information (title, date, excerpt, featured image, categories) without ever exposing the permalink or post ID.

= Key Features =

* **No 404 errors** - Never generates links to unpublished content
* **Multiple display methods** - Use shortcode, widget, Gutenberg block, or REST API
* **Content filters** - Pick what to list by taxonomy, author and post type
* **Fully customizable** - Control what information to display and how it looks
* **Global settings with per-instance overrides** - Set defaults once, customize where needed
* **Translation ready** - Fully prepared for localization
* **Developer friendly** - Extensive hooks for customization

= Content Filters =

Choose exactly which scheduled posts get listed:

* **Post types** - One or several at a time, so posts, events and any other public post type can share the same list, plus an "All content types" box that also covers the ones registered later
* **Taxonomies** - Categories, tags and any other public taxonomy, including the ones registered by your custom post types
* **Include or exclude** - Show only the posts in the ticked terms, or hide them
* **Authors** - Perfect for a "coming soon" section per columnist on multi-author sites

Every filter starts on "any", so nothing is filtered until you untick one and pick what you want. Filters can be set globally in the settings page and overridden on each widget, block and shortcode.

= Display Options =

* Number of posts to show
* Featured image at any registered size, including a responsive "full width" option that fills the container
* Scheduled publication date
* Post excerpt (with configurable word count)
* Categories
* Custom heading with selectable HTML tag (headings, paragraph, span or div)
* Custom footer content for calls to action
* Custom CSS classes on the main container, both globally and per instance

= Appearance Options =

* Card or minimal container style
* Dashicon, theme default, or no list bullets
* Curated icon selector for list bullets
* Accent color customization
* Responsive design

= Visibility Control =

Choose who can see your scheduled posts:

* Everyone (public)
* Logged-in users only
* Editors and administrators only

= Usage =

**Shortcode:**

`[scheduled-posts-showcase]`

Without parameters it uses everything configured in Appearance → Scheduled Posts. With parameters:

`[scheduled-posts-showcase count="3" show_date="1" show_excerpt="1" container_style="card"]`

Filtering by content:

`[scheduled-posts-showcase post_type="post,event" categories="news,tutorials" authors="fernando" tax_mode="include"]`

* `post_type` - one slug, a comma-separated list, or `all` for every public post type
* `categories` and `tags` - term IDs or slugs, comma-separated, or `all` to skip that filter
* `tax_<taxonomy>` - any other taxonomy, for example `tax_genre="fiction,essay"`
* `authors` - user IDs or nicenames, comma-separated, or `all` to skip that filter
* `tax_mode` - `include` (default) or `exclude`

Attributes you do not write inherit the global settings, so `[scheduled-posts-showcase categories="news"]` keeps everything else as configured.

**Widget:**

Add the "Scheduled Posts Showcase" widget to any widget area from Appearance → Widgets.

**Gutenberg Block:**

Search for "Scheduled Posts" in the block inserter and add the block to any post or page.

**REST API:**

`GET /wp-json/scheduled-posts-showcase/v1/scheduled-posts`

Parameters: `per_page`, `fields`, `post_type` (comma-separated or `all`), `order`, `categories`, `tags`, `taxonomy`, `terms`, `authors`, `tax_mode`. Term and author parameters also accept `all` to skip that filter.

`GET /wp-json/scheduled-posts-showcase/v1/scheduled-posts?post_type=post,event&categories=news&authors=12`

= Why This Plugin? =

Existing plugins for displaying scheduled posts either:

* Are abandoned (some over 10 years old)
* Link to scheduled posts, causing 404 errors
* Use deprecated WordPress functions
* Lack modern features like Gutenberg blocks

Scheduled Posts Showcase solves all these problems with a modern, secure, and fully-featured solution.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/scheduled-posts-showcase/` or install directly from the WordPress plugin repository.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Configure global settings at Appearance → Scheduled Posts.
4. Add the widget, block, or shortcode wherever you want to display scheduled posts.

== Frequently Asked Questions ==

= Why don't the posts have links? =

By design, this plugin never creates links to scheduled posts. Linking to unpublished content causes 404 errors for visitors, which is bad for user experience and SEO. Instead, the plugin shows post information to build anticipation without broken links.

= Can I show scheduled posts for custom post types? =

Yes! Select any public post type from the settings page, or several at once, and specify them in the shortcode with `post_type="your_post_type"` or `post_type="post,your_post_type"`.

= Can I show only the scheduled posts of one category or author? =

Yes. The settings page has a "Content filters" section where you untick the "Any category" or "Any author" box and pick what you want, and decide whether the ticked terms are shown or hidden. Every widget, block and shortcode can override those filters with its own.

= Why don't I see the terms of my custom taxonomy under each post? =

Each post type shows the terms of its own hierarchical taxonomies, and falls back to the flat ones when it has none. If you need a different set, use the `spscase_term_taxonomies` filter.

= Does the plugin work with Redis or Memcached? =

Yes. The cache is invalidated by versioning its key, so scheduling or publishing a post refreshes the list immediately with any object cache backend.

= How do I customize the appearance? =

Use the settings page to configure global defaults for appearance. You can also override settings on individual instances (widget, block, shortcode). For advanced customization, use the CSS classes documented below.

= Is the REST API public? =

The REST API respects the same visibility settings as the other display methods. If you restrict visibility to logged-in users or editors, the API will also require authentication.

= Can I filter or modify the output? =

Yes! The plugin provides extensive hooks for developers. See the Developer Hooks section below for all available filters and actions with usage examples.

== Screenshots ==

1. Frontend display with card style
2. Frontend display with minimal style
3. Settings page - Display options
4. Settings page - Appearance options
5. Gutenberg block in editor
6. Classic widget configuration

== Changelog ==

= 1.3.3 =
Security fix: a square bracket in the title, excerpt, terms or image text of a scheduled post could run a shortcode on the page showing the list. Compatible with WordPress 7.2. WordPress 5.9 is now the minimum.

* Improved: compatibility with WordPress 7.2.
* Improved: the minimum WordPress version is now 5.9. The author filter passes a capability to the user query, an argument that 5.8 ignored, so on 5.8 the selector listed every user of the site instead of only the ones who can write posts.
* Improved: one database query less on every admin screen for everybody who is not an administrator. The activation notice read its stored flag before checking who was looking, and that flag is deleted 30 seconds after activation, so from then on the read found nothing and still cost a query on every admin page load.
* Fix: a scheduled post could run a shortcode on the page that shows the list. Its title, excerpt, term names and image alternative text are written by whoever scheduled the post, and the output of the block goes through the shortcode parser after the block itself has rendered, so a square bracket in any of those four values ran that shortcode for every visitor of the page, which somebody else publishes. The four values now have their registered shortcodes removed before they are printed, whether the brackets were typed as such or stored as HTML character references, so the text of a shortcode no longer shows up in the list; a square bracket that is not a shortcode, such as a year in brackets, is still shown as typed, and only text whose brackets are nested more than ten levels deep loses them. The REST API keeps serving the values unchanged, because it returns data and not HTML.

= 1.3.2 =
* Improved: compatibility with WordPress 7.1, whose block editor now always runs inside an iframe.
* Fix: the block lost the attribute types declared in block.json, so WordPress checked its attributes against a schema with no type and raised a PHP warning for each one on every render. On servers configured to display errors, those warnings were printed on the page.

= 1.3.1 =
* Improved: a heading or an empty-state message you write yourself can now be translated from WPML String Translation or Polylang, through the multilingual configuration the plugin ships
* Fix: the heading and the "No scheduled posts at this time" message no longer get stuck in the language of whoever saved the settings. Both were written to the database, so a multilingual site printed them in that one language to every visitor. They are resolved per visitor again, and a stored copy of the bundled text is cleaned up on update, in the settings and in every saved widget. Wording you typed yourself is kept untouched, and an empty heading still means no heading

= 1.3.0 =
* New: content filters by taxonomy. Show only the scheduled posts of the categories, tags or any other public taxonomy you pick, with an include or exclude mode, from the settings page, the widget, the block, the shortcode and the REST API.
* New: author filter, to build sections per columnist on multi-author sites.
* New: several post types at once. The post type selector is now multiple, so posts, events or any other public post type can share the same list.
* New: "All content types" option, which also covers post types registered later, so a plugin installed tomorrow starts being listed without touching the settings again.
* New: shortcode attributes `categories`, `tags`, `tax_<taxonomy>`, `authors` and `tax_mode`, and `post_type` now accepts a comma-separated list. Terms and authors can be written as IDs or as slugs, and any of them accepts "all" to skip that filter.
* New: REST parameters `categories`, `tags`, `taxonomy`, `terms`, `authors` and `tax_mode`, and `post_type` now accepts a comma-separated list or "all".
* New: `spscase_filter_taxonomies`, `spscase_term_taxonomies`, `spscase_terms_limit`, `spscase_authors_limit` and `spscase_author_options` filters.
* Improved: the settings page is now Appearance > Scheduled Posts. It was labelled "Future Posts", which did not match the plugin name anywhere else. The page slug is unchanged, so existing bookmarks and links keep working.
* Improved: "Show categories" now lists the terms of the taxonomies of each post type, so custom post types show their own terms instead of nothing.
* Improved: the `spscase_post_types` filter now applies to every surface (settings, widget, block, shortcode and REST), not just to the settings dropdown.
* Improved: the cache is also refreshed when the terms of a scheduled post change outside a post save (bulk edit, WP-CLI, REST) and when a scheduled post is permanently deleted.
* Fix: the shortcode ignored the global settings and always started from the factory defaults. A bare `[scheduled-posts-showcase]` now inherits what is configured in Appearance > Scheduled Posts, like the widget and the block already did, including the accent color.
* Fix: cache invalidation had no effect on sites with a persistent object cache (Redis, Memcached), where transients never reach wp_options, so a newly scheduled post could take up to an hour to show up. The cache key is versioned now, which works with any backend.
* Fix: the `relative` value documented for the `spscase_date_format` filter broke the output. It now renders "in 3 days" and keeps the absolute date in the title attribute of the time element.
* Fix: dates were built from the local date string, which shifted the displayed time by the site UTC offset when the format included hours.
* Fix: password-protected scheduled posts no longer expose their title and excerpt.
* Fix: removed an orphan editor script left behind by 1.1.0, the AJAX localization of the admin script that had no handler, and the Thickbox loading, unused since the promo sidebar dropped the plugin install modals.
* Fix: uninstalling no longer flushes the whole site object cache, and it cleans up its own cache version option and activation transient.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/scheduled-posts-showcase/trunk/changelog.txt) file

== Upgrade Notice ==

= 1.3.3 =
Security fix: a square bracket in the title, excerpt, terms or image text of a scheduled post could run a shortcode on the page showing the list. Compatible with WordPress 7.2. WordPress 5.9 is now the minimum.

= 1.3.2 =
Compatible with WordPress 7.1. Fixes the PHP warnings the block raised on every render, which were printed on the page on servers configured to display errors.

== CSS Customization ==

The plugin provides semantic CSS classes for easy customization.

= Available CSS Classes =

* `.sps-scheduled-posts` - Main container
* `.sps-style-card` - Card style container
* `.sps-style-minimal` - Minimal style container
* `.sps-scheduled-heading` - Heading element
* `.sps-scheduled-list` - Posts list (ul)
* `.sps-list-dashicon` - List with dashicon bullets
* `.sps-list-theme` - List with theme default bullets
* `.sps-list-none` - List with no bullets
* `.sps-scheduled-item` - Each post item (li)
* `.sps-scheduled-icon` - Dashicon bullet
* `.sps-scheduled-thumbnail` - Featured image container
* `.sps-scheduled-thumbnail--full-width` - Added to the thumbnail container when the "Full width" image size is selected
* `.sps-scheduled-title` - Post title
* `.sps-scheduled-date` - Scheduled date
* `.sps-scheduled-excerpt` - Post excerpt
* `.sps-scheduled-categories` - Categories list
* `.sps-scheduled-footer` - Custom footer content
* `.sps-no-scheduled` - Empty state message

= Example Customizations =

`/* Change font size for post titles */
.sps-scheduled-title {
    font-size: 1.1em;
}

/* Add more padding to the card container */
.sps-style-card {
    padding: 1.5em;
}

/* Custom color for the date */
.sps-scheduled-date {
    color: #666;
    font-style: italic;
}`

= Custom CSS Classes =

You can target a specific widget, block or shortcode without writing a long selector by adding your own classes:

* **Global**: Appearance → Scheduled Posts → Appearance section → "Custom CSS class". Space-separated. Applied to every instance.
* **Per instance**: each widget, block and shortcode has its own "Extra CSS class" field. These are appended to the global ones, never replace them.

`/* Style a specific instance */
.sps-scheduled-posts.sidebar-cta {
    background: #fffbe6;
    padding: 1.5em;
}`

= CSS Custom Property =

The accent color is available as a CSS custom property:

`/* Use the accent color in your custom styles */
.my-custom-element {
    border-color: var(--sps-accent-color);
}`

== Developer Hooks ==

The plugin provides filters and actions for developers to customize behavior without modifying plugin code.

= Filters with Examples =

**spscase_query_args**

Modify WP_Query arguments before fetching scheduled posts.

`add_filter( 'spscase_query_args', function( $args ) {
    // Only show posts from specific category
    $args['cat'] = 5;
    return $args;
} );`

**spscase_post_data**

Modify the data array for each post before rendering.

`add_filter( 'spscase_post_data', function( $post_data, $post ) {
    // Add custom field to post data
    $post_data['reading_time'] = get_post_meta( $post->ID, 'reading_time', true );
    return $post_data;
}, 10, 2 );`

**spscase_post_html**

Modify the HTML output for each individual post item.

`add_filter( 'spscase_post_html', function( $html, $post_data ) {
    // Add reading time after the title
    if ( ! empty( $post_data['reading_time'] ) ) {
        $badge = '<span class="reading-time">' . esc_html( $post_data['reading_time'] ) . ' min read</span>';
        $html = str_replace( '</span class="sps-scheduled-title">', '</span>' . $badge, $html );
    }
    return $html;
}, 10, 2 );`

**spscase_output_html**

Modify the complete rendered HTML output.

`add_filter( 'spscase_output_html', function( $html, $posts, $settings ) {
    // Wrap output in custom container
    return '<div class="my-custom-wrapper">' . $html . '</div>';
}, 10, 3 );`

**spscase_rest_post_data**

Modify post data in REST API responses.

`add_filter( 'spscase_rest_post_data', function( $post_data, $post ) {
    // Add author name to API response
    $post_data['author'] = get_the_author_meta( 'display_name', $post->post_author );
    return $post_data;
}, 10, 2 );`

**spscase_excerpt_length**

Override the excerpt word count.

`add_filter( 'spscase_excerpt_length', function( $length ) {
    // Shorter excerpts for sidebar widgets
    return 15;
} );`

**spscase_date_format**

Override the date format (default: WordPress date_format option). The special value `relative` renders the distance to the publication date ("in 3 days") and keeps the absolute date in the `title` attribute of the `<time>` element.

`add_filter( 'spscase_date_format', function( $format ) {
    // Show relative dates like "in 3 days"
    return 'relative';
} );`

**spscase_post_types**

Filter the available post types everywhere: settings page, widget, block, shortcode and REST API.

`add_filter( 'spscase_post_types', function( $post_types ) {
    // Remove 'page' from available post types
    unset( $post_types['page'] );
    return $post_types;
} );`

**spscase_filter_taxonomies**

Filter which taxonomies are offered as content filters for a set of post types.

`add_filter( 'spscase_filter_taxonomies', function( $taxonomies, $post_types ) {
    // Do not offer tags as a filter
    unset( $taxonomies['post_tag'] );
    return $taxonomies;
}, 10, 2 );`

**spscase_term_taxonomies**

Filter which taxonomies provide the terms displayed under each post.

`add_filter( 'spscase_term_taxonomies', function( $taxonomies, $post ) {
    // Show tags instead of categories
    return array( 'post_tag' );
}, 10, 2 );`

**spscase_terms_limit**

Maximum number of terms listed per taxonomy in the admin selectors (default: 200). Does not limit the query itself.

`add_filter( 'spscase_terms_limit', function( $limit, $taxonomy ) {
    return 'category' === $taxonomy ? 500 : $limit;
}, 10, 2 );`

**spscase_authors_limit**

Maximum number of authors listed in the admin selectors (default: 200).

`add_filter( 'spscase_authors_limit', function( $limit ) {
    return 50;
} );`

**spscase_author_options**

Filter the authors offered as a content filter.

`add_filter( 'spscase_author_options', function( $authors ) {
    // Only keep a given set of columnists
    return array_intersect_key( $authors, array_flip( array( 3, 7, 12 ) ) );
} );`

**spscase_cache_expiration**

Modify cache duration in seconds (default: 3600 = 1 hour).

`add_filter( 'spscase_cache_expiration', function( $seconds ) {
    // Cache for 6 hours on high-traffic sites
    return 6 * HOUR_IN_SECONDS;
} );`

**spscase_allowed_footer_html**

Modify allowed HTML tags for footer content.

`add_filter( 'spscase_allowed_footer_html', function( $allowed_tags ) {
    // Allow button element in footer
    $allowed_tags['button'] = array(
        'class' => true,
        'type'  => true,
    );
    return $allowed_tags;
} );`

= Actions with Examples =

**spscase_before_output**

Fires before the scheduled posts list renders.

`add_action( 'spscase_before_output', function( $posts, $settings ) {
    // Track impressions
    if ( function_exists( 'my_track_impression' ) ) {
        my_track_impression( 'scheduled_posts_widget' );
    }
}, 10, 2 );`

**spscase_after_output**

Fires after the scheduled posts list renders.

`add_action( 'spscase_after_output', function( $posts, $settings ) {
    // Output additional content after the list
    echo '<p class="sps-custom-note">Updated hourly</p>';
}, 10, 2 );`

== Support ==

Need private support or custom development?

Do you need one-on-one help, priority troubleshooting, or a custom feature, integration, or tweak built specifically for your site? I offer private support and custom development. Just [contact me](mailto:scheduled-posts-showcase@ayudawp.com) and tell me what you need.

Need help or have suggestions?

* [Official website](https://servicios.ayudawp.com)
* [WordPress support forum](https://wordpress.org/support/plugin/scheduled-posts-showcase/)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)
* [Documentation and tutorials](https://ayudawp.com)

Love the plugin? Please leave us a 5-star review and help spread the word!

== About AyudaWP ==

We are specialists in WordPress security, SEO, AI and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.