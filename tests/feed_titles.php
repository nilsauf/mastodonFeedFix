<?php

class Plugin {
	function hook_feed_fetched($feed_data, $fetch_url, $owner_uid, $feed) {
		throw new LogicException("The plugin must implement the feed hook.");
	}
}

class TestPluginHost {
	const HOOK_RENDER_ARTICLE = "hook_render_article";
	const HOOK_FEED_FETCHED = "hook_feed_fetched";

	public $hooks = [];

	function add_hook($name, $plugin) {
		$this->hooks[$name] = [$plugin, $name];
	}

	function import($xml) {
		$hook = $this->hooks[self::HOOK_FEED_FETCHED] ?? null;
		return $hook ? $hook($xml, "https://example.test/@user.rss", 1, 1) : $xml;
	}
}

require __DIR__ . "/../init.php";

function expect_same($expected, $actual, $message) {
	if ($expected !== $actual) {
		throw new RuntimeException($message . "\nExpected: " . var_export($expected, true)
			. "\nActual: " . var_export($actual, true));
	}
}

$host = new TestPluginHost();
(new MastodonFeedFix())->init($host);

$long_post = str_repeat("é", 48);
$xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"><channel>
	<title>Example account</title>
	<generator>Mastodon v4.0.2</generator>
	<item><description><![CDATA[<p>Hello &amp; welcome</p><p>Second paragraph</p>]]></description></item>
	<item><title>   </title><description>$long_post</description></item>
	<item><title>Existing title</title><description>Leave my title alone.</description></item>
	<item><description><![CDATA[<p>&nbsp;</p>]]></description></item>
</channel></rss>
XML;

$result = $host->import($xml);
$document = new DOMDocument();
$document->loadXML($result);
$xpath = new DOMXPath($document);
expect_same("Hello & welcome Second paragraph...",
	$xpath->evaluate("string(/rss/channel/item[1]/title)"),
	"Import fills a missing title with plain text.");
expect_same(str_repeat("é", 47) . "...",
	$xpath->evaluate("string(/rss/channel/item[2]/title)"),
	"Import replaces a whitespace-only title and truncates by character.");
expect_same("Existing title", $xpath->evaluate("string(/rss/channel/item[3]/title)"),
	"An explicit title is preserved.");
expect_same(false, $xpath->evaluate("boolean(/rss/channel/item[4]/title)"),
	"A post without text remains untitled.");
expect_same($result, $host->import($result), "Processing the same feed twice is idempotent.");

$foreign_feed = str_replace("Mastodon v4.0.2", "Another RSS generator", $xml);
expect_same($foreign_feed, $host->import($foreign_feed), "Other RSS feeds pass through unchanged.");
$missing_generator = str_replace("<generator>Mastodon v4.0.2</generator>", "", $xml);
expect_same($missing_generator, $host->import($missing_generator), "Feeds without a generator pass through unchanged.");
$malformed_feed = "<rss><channel><generator>Mastodon v4.0.2</generator>";
expect_same($malformed_feed, $host->import($malformed_feed), "Malformed XML passes through unchanged.");

echo "Feed title regression tests passed.\n";
