<?php
require_once __DIR__ . '/../models/Book.php';

class AIController {
    private Book $bookModel;
    private string $apiKey;

    public function __construct(PDO $pdo) {
        $this->bookModel = new Book($pdo);
        $this->apiKey = trim(env('GEMINI_API_KEY', ''));
    }

    public function chat(): void {
        if (ob_get_length()) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');

        $raw = file_get_contents('php://input');
        $input = json_decode($raw ?: '{}', true);
        $userMessage = trim((string)($input['message'] ?? ''));

        if ($userMessage === '') {
            echo json_encode(['status' => 'error', 'reply' => 'Vui lòng nhập câu hỏi của bạn!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $books = $this->bookModel->getBooksForAI(60);

        // Nếu đã cấu hình GEMINI_API_KEY trong .env thì ưu tiên gọi Gemini API
        if ($this->apiKey !== '' && $this->apiKey !== 'your_gemini_api_key_here' && function_exists('curl_init')) {
            $aiReply = $this->callGeminiApi($userMessage, $books);
            if ($aiReply !== null) {
                echo json_encode(['status' => 'success', 'reply' => $aiReply, 'source' => 'gemini'], JSON_UNESCAPED_UNICODE);
                exit();
            }
        }

        // Fallback thông minh cục bộ từ CSDL khi chưa có key hoặc mất mạng/hết quota
        $localReply = $this->buildLocalRecommendation($userMessage, $books);
        echo json_encode(['status' => 'success', 'reply' => $localReply, 'source' => 'local'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function callGeminiApi(string $userMessage, array $books): ?string {
        $contextData = "Danh sách sách hiện có tại Smart Bookstore:\n";
        foreach ($books as $b) {
            $stockText = ((int)$b['stock_qty'] > 0) ? "Còn {$b['stock_qty']} cuốn" : 'Tạm hết hàng';
            $desc = mb_substr((string)($b['description'] ?? ''), 0, 140, 'UTF-8');
            $contextData .= "- {$b['title']} | Tác giả: {$b['author']} | Thể loại: {$b['category_name']} | Giá: "
                . number_format((float)$b['price'], 0, ',', '.') . "đ | {$stockText} | Mô tả: {$desc}\n";
        }

        $prompt = "Bạn là Trợ lý AI tư vấn sách thân thiện của cửa hàng Smart Bookstore (trả lời ngắn gọn bằng tiếng Việt thuần, không dùng cú pháp Markdown phức tạp).\n"
            . "Chỉ tư vấn dựa trên danh sách sách sau:\n\n{$contextData}\nKhách hàng hỏi: {$userMessage}";

        $models = ['gemini-2.5-flash', 'gemini-2.0-flash', 'gemini-2.0-flash-lite'];
        $payload = json_encode(['contents' => [['parts' => [['text' => $prompt]]]]]);

        foreach ($models as $model) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($this->apiKey);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT        => 15,
            ]);

            $response = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
                $data = json_decode($response, true);
                $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        }

        return null;
    }

    private function buildLocalRecommendation(string $query, array $books): string {
        $q = mb_strtolower($query, 'UTF-8');

        // Phát hiện lọc tầm giá nếu người dùng nhắc "dưới 100k", "dưới 150.000", "rẻ"
        $maxPrice = null;
        if (preg_match('/dưới\s*([0-9.,]+)\s*(k|nghìn|ngàn)?/u', $q, $m)) {
            $num = (float)str_replace(['.', ','], '', $m[1]);
            if (!empty($m[2]) || $num < 1000) {
                $num *= 1000;
            }
            $maxPrice = $num;
        } elseif (strpos($q, 'rẻ') !== false) {
            $maxPrice = 100000;
        }

        $stopWords = ['sách', 'tôi', 'mình', 'muốn', 'tìm', 'gợi', 'ý', 'tư', 'vấn', 'có', 'không', 'nào', 'cho', 'về', 'giá', 'dưới', 'hay', 'bạn', 'ơi', 'mua', 'của'];
        $rawTokens = preg_split('/[\s,.;:!?()]+/u', $q, -1, PREG_SPLIT_NO_EMPTY);
        $tokens = array_filter($rawTokens, fn($t) => mb_strlen($t, 'UTF-8') >= 2 && !in_array($t, $stopWords, true));

        $askOutOfStock = (strpos($q, 'hết hàng') !== false || strpos($q, 'sắp hết') !== false);

        $scored = [];
        foreach ($books as $b) {
            if ($maxPrice !== null && (float)$b['price'] > $maxPrice) {
                continue;
            }
            if ($askOutOfStock) {
                if ((int)$b['stock_qty'] <= 5) {
                    $scored[] = ['book' => $b, 'score' => 10 - (int)$b['stock_qty']];
                }
                continue;
            }

            $hay = mb_strtolower(
                ($b['title'] ?? '') . ' ' . ($b['author'] ?? '') . ' ' . ($b['category_name'] ?? '') . ' ' . ($b['description'] ?? ''),
                'UTF-8'
            );
            $score = 0;
            foreach ($tokens as $tok) {
                if (mb_strpos($hay, $tok, 0, 'UTF-8') !== false) {
                    $score += 2;
                    if (mb_strpos(mb_strtolower($b['title'] ?? '', 'UTF-8'), $tok, 0, 'UTF-8') !== false) {
                        $score += 2;
                    }
                }
            }
            if (empty($tokens) && $maxPrice !== null) {
                $score += 1;
            } elseif ($score > 0 && $maxPrice !== null) {
                $score += 1;
            }
            if ($score > 0) {
                $scored[] = ['book' => $b, 'score' => $score];
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        if (empty($scored)) {
            $suggestions = array_slice($books, 0, 3);
            $lines = ["Mình chưa tìm thấy sách khớp hoàn toàn với \"{$query}\", nhưng bạn có thể tham khảo một số đầu sách nổi bật đang có tại cửa hàng:"];
            foreach ($suggestions as $s) {
                $st = (int)$s['stock_qty'] > 0 ? "Còn {$s['stock_qty']} cuốn" : 'Tạm hết';
                $lines[] = "• {$s['title']} ({$s['author']}) — " . format_vnd($s['price']) . " [{$st}]";
            }
            $lines[] = "\nMẹo: Thử hỏi theo chủ đề (VD: \"sách lập trình\", \"sách kinh tế\", \"sách dưới 100k\", \"sách sắp hết hàng\").";
            return implode("\n", $lines);
        }

        $top = array_slice($scored, 0, 4);
        $lines = [$askOutOfStock ? 'Các đầu sách hiện đang hết hoặc sắp hết hàng trong kho:' : 'Dựa trên yêu cầu của bạn, Smart Bookstore gợi ý:'];
        foreach ($top as $item) {
            $b = $item['book'];
            $st = (int)$b['stock_qty'] > 0 ? "Còn {$b['stock_qty']} cuốn" : 'Hết hàng';
            $lines[] = "• {$b['title']} — {$b['author']} ({$b['category_name']}): " . format_vnd($b['price']) . " [{$st}]";
        }
        return implode("\n", $lines);
    }
}
