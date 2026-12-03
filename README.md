# mastodonFeedFix

A Tiny Tiny RSS plugin that fills missing titles in [Mastodon](https://github.com/mastodon/mastodon) RSS feeds. During a feed update, it uses the first 47 characters of the post's plain text followed by `...`. Posts that already have a title keep it.

Install the plugin in the `mastodonfeedfix` directory under your Tiny Tiny RSS local plugins directory, then enable it in **Preferences → Plugins**. The plugin recognizes Mastodon using the RSS generator field. Previously imported posts can pick up titles when Tiny Tiny RSS processes them again and the posts are still present in the feed.

Run the regression test with `php tests/feed_titles.php` using PHP with DOM and mbstring enabled.
