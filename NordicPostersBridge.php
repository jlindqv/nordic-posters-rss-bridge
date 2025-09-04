<?php
declare(strict_types=1);

class NordicPostersBridge extends BridgeAbstract {
    const NAME = 'Nordic Posters – New Movie Posters';
    const URI = 'https://www.nordicposters.se/filmaffisch/';
    const DESCRIPTION = 'Showing the latest 200 posters from NordicPosters.se';
    const MAINTAINER = 'Jimmy Lindqvist';

	const ERR_EMPTY_HTML = 'Empty reply from nordicposters.se';
	const ERR_FETCH_FAIL = 'Failed to fetch content from nordicposters.se';

    /** @var \simplehtmldom\HtmlDocument $html */
    public function collectData(): void {
		$maxItems = 200;
		$itemsFetched = 0;
		$offset = 0;
		$offsetStep = 23;
		$lastOffset = 299;
		$seenUids = [];

		// Loop through paginated results (each page contains ~23 items)
		while ($itemsFetched < $maxItems && $offset <= $lastOffset) {
			try {
				$html = $this->fetchHtmlWithRetries(
					($offset === 0) ? self::URI : self::URI . '&page=' . $offset,
					[
						CURLOPT_TIMEOUT => 15,
						CURLOPT_CONNECTTIMEOUT => 10,
						CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36'
					]
				);

				if (!$html) {
					throw new \Exception('Could not fetch content from nordicposters.se');
				}
			} catch (\Exception $e) {
				$this->pushError($e->getMessage());
    			return;
			}
			
			if (empty($html)) {
				$this->pushError(self::ERR_EMPTY_HTML, true);
			}			

			if ($offset === 0) {
				$specialItem = $this->parseSpecialPoster($html);

				if ($specialItem && !isset($seenUids[$specialItem['uid']])) {
					$this->items[] = $specialItem;
					$seenUids[$specialItem['uid']] = true;
					$itemsFetched++;
				}
			}

			$entries = $html->find('div.cart-table');
			
			if (!$entries) {
    			error_log('No entries found on page ' . $offset . '. Assuming end of results.');
				break;
			}

			foreach ($entries as $entry) {
				if ($itemsFetched >= $maxItems) break;

				$item = $this->parsePoster($entry);

				if ($item && !isset($seenUids[$item['uid']])) {
					$this->items[] = $item;
					$seenUids[$item['uid']] = true;
					$itemsFetched++;
				}
			}

			$offset += $offsetStep;
			usleep(200000);
		}
	}

	/**
	 * Parses a single standard poster entry.
	 *
	 * @param \simplehtmldom\HtmlElement $entry
	 * @return array|null
	*/
	private function parsePoster($entry): ?array {
		$a = $entry->find('div.item-image a', 0);
		
		if (!$a) return null;

		$img = $a->find('img', 0);

		$titleDiv = $entry->find('div.name', 0);
		$descDivs = $entry->find('div.descr');
		$priceDiv = $entry->find('div.price', 0);

		$title = trim($titleDiv->plaintext ?? '');
		$uri = urljoin(self::URI, $a->href ?? '');
		$imgUrl = urljoin(self::URI, $img->src ?? '');
		$imgAlt = htmlspecialchars($img->alt ?? '');

		$description = trim(
			($descDivs[0]->plaintext ?? '') . "\n" . ($descDivs[1]->plaintext ?? '')
		);

		$price = trim($priceDiv->plaintext ?? '');

		return [
			'title' => $title,
			'uri' => $uri,
			'uid' => $img->src ? hash('sha256', basename($img->src)) : md5($title),
			'content' => '<img src="' . $imgUrl . '" alt="' . $imgAlt . '"><p>' . nl2br(htmlspecialchars($description)) . '</p><p><strong>Pris:</strong> ' . htmlspecialchars($price) . '</p>',
			'timestamp' => time(),
			'author' => 'NordicPosters',
		];
	}


	/**
	 * Parses the the special poster-entry on the first page.
	 *
	 * @param \simplehtmldom\HtmlElement $entry
	 * @return array|null
	 */	
	private function parseSpecialPoster($html): ?array {
		$specialDiv = $html->find('div.inbigposter', 0);
		
		if (!$specialDiv) {
			$this->pushError('Specialposter not found');
			return null;
		}

		$img = $specialDiv->find('img.bigposter', 0);
		$title = trim($specialDiv->find('h1[itemprop=name]', 0)->plaintext ?? '');
		$subtitle = trim($specialDiv->find('h3 em', 0)->plaintext ?? '');
		$description = trim($specialDiv->find('div.inbigbottom', 0)->plaintext ?? '');
		$price = trim($specialDiv->find('div.inprice', 0)->plaintext ?? '');

		$content = '<img src="' . urljoin(self::URI, $img->src) . '" alt="' . htmlspecialchars($img->alt ?? '') . '">';
		$content .= '<h1>' . htmlspecialchars($title) . '</h1>';

		if ($subtitle) {
			$content .= '<h3><em>' . htmlspecialchars($subtitle) . '</em></h3>';
		}

		$content .= '<p><strong>Pris:</strong> ' . nl2br(htmlspecialchars($price)) . '</p>';
		$content .= '<p>' . nl2br(htmlspecialchars($description)) . '</p>';

		return [
			'title' => $title,
			'uri' => self::URI,
			'uid' => $img->src ? hash('sha256', basename($img->src)) : md5($title),
			'content' => $content,
			'timestamp' => time(),
			'author' => 'NordicPosters',
		];
	}

    /**
     * @param string $url
     * @param array $opts
     * @param int $retries
     * @param int $delay
     * @return \simplehtmldom\HtmlDocument
     */
	private function fetchHtmlWithRetries(string $url, array $opts = [], int $retries = 3, int $delay = 1) {
		for ($i = 0; $i < $retries; $i++) {
			try {
				$html = getSimpleHTMLDOM($url, [], $opts);
				if ($html) {
					return $html;
				} 
			} catch (\Exception $e) {
				error_log("Try " . ($i + 1) . " of $retries failed for $url: " . $e->getMessage());
			}
			sleep($delay);
		}
		throw new \Exception("Could not fetch $url after $retries retries.");
	}

	private function pushError(string $message, bool $serverError = false): void {
		error_log($message);
		if ($serverError) {
            throwServerException($message);
		}
	}

	public function getIcon(): string {
		return 'https://www.nordicposters.se/favicon.ico';
	}	
}
