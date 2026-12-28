<?php
/**
 * Dịch vụ Chatbot AI tư vấn LaptopStore (hỗ trợ Google Gemini API và OpenAI API).
 */

require_once __DIR__ . '/ai_config.php';

/**
 * Chuẩn hóa chuỗi về chữ thường không dấu để đối chiếu từ khóa tìm kiếm tiếng Việt.
 */
function ai_normalize_text($text)
{
    $text = mb_strtolower((string)$text, 'UTF-8');
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
        'đ'=>'d',
    ];
    return strtr($text, $map);
}

/**
 * Trả về cấu hình provider đang được kích hoạt hoặc thông báo nếu chưa có API key.
 */
function ai_resolve_provider_config()
{
    $providerPref = strtolower(trim((string)AI_PROVIDER));
    $geminiKey = trim((string)AI_GEMINI_API_KEY);
    $openaiKey = trim((string)AI_OPENAI_API_KEY);

    if ($providerPref === 'gemini') {
        if ($geminiKey === '') {
            return ['ok' => false, 'code' => 'NOT_CONFIGURED', 'error' => 'Chưa cấu hình Gemini API Key trong includes/ai_config.php.'];
        }
        return ['ok' => true, 'provider' => 'gemini', 'api_key' => $geminiKey, 'model' => (string)AI_GEMINI_MODEL];
    }

    if ($providerPref === 'openai') {
        if ($openaiKey === '') {
            return ['ok' => false, 'code' => 'NOT_CONFIGURED', 'error' => 'Chưa cấu hình OpenAI API Key trong includes/ai_config.php.'];
        }
        return ['ok' => true, 'provider' => 'openai', 'api_key' => $openaiKey, 'model' => (string)AI_OPENAI_MODEL];
    }

    if ($geminiKey !== '') {
        return ['ok' => true, 'provider' => 'gemini', 'api_key' => $geminiKey, 'model' => (string)AI_GEMINI_MODEL];
    }
    if ($openaiKey !== '') {
        return ['ok' => true, 'provider' => 'openai', 'api_key' => $openaiKey, 'model' => (string)AI_OPENAI_MODEL];
    }

    return [
        'ok' => false,
        'code' => 'NOT_CONFIGURED',
        'error' => 'Chatbot AI chưa được cấu hình API Key (Gemini hoặc OpenAI). Vui lòng điền khóa API vào file includes/ai_config.php để kích hoạt.',
    ];
}

/**
 * Phân tích khoảng ngân sách từ câu hỏi tiếng Việt (VD: "dưới 20 triệu", "15-25tr", "tầm 30 triệu").
 */
function ai_extract_budget_range($normalizedText)
{
    $minPrice = null;
    $maxPrice = null;

    if (preg_match('/(?:tu|khoang)?\s*(\d+(?:[.,]\d+)?)\s*(?:trieu|tr)?\s*(?:-|den|toi)\s*(\d+(?:[.,]\d+)?)\s*(?:trieu|tr)\b/', $normalizedText, $m)) {
        $a = (float)str_replace(',', '.', $m[1]) * 1000000;
        $b = (float)str_replace(',', '.', $m[2]) * 1000000;
        return [min($a, $b), max($a, $b)];
    }

    if (preg_match('/(?:duoi|toi da|khong qua|<=?)\s*(\d+(?:[.,]\d+)?)\s*(?:trieu|tr)\b/', $normalizedText, $m)) {
        $maxPrice = (float)str_replace(',', '.', $m[1]) * 1000000;
    } elseif (preg_match('/(?:tren|tu|>=?)\s*(\d+(?:[.,]\d+)?)\s*(?:trieu|tr)\b/', $normalizedText, $m)) {
        $minPrice = (float)str_replace(',', '.', $m[1]) * 1000000;
    } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:trieu|tr)\b/', $normalizedText, $m)) {
        $target = (float)str_replace(',', '.', $m[1]) * 1000000;
        $minPrice = max(0, $target - 5000000);
        $maxPrice = $target + 5000000;
    }

    return [$minPrice, $maxPrice];
}

/**
 * Truy vấn và xếp hạng các mẫu laptop phù hợp nhất với nhu cầu hiện tại để cung cấp ngữ cảnh cho AI.
 */
function ai_search_relevant_products($conn, $queryText, $limit = 12)
{
    if (!($conn instanceof mysqli)) {
        return [];
    }

    $sql = "SELECT p.id, p.name, p.price, p.old_price, p.brand, p.cpu, p.ram, p.storage, p.gpu, p.screen, p.os, p.weight, p.battery, p.warranty, p.stock, p.featured, p.photo, p.sumary,
                   gb.name AS brand_group, gu.name AS usage_group_name
            FROM tbl_product p
            LEFT JOIN tbl_group_product gb ON p.id_group = gb.id
            LEFT JOIN tbl_group_product gu ON p.usage_group = gu.id
            ORDER BY (p.stock > 0) DESC, p.featured DESC, p.id DESC
            LIMIT 60";
    $res = @mysqli_query($conn, $sql);
    if (!$res) {
        return [];
    }

    $normQuery = ai_normalize_text($queryText);
    [$minBudget, $maxBudget] = ai_extract_budget_range($normQuery);

    $rawTokens = preg_split('/[\s,.;:!?()\/\-]+/', $normQuery, -1, PREG_SPLIT_NO_EMPTY);
    $stopWords = [
        'toi','minh','em','anh','chi','shop','ban','co','muon','can','tim','mua','tu','van','cho','voi','la','gi','nao','khong','duoc',
        'laptop','may','tinh','xach','tay','gia','tam','khoang','duoi','tren','den','toi','trieu','tr','dong','vnd','hang','mau','tot','nhat','phu','hop',
    ];
    $tokens = [];
    foreach ($rawTokens as $tok) {
        if (strlen($tok) < 2 || in_array($tok, $stopWords, true)) {
            continue;
        }
        if (preg_match('/^\d+$/', $tok) && (int)$tok < 100) {
            continue;
        }
        $tokens[] = $tok;
    }
    $tokens = array_values(array_unique($tokens));

    $scored = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $score = 0;
        $price = (float)$row['price'];
        $stock = (int)$row['stock'];

        if ($stock > 0) {
            $score += 10;
        }
        if (!empty($row['featured'])) {
            $score += 3;
        }

        if ($minBudget !== null || $maxBudget !== null) {
            $fitsMin = ($minBudget === null || $price >= $minBudget);
            $fitsMax = ($maxBudget === null || $price <= $maxBudget);
            if ($fitsMin && $fitsMax) {
                $score += 30;
            } else {
                $nearMin = ($minBudget === null || $price >= max(0, $minBudget - 1500000));
                $nearMax = ($maxBudget === null || $price <= $maxBudget + 1500000);
                if ($nearMin && $nearMax) {
                    $score += 18;
                }
            }
        }

        $haystack = ai_normalize_text(implode(' ', [
            $row['name'],
            $row['brand'],
            $row['brand_group'] ?? '',
            $row['usage_group_name'] ?? '',
            $row['cpu'],
            $row['ram'],
            $row['storage'],
            $row['gpu'],
            $row['screen'],
            $row['os'],
            $row['sumary'] ?? '',
        ]));

        foreach ($tokens as $tok) {
            if (strpos($haystack, $tok) !== false) {
                $score += 12;
            }
        }

        $row['_score'] = $score;
        $scored[] = $row;
    }
    mysqli_free_result($res);

    usort($scored, static function ($a, $b) {
        if ($b['_score'] !== $a['_score']) {
            return $b['_score'] <=> $a['_score'];
        }
        return ((int)$b['id']) <=> ((int)$a['id']);
    });

    return array_slice($scored, 0, max(1, (int)$limit));
}

/**
 * Xây dựng System Prompt kèm dữ liệu sản phẩm và thông tin Showroom thật từ CSDL.
 */
function ai_build_system_prompt($conn, $combinedQuery)
{
    $store = get_store_contact_info($conn);
    $products = ai_search_relevant_products($conn, $combinedQuery, 15);

    $productLines = [];
    foreach ($products as $p) {
        $priceStr = number_format((float)$p['price'], 0, ',', '.') . 'đ';
        $oldStr = ((float)$p['old_price'] > (float)$p['price'])
            ? ' (giá cũ ' . number_format((float)$p['old_price'], 0, ',', '.') . 'đ)'
            : '';
        $stockStr = ((int)$p['stock'] > 0) ? ('Còn ' . (int)$p['stock'] . ' máy') : 'Tạm hết hàng';

        $productLines[] = sprintf(
            "- ID %d | [%s](index.php?mod=product&act=detail&id=%d) | Hãng: %s | Nhu cầu: %s | Giá: %s%s | CPU: %s | RAM: %s | SSD: %s | GPU: %s | Màn hình: %s | OS: %s | Nặng: %s | Pin: %s | Bảo hành: %s | Tình trạng: %s",
            (int)$p['id'],
            $p['name'],
            (int)$p['id'],
            $p['brand'] ?: ($p['brand_group'] ?? ''),
            $p['usage_group_name'] ?? '',
            $priceStr,
            $oldStr,
            $p['cpu'],
            $p['ram'],
            $p['storage'],
            $p['gpu'],
            $p['screen'],
            $p['os'],
            $p['weight'],
            $p['battery'],
            $p['warranty'],
            $stockStr
        );
    }

    $catalogBlock = !empty($productLines)
        ? implode("\n", $productLines)
        : 'Hiện chưa có sản phẩm nào trong kho.';

    return "Bạn là chuyên viên tư vấn bán hàng AI thân thiện, chính xác của hệ thống LaptopStore.\n\n"
        . "THÔNG TIN CỬA HÀNG:\n"
        . "- Tên: {$store['title']}\n"
        . "- Địa chỉ: {$store['address']}\n"
        . "- Hotline bán hàng: {$store['sales_hotline']} | Kỹ thuật & Bảo hành: {$store['support_hotline']}\n"
        . "- Email: {$store['email']} | Giờ mở cửa: {$store['working_hours']}\n"
        . "- Chính sách chung: Hàng chính hãng 100%, đổi mới 15 ngày đầu nếu lỗi phần cứng, hỗ trợ trả góp 0%, tặng balo + chuột không dây + cài đặt phần mềm miễn phí.\n\n"
        . "DANH SÁCH LAPTOP HIỆN CÓ TẠI CỬA HÀNG:\n"
        . $catalogBlock . "\n\n"
        . "QUY TẮC TRẢ LỜI:\n"
        . "1. Trả lời bằng tiếng Việt ngắn gọn, rõ ràng, lịch sự (dùng gạch đầu dòng khi gợi ý máy hoặc so sánh).\n"
        . "2. CHỈ tư vấn các mẫu laptop có trong danh sách trên. Tuyệt đối không tự bịa tên sản phẩm, cấu hình hoặc giá bán không có trong dữ liệu.\n"
        . "3. Khi gợi ý hoặc nhắc đến sản phẩm cụ thể, BẮT BUỘC giữ đúng định dạng liên kết Markdown `[Tên sản phẩm](index.php?mod=product&act=detail&id=ID)` để khách bấm xem trực tiếp.\n"
        . "4. Nếu khách có ngân sách/nhu cầu chưa phù hợp với mẫu nào còn hàng, hãy nói rõ và đề xuất lựa chọn gần nhất còn hàng hoặc khuyên liên hệ hotline {$store['sales_hotline']}.\n"
        . "5. Nếu khách hỏi ngoài chủ đề laptop hoặc mua hàng tại LaptopStore, hãy lịch sự từ chối và hướng dẫn quay lại chủ đề tư vấn laptop.";
}

/**
 * Thực hiện HTTP POST JSON dùng chung cho các provider AI.
 */
function ai_http_post_json($url, array $headers, array $payload, $timeout = 25)
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'error' => 'Máy chủ PHP chưa bật extension cURL.'];
    }

    $ch = curl_init($url);
    $bodyJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($bodyJson === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'Không thể mã hóa dữ liệu gửi tới AI.'];
    }

    $reqHeaders = array_merge(['Content-Type: application/json'], $headers);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $reqHeaders,
        CURLOPT_POSTFIELDS => $bodyJson,
        CURLOPT_TIMEOUT => max(5, (int)$timeout),
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'status' => $httpCode, 'error' => 'Không thể kết nối tới máy chủ AI: ' . $curlErr];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'status' => $httpCode, 'error' => 'Phản hồi từ máy chủ AI không đúng định dạng JSON.'];
    }

    return ['ok' => ($httpCode >= 200 && $httpCode < 300), 'status' => $httpCode, 'data' => $decoded];
}

/**
 * Gọi Google Gemini API (generateContent).
 */
function ai_call_gemini($apiKey, $model, $systemPrompt, array $history, $userMessage)
{
    $contents = [];
    foreach ($history as $turn) {
        $role = ($turn['role'] ?? '') === 'assistant' ? 'model' : 'user';
        $text = trim((string)($turn['content'] ?? ''));
        if ($text !== '') {
            $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
        }
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

    $payload = [
        'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.4,
            'maxOutputTokens' => 1024,
        ],
    ];

    $candidates = array_values(array_unique(array_filter([
        $model,
        'gemini-3.5-flash',
        'gemini-3.1-flash-lite',
        'gemini-flash-lite-latest',
    ])));

    $lastError = 'Lỗi gọi Gemini API.';
    $perAttemptTimeout = min(15, max(8, (int)AI_REQUEST_TIMEOUT));

    foreach ($candidates as $candidateModel) {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($candidateModel) . ':generateContent';
        $res = ai_http_post_json(
            $url,
            ['x-goog-api-key: ' . $apiKey],
            $payload,
            $perAttemptTimeout
        );

        if ($res['ok']) {
            $parts = $res['data']['candidates'][0]['content']['parts'] ?? [];
            $texts = [];
            foreach ($parts as $part) {
                if (!empty($part['text'])) {
                    $texts[] = $part['text'];
                }
            }
            $reply = trim(implode("\n", $texts));
            if ($reply !== '') {
                return ['ok' => true, 'reply' => $reply, 'provider' => 'gemini', 'model' => $candidateModel];
            }
            $lastError = 'Gemini không trả về nội dung phản hồi.';
            break;
        }

        $status = (int)($res['status'] ?? 0);
        $apiMsg = $res['data']['error']['message'] ?? ($res['error'] ?? 'Lỗi gọi Gemini API.');
        $lastError = 'Gemini API lỗi: ' . $apiMsg;

        $isTransient = in_array($status, [0, 429, 500, 503, 504], true);
        if (!$isTransient) {
            break;
        }
    }

    return ['ok' => false, 'error' => $lastError];
}

/**
 * Gọi OpenAI Chat Completions API.
 */
function ai_call_openai($apiKey, $model, $systemPrompt, array $history, $userMessage)
{
    $messages = [
        ['role' => 'system', 'content' => $systemPrompt],
    ];
    foreach ($history as $turn) {
        $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $text = trim((string)($turn['content'] ?? ''));
        if ($text !== '') {
            $messages[] = ['role' => $role, 'content' => $text];
        }
    }
    $messages[] = ['role' => 'user', 'content' => $userMessage];

    $res = ai_http_post_json(
        'https://api.openai.com/v1/chat/completions',
        ['Authorization: Bearer ' . $apiKey],
        [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.4,
            'max_tokens' => 1024,
        ],
        AI_REQUEST_TIMEOUT
    );

    if (!$res['ok']) {
        $apiMsg = $res['data']['error']['message'] ?? ($res['error'] ?? 'Lỗi gọi OpenAI API.');
        return ['ok' => false, 'error' => 'OpenAI API lỗi: ' . $apiMsg];
    }

    $reply = trim((string)($res['data']['choices'][0]['message']['content'] ?? ''));
    if ($reply === '') {
        return ['ok' => false, 'error' => 'OpenAI không trả về nội dung phản hồi.'];
    }

    return ['ok' => true, 'reply' => $reply, 'provider' => 'openai', 'model' => $model];
}

/**
 * Trích xuất các sản phẩm được AI nhắc tới trong câu trả lời để hiển thị thẻ gợi ý.
 */
function ai_extract_mentioned_products($conn, $replyText)
{
    if (!($conn instanceof mysqli) || !preg_match_all('/index\.php\?mod=product&act=detail&id=(\d+)/', $replyText, $matches)) {
        return [];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $matches[1]), static function ($id) {
        return $id > 0;
    })));
    if (empty($ids)) {
        return [];
    }

    $ids = array_slice($ids, 0, 4);
    $idList = implode(',', $ids);
    $res = @mysqli_query($conn, "SELECT id, name, price, photo, stock FROM tbl_product WHERE id IN ($idList)");
    if (!$res) {
        return [];
    }

    $map = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $pid = (int)$row['id'];
        $map[$pid] = [
            'id' => $pid,
            'name' => $row['name'],
            'priceFormatted' => format_price($row['price']),
            'photo' => !empty($row['photo']) ? $row['photo'] : 'images/sanpham/dell-inspiron-15-3530.svg',
            'stock' => (int)$row['stock'],
            'url' => 'index.php?mod=product&act=detail&id=' . $pid,
        ];
    }
    mysqli_free_result($res);

    $ordered = [];
    foreach ($ids as $pid) {
        if (isset($map[$pid])) {
            $ordered[] = $map[$pid];
        }
    }
    return $ordered;
}

/**
 * Hàm điều phối chính: lấy ngữ cảnh, gọi AI và trả về kết quả đã chuẩn hóa.
 */
function ai_generate_reply($conn, array $history, $userMessage)
{
    $cfg = ai_resolve_provider_config();
    if (!$cfg['ok']) {
        return $cfg;
    }

    $contextParts = [$userMessage];
    $recentHistory = array_slice($history, -4);
    foreach ($recentHistory as $turn) {
        if (($turn['role'] ?? '') === 'user' && !empty($turn['content'])) {
            $contextParts[] = $turn['content'];
        }
    }
    $combinedQuery = implode(' ', $contextParts);
    $systemPrompt = ai_build_system_prompt($conn, $combinedQuery);

    if ($cfg['provider'] === 'openai') {
        $aiRes = ai_call_openai($cfg['api_key'], $cfg['model'], $systemPrompt, $history, $userMessage);
    } else {
        $aiRes = ai_call_gemini($cfg['api_key'], $cfg['model'], $systemPrompt, $history, $userMessage);
    }

    if (!$aiRes['ok']) {
        return $aiRes;
    }

    $aiRes['products'] = ai_extract_mentioned_products($conn, $aiRes['reply']);
    return $aiRes;
}
