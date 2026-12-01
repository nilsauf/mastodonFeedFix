<?php
class MastodonFeedFix extends Plugin {

	private const TITLE_TEXT_LENGTH = 47;

	function about() {
		return array(
			0.1,
			"Fills missing titles in Mastodon RSS feeds",
			"nilsauf"
		);
	}

	function init($host) {
		$host->add_hook($host::HOOK_FEED_FETCHED, $this);
	}

	function hook_feed_fetched($feed_data, $fetch_url, $owner_uid, $feed) {
		$document = new DOMDocument();
		if ($feed_data === "" || !$document->loadXML($feed_data, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
			|| $document->doctype !== null) {
			return $feed_data;
		}

		$xpath = new DOMXPath($document);
		$generator = $xpath->evaluate("normalize-space(/rss/channel/generator)");
		if (!preg_match('/^Mastodon(?: v\d\S*)?$/i', $generator)) {
			return $feed_data;
		}

		$changed = false;
		foreach ($xpath->query("/rss/channel/item[not(title[normalize-space()])]") as $item) {
			$description = $xpath->evaluate("string(description)", $item);
			$text = $this->description_text($description);
			if ($text === "") {
				continue;
			}

			$title = $xpath->query("title", $item)->item(0);
			if ($title === null) {
				$title = $item->appendChild($document->createElement("title"));
			}
			$title->textContent = mb_substr($text, 0, self::TITLE_TEXT_LENGTH, "UTF-8") . "...";
			$changed = true;
		}

		return $changed ? ($document->saveXML() ?: $feed_data) : $feed_data;
	}

	private function description_text($description) {
		$description = preg_replace('~<br\b[^>]*>|</(?:p|div|li)\s*>~i', ' ', $description);
		$text = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, "UTF-8");
		return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $text));
	}

	function api_version() {
		return 2;
	}
}
