<?php

namespace App\Http\Traits;

use App\Enums\Permission;
use App\Http\Inputs\DeliveryInput;
use App\Http\Requests\Tenant\Back\Json\DeliveryRequest;
use App\Http\Services\Tenant\Back\Json\DeliveryService;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

trait DeliveryTrackingTrait
{
    /**
     * Parse HTML and extract tables and definition lists.
     */
    private function parseHtmlData(string $html, ?string $url = null): array
    {
        if (empty($html)) {
            return [];
        }

        // --- Encoding Detection & Conversion ---
        // Sagawa and other JP sites often use Windows-31J / Shift-JIS
        if (preg_match('/charset=["\']?([-a-zA-Z0-9_]+)/i', $html, $m)) {
            $charset = strtoupper($m[1]);
            if ($charset !== 'UTF-8' && $charset !== 'UTF8') {
                $converted = @mb_convert_encoding($html, 'UTF-8', $charset);
                if ($converted !== false) {
                    $html = $converted;
                }
            }
        } elseif (! mb_check_encoding($html, 'UTF-8')) {
            // Fallback: try to detect if not UTF-8
            $detected = mb_detect_encoding($html, ['UTF-8', 'SJIS', 'EUC-JP', 'ASCII'], true);
            if ($detected && $detected !== 'UTF-8') {
                $html = mb_convert_encoding($html, 'UTF-8', $detected);
            }
        }

        // Suppress warnings for malformed HTML
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        // Load with hint
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        // --- Cleanup: Remove Script, Style, Head, Noscript to reduce noise ---
        $garbage = $xpath->query('//script|//style|//head|//noscript|//iframe|//svg');
        foreach ($garbage as $node) {
            $node->parentNode->removeChild($node);
        }

        $result = [];

        // 1. Parse Tables
        $tables = $xpath->query('//table');
        foreach ($tables as $index => $table) {
            $tableData = [];
            $headers = [];
            $theadRows = $xpath->query('.//thead/tr|.//th/ancestor::tr[1]', $table);
            if ($theadRows->length > 0) {
                foreach ($theadRows as $row) {
                    $cols = $xpath->query('.//th|.//td', $row);
                    $rowHeaders = [];
                    foreach ($cols as $col) {
                        $rowHeaders[] = preg_replace('/\s+/u', '', trim($col->textContent));
                    }
                    if (! empty($rowHeaders)) {
                        $headers = $rowHeaders;
                        break;
                    }
                }
            }

            $rows = $xpath->query('.//tr', $table);
            foreach ($rows as $row) {
                if ($row->parentNode->nodeName === 'thead') {
                    continue;
                }
                $cols = $xpath->query('.//td|.//th', $row);
                $rowData = [];
                foreach ($cols as $col) {
                    $rowData[] = trim($col->textContent);
                }
                if (! empty($headers) && count($rowData) === count($headers)) {
                    $tableData[] = array_combine($headers, $rowData);
                } elseif (! empty($rowData)) {
                    $tableData[] = $rowData;
                }
            }
            if (! empty($tableData)) {
                $result["table_{$index}"] = $tableData;
            }
        }

        // 2. Parse Definition Lists (dl) - Japan Post
        $dls = $xpath->query('//dl');
        $dlData = [];
        foreach ($dls as $index => $dl) {
            $items = [];
            $children = $xpath->query('./dt|./dd', $dl);
            foreach ($children as $child) {
                $items[] = ['type' => $child->nodeName, 'text' => trim($child->textContent)];
            }
            if (! empty($items)) {
                $dlData[] = $items;
            }
        }
        if (! empty($dlData)) {
            $result['definition_lists'] = $dlData;
        }

        // 3. Parse Lists (ol, ul) - Yamato
        $lists = $xpath->query('//ol|//ul');
        $listData = [];
        foreach ($lists as $index => $list) {
            // Skip common navigation lists
            $className = $list->getAttribute('class');
            if (preg_match('/nav|menu|category|lang|footer/i', $className)) {
                continue;
            }

            $items = [];
            $lis = $xpath->query('./li', $list);
            foreach ($lis as $li) {
                $subParts = [];
                // Look for common patterns in tracked history items
                $parts = $xpath->query('.//*[contains(@class, "date") or contains(@class, "item") or contains(@class, "name") or contains(@class, "state") or contains(@class, "status") or contains(@class, "note") or contains(@class, "summary")]', $li);
                foreach ($parts as $p) {
                    $pClass = explode(' ', trim($p->getAttribute('class')))[0];
                    $subParts[$pClass] = trim($p->textContent);
                }

                $items[] = [
                    'text' => preg_replace('/\s+/', ' ', trim($li->textContent)),
                    'parts' => $subParts,
                ];
            }
            if (! empty($items)) {
                $listData[] = $items;
            }
        }
        if (! empty($listData)) {
            $result['lists'] = $listData;
        }

        // 4. Parse Significant Text Blocks
        $textBlocks = [];
        $selectors = [
            '//h1|//h2|//h3|//h4|//h5',
            "//*[contains(@class, 'status') or contains(@class, 'state') or contains(@class, 'summary') or contains(@class, 'title') or contains(@class, 'invoice') or contains(@class, 'deli') or contains(@class, 'txt')]",
            '//strong',
        ];

        foreach ($selectors as $selector) {
            $nodes = $xpath->query($selector);
            foreach ($nodes as $node) {
                $text = trim($node->textContent);
                // Only capture if it's not too long and actually contains text
                if (strlen($text) > 0 && strlen($text) < 1000) {
                    $className = $node->getAttribute('class') ?: $node->nodeName;
                    $textBlocks[] = [
                        'context' => $className,
                        'text' => preg_replace('/\s+/', ' ', $text),
                    ];
                }
            }
        }

        $uniqueBlocks = [];
        $seen = [];
        foreach ($textBlocks as $block) {
            if (! isset($seen[$block['text']])) {
                $uniqueBlocks[] = $block;
                $seen[$block['text']] = true;
            }
        }
        if (! empty($uniqueBlocks)) {
            $result['text_blocks'] = $uniqueBlocks;
        }

        // 5. tracking_summary identification
        $summary = [
            'current_status' => null,
            'is_delivered' => false,
            'tracking_code' => null,
            'service_name' => null,
            'history' => [],
            'delivery_details' => [],
            'error' => null,
        ];

        // Check for common error messages (e.g. "入力エラー", "該当するデータがありません", or congestion)
        if (preg_match('/混み合っており|繋がりにくく/u', $html)) {
            $summary['error'] = '佐川急便のサイトが混み合っています。しばらく時間をおいてから再度お試しください。';
        } else {
            foreach ($uniqueBlocks as $block) {
                if (preg_match('/入力エラー|該当するデータはありません|番号を確認/u', $block['text'])) {
                    $summary['error'] = $block['text'];
                }
            }
        }

        // Identify Status: Priority to table-based status (Sagawa)
        foreach ($result as $key => $table) {
            if (str_starts_with($key, 'table_') && is_array($table) && ! empty($table)) {
                foreach ($table as $row) {
                    if (is_array($row)) {
                        // Sagawa: cell keyed by "配達状況"
                        if (isset($row['配達状況'])) {
                            $val = trim($row['配達状況']);
                            if (! preg_match('/最新荷物状況|荷物状況|状況/u', $val)) {
                                $summary['current_status'] = $val;
                                break 2;
                            }
                        }
                        // Generic: Look for keys containing "状況" or "状態"
                        foreach ($row as $k => $v) {
                            if (preg_match('/状況|状態/u', $k) && ! str_contains($k, '履歴')) {
                                $val = trim($v);
                                if (! empty($val) && ! preg_match('/最新荷物状況|荷物状況|配達状況|配送状況|リンク|メニュー|FAQ|ホーム|ヘルプ|選択/u', $val)) {
                                    $summary['current_status'] = $val;
                                    break 3;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Identify Status from text blocks (Yamato/JP/Sagawa fallback)
        // Prioritize context containing "state" (Sagawa uses .state) or specifics for JP/Yamato
        if (! $summary['current_status']) {
            foreach ($uniqueBlocks as $block) {
                $ctx = strtolower($block['context']);
                // JP: deliTxtS, txtstatus | Yamato: state-title | Sagawa: .state
                if (preg_match('/state|status-title|txtstatus|delitxts/i', $ctx)) {
                    $val = trim($block['text']);
                    if (! preg_match('/最新荷物状況|荷物状況|配達状況|配送状況|配送完了/u', $val)) {
                        $summary['current_status'] = $val;
                        break;
                    }
                }
            }
        }

        if (! $summary['current_status']) {
            foreach ($uniqueBlocks as $block) {
                $ctx = strtolower($block['context']);
                if (str_contains($ctx, 'status') || str_contains($ctx, 'state') || str_contains($ctx, 'deli')) {
                    // Avoid headers and non-status noise
                    if (! preg_match('/配達状況|配送状況|最新の状況|お荷物データ|関連リンク|メニュー|選択|お問い合わせ|ヘルプ|よくある/u', $block['text'])) {
                        $summary['current_status'] = $block['text'];
                        break;
                    }
                }
            }
        }

        // Identify Tracking Code & Service Name
        foreach ($uniqueBlocks as $block) {
            // Service Name Search (e.g. 商品名：宅急便)
            if (preg_match('/商品名[:：]\s*(.+)/u', $block['text'], $m)) {
                $summary['service_name'] = trim($m[1]);
            }

            // Tracking Code and Parenthesized Service (e.g. 1234-5678-1234 (レターパック))
            if (preg_match('/(\d{4}[-\s]?\d{4}[-\s]?\d{4})|(\d{10,})/', $block['text'], $matches)) {
                $cleaned = trim(str_replace(['-', ' ', "\n", "\r", '：', ':', '　'], '', $matches[0]));
                if (strlen($cleaned) >= 10 && ! str_contains($cleaned, '年')) {
                    $summary['tracking_code'] = $cleaned;

                    if (preg_match('/\(+(.+?)\)+/', $block['text'], $m)) {
                        $summary['service_name'] = $summary['service_name'] ?: trim($m[1]);
                    }
                    break;
                }
            }
        }

        // Broad fallback for Service Name (if still null)
        if (! $summary['service_name']) {
            foreach ($uniqueBlocks as $block) {
                if (preg_match('/宅急便|レターパック|ゆうパック|ゆうパケット|クリックポスト|佐川急便|飛脚/u', $block['text'], $m)) {
                    $summary['service_name'] = $m[0];
                    break;
                }
            }
        }

        // History Mapping: Priority to tables (Sagawa has history in tables)
        if (empty($summary['history'])) {
            foreach ($result as $key => $table) {
                if (str_starts_with($key, 'table_') && is_array($table) && count($table) >= 1) {
                    $firstRow = $table[0];
                    // Detection for History Tables
                    // Require specific columns to differentiate from summary tables
                    $hasStatus = isset($firstRow['荷物状況']) || isset($firstRow['状態']) || isset($firstRow['詳細項目']) || isset($firstRow['配送ステータス']);
                    $hasTime = isset($firstRow['日時']) || isset($firstRow['時刻']) || isset($firstRow['時間']);
                    $hasLocation = isset($firstRow['担当営業所']) || isset($firstRow['担当店名']) || isset($firstRow['場所']) || isset($firstRow['営業所']);

                    // JP: 状態, 日時, 取扱局 | Yamato: 荷物状況, 日付, 時刻, 担当店名 | Sagawa: 荷物状況, 日時, 担当営業所
                    if ($hasStatus || ($firstRow['日付'] ?? false) && ($hasTime || $hasLocation)) {
                        foreach ($table as $row) {
                            // Skip header row
                            $rowValues = implode('', array_values($row));
                            // STRICTER CHECK: matches "Date/Time" or "Status" or "Location" specific directly to history.
                            // Removed generic "日付" to avoid summary tables (Yamato Table 2).
                            // Added "時刻" (Time) and "担当" (Person/Branch) as strong signals.
                            if (preg_match('/荷物状況|担当営業所|日時|実日時|担当局|詳細内容|配送状況|詳細状況|時刻|時間|担当店名/u', $rowValues)) {
                                if (count($table) > 1) {
                                    continue;
                                }
                            }

                            $historyItem = [
                                'date' => trim(($row['日付'] ?? $row['日時'] ?? '').(isset($row['時間']) ? ' '.$row['時間'] : '').(isset($row['時刻']) ? ' '.$row['時刻'] : '')),
                                'status' => trim($row['荷物状況'] ?? $row['状況'] ?? $row['詳細項目'] ?? $row['配送ステータス'] ?? $row['詳細内容'] ?? ''),
                                'location' => trim($row['担当営業所'] ?? $row['営業所'] ?? $row['場所'] ?? $row['担当局'] ?? $row['担当支店'] ?? $row['担当店名'] ?? ''),
                            ];

                            // Fallback for missing date/status if indexed row - Only if we are SURE it's history
                            // Yamato summary table (Table 2) causes false positives here if we are not careful.
                            // Better to skip indexed rows if they don't look like history.
                            if (empty($historyItem['date']) && isset($row[1]) && preg_match('/\d{2}\/\d{2}/', $row[1])) {
                                // $historyItem['date'] = $row[1]; // Disabled to prevent false positives from summary tables
                            }
                            if (empty($historyItem['status']) && isset($row[2])) {
                                $historyItem['status'] = $row[2];
                            }

                            // Clean status from noise (e.g. "↓集荷" -> "集荷")
                            if ($historyItem['status']) {
                                $historyItem['status'] = preg_replace('/^[↓⇒→>]\s*/u', '', $historyItem['status']);
                            }

                            if ($historyItem['status'] && ! preg_match('/履歴|メニュー|リンク|荷物状況/u', $historyItem['status'])) {
                                $summary['history'][] = $historyItem;
                            }
                        }
                        if (! empty($summary['history'])) {
                            break;
                        }
                    }
                }
            }
        }

        // Default Service Name for Sagawa if still unknown
        if (! $summary['service_name'] && str_contains($url, 'sagawa-exp.co.jp')) {
            $summary['service_name'] = '佐川急便';
        }

        // History from lists (Yamato)
        if (empty($summary['history']) && ! empty($listData)) {
            foreach ($listData as $list) {
                $isHistory = false;
                foreach ($list as $li) {
                    if (isset($li['parts']['date']) || preg_match('/\d{1,2}月\d{1,2}日/', $li['text'])) {
                        $isHistory = true;
                        break;
                    }
                }
                if ($isHistory) {
                    foreach ($list as $li) {
                        $item = [
                            'date' => $li['parts']['date'] ?? null,
                            'status' => $li['parts']['item'] ?? $li['parts']['state'] ?? $li['parts']['status'] ?? null,
                            'location' => $li['parts']['name'] ?? null,
                        ];
                        if (! $item['date'] && preg_match('/(\d{1,2}月\d{1,2}日\s*\d{2}:\d{2})/', $li['text'], $m)) {
                            $item['date'] = $m[1];
                        }
                        if ($item['date'] || $item['status']) {
                            $summary['history'][] = $item;
                        }
                    }
                    if (! empty($summary['history'])) {
                        break;
                    }
                }
            }
        }

        // History from DL (JP Post)
        if (empty($summary['history']) && ! empty($dlData)) {
            foreach ($dlData as $list) {
                $historyItem = ['date' => null, 'status' => null, 'location' => null];
                foreach ($list as $entry) {
                    if (preg_match('/\d{4}年|\\d{2}\\/\\d{2}/', $entry['text'])) {
                        $historyItem['date'] = $entry['text'];
                    } elseif ($entry['type'] === 'dt') {
                        $historyItem['status'] = $entry['text'];
                    }
                }
                if ($historyItem['date'] || $historyItem['status']) {
                    $summary['history'][] = $historyItem;
                }
            }
        }

        // Fallback: If status is still null, OR if it matches the first (oldest) history item,
        // try to find the LATEST history item (bottom of list for Sagawa/Yamato).
        $latestHistoryStatus = null;
        if (! empty($summary['history'])) {
            $lastIndex = count($summary['history']) - 1;
            $latestHistoryStatus = $summary['history'][$lastIndex]['status'] ?? null;
        }

        if ($latestHistoryStatus) {
            // If current_status is empty, or if it matches the oldest item (first row of chronological table),
            // update it to the latest item.
            $oldestStatus = $summary['history'][0]['status'] ?? null;

            // Normalize statuses for comparison (remove "↓", "⇒", "▶", and whitespace)
            $normCurrent = preg_replace('/[↓⇒▶\s　]/u', '', (string) ($summary['current_status'] ?? ''));
            $normOldest = preg_replace('/[↓⇒▶\s　]/u', '', (string) ($oldestStatus ?? ''));

            if (! $summary['current_status'] || ($oldestStatus && $normCurrent === $normOldest && count($summary['history']) > 1)) {
                $summary['current_status'] = $latestHistoryStatus;
            }
        }

        // --- Determine Completion ---
        if ($summary['current_status']) {
            $summary['is_delivered'] = (bool) preg_match('/完了|お届け済|お届け済み|投函|渡し済|配送済/u', $summary['current_status']);
        }

        $result['tracking_summary'] = $summary;

        return $result;
    }

    /**
     * JSF Handshake for Sagawa Express
     * Performs an initial GET to extract jsf_tree_64 and jsf_state_64
     */
    private function handleJsfHandshake(string $url, array $options): array
    {
        try {
            // Handshake also needs full browser headers (Brave 144) for consistency
            $headers = [
                'Host' => 'k2k.sagawa-exp.co.jp',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.6',
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36',
                'sec-ch-ua' => '"Not(A:Brand";v="8", "Chromium";v="144", "Brave";v="144"',
                'sec-ch-ua-mobile' => '?0',
                'sec-ch-ua-platform' => '"Windows"',
                'sec-fetch-dest' => 'document',
                'sec-fetch-mode' => 'navigate',
                'sec-fetch-site' => 'none', // Handshake is usually first visit
                'sec-fetch-user' => '?1',
                'sec-gpc' => '1',
                'Upgrade-Insecure-Requests' => '1',
                'Proxy-Connection' => 'keep-alive',
                'Priority' => 'u=0, i',
            ];

            $response = Http::withOptions($options)->withHeaders($headers)->get($url);

            $html = $response->body();

            if (str_contains($url, 'sagawa-exp.co.jp')) {
                \Log::debug('Sagawa Handshake Response', [
                    'status' => $response->status(),
                    'is_congested' => (str_contains($html, '混み合って') || str_contains($html, 'アクセスが集中')),
                    'html_snippet' => substr($html, 0, 2000),
                ]);
            }

            $jsfParams = [];

            // Extract ALL hidden fields (stateful keys like jsf_tree_64, jsf_state_64, etc.)
            if (preg_match_all('/<input[^>]+type=["\']hidden["\'][^>]+>/i', $html, $matches)) {
                foreach ($matches[0] as $input) {
                    if (preg_match('/name=["\']([^"\\\']+)["\']/', $input, $nameMatch)) {
                        $val = preg_match('/value=["\']([^"\\\']*)["\']/', $input, $valueMatch) ? $valueMatch[1] : '';
                        $jsfParams[$nameMatch[1]] = $val;
                    }
                }
            }

            if (str_contains($url, 'sagawa-exp.co.jp')) {
                \Log::debug('Sagawa Captured JSF Params', ['params' => $jsfParams]);
            }

            $cookies = []; // Initialize cookies array
            // Capture ALL cookies from the response header to preserve multiple JSESSIONIDs
            $cookieHeader = $response->header('Set-Cookie');
            if ($cookieHeader) {
                // If it's an array of headers
                $cookieHeaders = is_array($cookieHeader) ? $cookieHeader : [$cookieHeader];
                foreach ($cookieHeaders as $header) {
                    $parts = explode(';', $header);
                    $cookiePair = explode('=', $parts[0], 2);
                    if (count($cookiePair) === 2) {
                        $cookies[trim($cookiePair[0])] = trim($cookiePair[1]);
                    }
                }
            } else {
                // Fallback to standard helper
                foreach ($response->cookies() as $cookie) {
                    $cookies[$cookie->getName()] = $cookie->getValue();
                }
            }

            return [
                'params' => $jsfParams,
                'cookies' => $cookies,
            ];
        } catch (\Exception $e) {
            return ['params' => [], 'cookies' => []];
        }
    }

    /**
     * Execute Tracking Request (Reusable)
     *
     * @return array Result with 'raw' body, 'parsed' data, or 'error' message
     */
    protected function executeTrackingRequest(string $url, string $method, array $payload = [], ?string $requestKey = null): array
    {
        $method = strtolower($method) ?: 'get';

        // 3) HTTPクライアント設定
        $options = [
            'timeout' => 30,
            'connect_timeout' => 10,
            'verify' => false,
        ];

        // 追記: Tracking sites usually expect Form data, not JSON
        $client = Http::withOptions($options);

        if ($requestKey) {
            $client = $client->withHeaders(['X-API-Key' => $requestKey]);
        }

        // --- JSF Handshake for Sagawa ---
        if (str_contains($url, 'sagawa-exp.co.jp') && $method === 'post') {
            $handshake = $this->handleJsfHandshake($url, $options);
            if (! empty($handshake['params'])) {
                $payload = array_merge($handshake['params'], $payload);
                if (isset($payload['main:no1'])) {
                    if (! isset($payload['main:toiStart'])) {
                        // Sagawa expects Windows-31J (Shift-JIS) for Japanese text in the payload
                        $val = 'お問い合わせ開始';
                        $payload['main:toiStart'] = @mb_convert_encoding($val, 'SJIS-win', 'UTF-8') ?: $val;
                    }

                    if (! isset($payload['main:_link_hidden_'])) {
                        $payload['main:_link_hidden_'] = '';
                    }

                    // Sync with browser data: main_SUBMIT and correlation are required
                    if (! isset($payload['main_SUBMIT'])) {
                        $payload['main_SUBMIT'] = '1';
                    }
                    if (! isset($payload['main:correlation'])) {
                        $payload['main:correlation'] = '1';
                    }

                    // Add empty placeholders for multiple tracking numbers as seen in browser entries
                    for ($i = 2; $i <= 10; $i++) {
                        if (! isset($payload["main:no{$i}"])) {
                            $payload["main:no{$i}"] = '';
                        }
                    }

                    // Bot detection: remove unintended fields if present
                    if (isset($payload['main:SUBMIT'])) {
                        unset($payload['main:SUBMIT']);
                    }
                }
            }
            if (! empty($handshake['cookies'])) {
                $client = $client->withCookies($handshake['cookies'], parse_url($url, PHP_URL_HOST));
            }
            // Browser-identical headers (Brave 144) to bypass "Congested" block
            $headers = [
                'Referer' => $url,
                'Host' => 'k2k.sagawa-exp.co.jp',
                'Origin' => 'https://k2k.sagawa-exp.co.jp',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.6',
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
                'Cache-Control' => 'max-age=0',
                'Upgrade-Insecure-Requests' => '1',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36',
                'sec-ch-ua' => '"Not(A:Brand";v="8", "Chromium";v="144", "Brave";v="144"',
                'sec-ch-ua-mobile' => '?0',
                'sec-ch-ua-platform' => '"Windows"',
                'sec-fetch-dest' => 'document',
                'sec-fetch-mode' => 'navigate',
                'sec-fetch-site' => 'same-origin',
                'sec-fetch-user' => '?1',
                'sec-gpc' => '1',
                'Proxy-Connection' => 'keep-alive',
                'priority' => 'u=0, i',
            ];
            $client = $client->withHeaders($headers);

            // Ensure tracking number is string for Sagawa
            if (isset($payload['main:no1'])) {
                $payload['main:no1'] = (string) $payload['main:no1'];
            }

            if (str_contains($url, 'sagawa-exp.co.jp')) {
                \Log::debug('Sagawa Final Request Data', ['payload' => $payload, 'headers' => $headers, 'cookies' => $handshake['cookies'] ?? []]);
                usleep(1500000); // 1.5s delay for human-mimicry
            }
        }

        // 4) リクエスト送信
        try {
            if (in_array($method, ['get', 'delete', 'head', 'options'], true)) {
                $response = $client->{$method}($url, $payload);
            } else {
                // POST/PUT/PATCHなどはフォーム形式で送信
                $response = $client->asForm()->{$method}($url, $payload);
            }
        } catch (\Exception $e) {
            // Detect congestion errors
            if (str_contains($e->getMessage(), 'Connection refused') || str_contains($e->getMessage(), 'timed out')) {
                return ['error' => '現在、サービスが混み合っているか、一時的に利用できません。しばらくしてから再度お試しください。'];
            }

            return ['error' => $e->getMessage()];
        }

        // 5) レスポンス処理
        // JSONとして解析できるか試す
        $json = $response->json();
        if ($json !== null) {
            return ['json' => $json];
        }

        // JSONでなければHTML(またはText)として扱い、パースを試みる
        $body = $response->body();

        if (str_contains($url, 'sagawa-exp.co.jp')) {
            \Log::info('Sagawa Connection Response Body', ['body' => $body]);
        }

        $parsed = $this->parseHtmlData($body, $url);

        if (! empty($parsed)) {
            return [
                'raw' => $body,
                'parsed' => $parsed,
            ];
        }

        return ['raw' => $body];
    }

    /**
     * Test Delivery Connection
     */
    public function testDeliveryConnection(DeliveryRequest $requests, string $tenant_name)
    {
        // 1) 権限チェック
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new \Exception('権限がありません。'));
        }

        // 2) リクエストからパラメータ取得
        $url = $requests->api;
        $method = strtolower($requests->method) ?? 'get';
        $payload = $requests->param ?? [];
        $requestKey = $requests->request_key;

        if (empty($url)) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, ['message' => 'API URL is required']);
        }

        $allowedMethods = ['get', 'post', 'put', 'delete', 'patch', 'head', 'options'];
        if (! in_array($method, $allowedMethods, true)) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, ['message' => 'Invalid HTTP method']);
        }

        $result = $this->executeTrackingRequest($url, $method, $payload, $requestKey);

        if (isset($result['error'])) {
            return $this->error_send(Response::HTTP_SERVICE_UNAVAILABLE, $result['error']);
        }

        if (isset($result['json'])) {
            return $this->send_api(Response::HTTP_OK, $result['json']);
        }

        if (isset($result['parsed'])) {
            return $this->send_api(Response::HTTP_OK, [
                'raw' => $result['raw'],
                'parsed' => $result['parsed'],
            ]);
        }

        return $this->send_api(Response::HTTP_OK, $result['raw']);
    }

    /**
     * Test Delivery API (Specific Record)
     */
    public function testDeliveryApi(DeliveryRequest $requests, string $tenant_name, int $id)
    {
        // 1) 権限チェック
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new \Exception('権限がありません。'));
        }

        // 2) 配達レコード取得
        $input = DeliveryInput::fromRequest($requests);
        $deliveryService = app(DeliveryService::class);
        $delivery = $deliveryService->show($input, $tenant_name, $id);

        if (! $delivery) {
            return $this->error_send(Response::HTTP_NOT_FOUND, ['message' => '指定された配達サービスが見つかりません。']);
        }

        $url = $delivery->api;
        $payload = $delivery->param ?? [];
        $method = strtolower($delivery->method ?? 'get');
        $allowedMethods = ['get', 'post', 'put', 'delete', 'patch', 'head', 'options'];

        if (! in_array($method, $allowedMethods, true)) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, ['message' => 'Invalid HTTP method']);
        }

        // 3) HTTPクライアント設定
        $options = [
            'timeout' => 30,
            'connect_timeout' => 10,
            'verify' => \App::environment('local') ? false : true,
        ];

        // 追記: Tracking sites usually expect Form data, not JSON
        $client = Http::withOptions($options);

        if ($delivery->request_key) {
            $client = $client->withHeaders(['X-API-Key' => $delivery->request_key]);
        }

        // --- JSF Handshake for Sagawa ---
        if (str_contains($url, 'sagawa-exp.co.jp') && $method === 'post') {
            $handshake = $this->handleJsfHandshake($url, $options);
            if (! empty($handshake['params'])) {
                $payload = array_merge($handshake['params'], $payload);
                // Sagawa usually needs the submit button name and form submit flag
                if (isset($payload['main:no1'])) {
                    if (! isset($payload['main:toiStart'])) {
                        // Sagawa expects Windows-31J (Shift-JIS) for Japanese text in the payload
                        $val = 'お問い合わせ開始';
                        $payload['main:toiStart'] = @mb_convert_encoding($val, 'SJIS-win', 'UTF-8') ?: $val;
                    }

                    if (! isset($payload['main:_link_hidden_'])) {
                        $payload['main:_link_hidden_'] = '';
                    }

                    // Sync with browser data: main_SUBMIT and correlation are required
                    if (! isset($payload['main_SUBMIT'])) {
                        $payload['main_SUBMIT'] = '1';
                    }
                    if (! isset($payload['main:correlation'])) {
                        $payload['main:correlation'] = '1';
                    }

                    // Add empty placeholders for multiple tracking numbers as seen in browser entries
                    for ($i = 2; $i <= 10; $i++) {
                        if (! isset($payload["main:no{$i}"])) {
                            $payload["main:no{$i}"] = '';
                        }
                    }

                    // Bot detection: remove unintended fields if present
                    if (isset($payload['main:SUBMIT'])) {
                        unset($payload['main:SUBMIT']);
                    }
                }
            }
            if (! empty($handshake['cookies'])) {
                $client = $client->withCookies($handshake['cookies'], parse_url($url, PHP_URL_HOST));
            }
            // Browser-identical headers (Brave 144) to bypass "Congested" block
            $headers = [
                'Referer' => $url,
                'Host' => 'k2k.sagawa-exp.co.jp',
                'Origin' => 'https://k2k.sagawa-exp.co.jp',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.6',
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
                'Cache-Control' => 'max-age=0',
                'Upgrade-Insecure-Requests' => '1',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36',
                'sec-ch-ua' => '"Not(A:Brand";v="8", "Chromium";v="144", "Brave";v="144"',
                'sec-ch-ua-mobile' => '?0',
                'sec-ch-ua-platform' => '"Windows"',
                'sec-fetch-dest' => 'document',
                'sec-fetch-mode' => 'navigate',
                'sec-fetch-site' => 'same-origin',
                'sec-fetch-user' => '?1',
                'sec-gpc' => '1',
                'Proxy-Connection' => 'keep-alive',
                'priority' => 'u=0, i',
            ];
            $client = $client->withHeaders($headers);

            // Ensure tracking number is string for Sagawa
            if (isset($payload['main:no1'])) {
                $payload['main:no1'] = (string) $payload['main:no1'];
            }

            if (str_contains($url, 'sagawa-exp.co.jp')) {
                \Log::debug('Sagawa Final Request Data', ['payload' => $payload, 'headers' => $headers, 'cookies' => $handshake['cookies'] ?? []]);
                usleep(1500000); // 1.5s delay for human-mimicry
            }
        }

        // 4) リクエスト送信
        try {
            if (in_array($method, ['get', 'delete', 'head', 'options'], true)) {
                $response = $client->{$method}($url, $payload);
            } else {
                // POST/PUT/PATCHなどはフォーム形式で送信
                $response = $client->asForm()->{$method}($url, $payload);
            }
        } catch (\Exception $e) {
            // Detect congestion errors
            if (str_contains($e->getMessage(), 'Connection refused') || str_contains($e->getMessage(), 'timed out')) {
                return $this->error_send(Response::HTTP_SERVICE_UNAVAILABLE, '現在、サービスが混み合っているか、一時的に利用できません。しばらくしてから再度お試しください。');
            }

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $e->getMessage());
        }

        // 5) レスポンス処理
        // JSONとして解析できるか試す
        $json = $response->json();
        if ($json !== null) {
            return $this->send_api(Response::HTTP_OK, $json);
        }

        // JSONでなければHTML(またはText)として扱い、パースを試みる
        $body = $response->body();

        if (str_contains($url, 'sagawa-exp.co.jp')) {
            \Log::info('Sagawa Response Body', ['body' => $body]);
        }

        $parsed = $this->parseHtmlData($body, $url);

        if (! empty($parsed)) {
            return $this->send_api(Response::HTTP_OK, [
                'raw' => $body,
                'parsed' => $parsed,
            ]);
        }

        return $this->send_api(Response::HTTP_OK, $body);
    }
}
