<?php
require_once __DIR__ . '/../models/Book.php';

class AIController {
    private Book $bookModel;
    private string $apiKey;

    private const CATEGORY_KEYWORDS = [
        'Công nghệ thông tin' => [
            'cong nghe thong tin', 'cntt', 'lap trinh', 'lap trinh c', 'ngon ngu c', 'coder', 'code', 'coding',
            'web', 'php', 'mysql', 'sql', 'database', 'csdl', 'co so du lieu', 'erd',
            'python', 'java', 'javascript', 'c/c++', 'c++', 'c#', 'thuat toan', 'giai thuat',
            'cau truc du lieu', 'ctdl', 'tri tue nhan tao', 'machine learning', 'hoc may',
            'nlp', 'xu ly ngon ngu', 'phan mem', 'kien truc phan mem', 'clean code',
            'clean architecture', 'design pattern', 'design patterns', 'mau thiet ke',
            'huong doi tuong', 'oop', 'cong nghe', 'thi dau', 'con tro', 'mang',
            'du lieu', 'mvc', 'pdo', 'framework', 'singleton', 'factory', 'observer',
        ],
        'Kinh tế' => [
            'kinh te', 'tai chinh', 'dau tu', 'chung khoan', 'khoi nghiep', 'startup',
            'quan tri', 'kinh doanh', 'doanh nghiep', 'marketing', 'chien luoc',
            'tai san', 'tieu san', 'tiet kiem', 'lam giau', 'tu do tai chinh',
            'tien bac', 'tien', 'babylon', 'thi truong', 'dai duong xanh', 'rui ro',
            'gia tri', 'loi nhuan', 'ban hang', 'zero to one', 'khong den mot',
        ],
        'Văn học' => [
            'van hoc', 'tieu thuyet', 'truyen ngan', 'truyen dai', 'tac pham',
            'kinh dien', 'tinh yeu', 'tinh cam', 'lang man', 'hoc tro', 'tuoi tho',
            'hien thuc', 'trao phung', 'co don', 'nha gia kim', 'mat biec', 'so do',
            'tat den', 'rung nauy', 'rung na uy', 'khong gia dinh', 'tram nam co don',
            'cay cam ngot', 'hoa vang', 'nguyen nhat anh', 'murakami', 'paulo coelho',
            'vu trong phung', 'ngo tat to',
        ],
        'Kỹ năng sống' => [
            'ky nang song', 'ky nang', 'phat trien ban than', 'self help', 'self-help',
            'thoi quen', 'giao tiep', 'ung xu', 'thu phuc', 'tam ly', 'chua lanh',
            'cam xuc', 'binh an', 'lo au', 'stress', 'ap luc', 'thanh cong',
            'quan ly thoi gian', 'tu hoc', 'cam hung', 'nhan qua', 'tam linh',
            'tu duy', 'song dep', 'doi ngan', 'dac nhan tam', 'atomic habits',
            'muon kiep', 'dale carnegie', 'robin sharma', 'james clear', 'minh niem',
        ],
        'Thiếu nhi' => [
            'thieu nhi', 'tre em', 'nhi dong', 'truyen tranh', 'co tich', 'manga',
            'doraemon', 'nobita', 'harry potter', 'phu thuy', 'hogwarts', 'de men',
            'hoang tu be', 'totto-chan', 'totto chan', 'dat rung phuong nam',
            'hai au', 'ngu ngon', 'phieu luu', 'con nit', 'cho be', 'cac be',
            'thieu nien', 'kim dong', 'to hoai', 'doan gioi',
        ],
        'Khoa học - Lịch sử' => [
            'khoa hoc', 'lich su', 'su viet', 'thong su', 'dan toc', 'van minh',
            'vu tru', 'thien van', 'ngoi sao', 'thien ha', 'big bang', 'ho den',
            'thuyet tuong doi', 'khong thoi gian', 'tien hoa', 'nhan loai', 'loai nguoi',
            'tuong lai', 'sinh hoc', 'dia ly', 'sapiens', 'homo deus', 'cosmos',
            'stephen hawking', 'carl sagan', 'harari', 'jared diamond', 'tran trong kim',
            'pulitzer', 'cong trinh',
        ],
    ];

    private const STOP_WORDS = [
        'sach', 'cuon', 'quyen', 'bo', 'toi', 'minh', 'to', 'em', 'anh', 'chi', 'ban', 'shop',
        'cua', 'hang', 'smart', 'bookstore', 'oi', 'a', 'nhe', 'nha', 'di', 'voi', 'cho', 've',
        'la', 'o', 'va', 'hoac', 'nhung', 'cac', 'mot', 'vai', 'nhieu', 'it', 'co', 'khong',
        'chua', 'duoc', 'bi', 'dang', 'da', 'se', 'can', 'muon', 'thich', 'tim', 'kiem', 'goi',
        'y', 'tu', 'van', 'giup', 'hoi', 'biet', 'xem', 'mua', 'dat', 'ban', 'chon', 'nen',
        'doc', 'tham', 'khao', 'gioi', 'thieu', 'liet', 'ke', 'cho', 'bi', 'nao', 'gi', 'sao',
        'nay', 'do', 'kia', 'the', 'loai', 'chu', 'de', 'muc', 'dong', 'gia', 'tam', 'khoang',
        'duoi', 'tren', 'tu', 'den', 'toi', 'tro', 'len', 'xuong', 'hay', 'phu', 'hop', 'nguoi',
        'moi', 'bat', 'dau', 'cung', 'hon', 'qua', 'rat', 'xin', 'vui', 'long', 'hoc',
        'tra', 'bao', 'nhieu', 'tien', 'vnd', 'vnđ', 'nghin', 'ngan', 'trieu', 'tram', 'chuc',
        'con', 'hang', 'ton', 'kho', 'nha', 'xuat', 'tac', 'ten', 'loai', 'cua', 'giup',
        'hay', 'tot', 'dep', 'nhe', 'kieu', 'loai', 'muc', 'dong', 'cai', 'nhung',
    ];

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

        $books = $this->bookModel->getBooksForAI(200);

        // Nếu đã cấu hình GEMINI_API_KEY trong .env thì ưu tiên gọi Gemini API
        if ($this->apiKey !== '' && $this->apiKey !== 'your_gemini_api_key_here' && function_exists('curl_init')) {
            $aiReply = $this->callGeminiApi($userMessage, $books);
            if ($aiReply !== null) {
                echo json_encode(['status' => 'success', 'reply' => $aiReply, 'source' => 'gemini'], JSON_UNESCAPED_UNICODE);
                exit();
            }
        }

        // Bộ phân tích ý định & gợi ý thông minh cục bộ từ CSDL
        $localReply = $this->buildLocalRecommendation($userMessage, $books);
        echo json_encode(['status' => 'success', 'reply' => $localReply, 'source' => 'local'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function callGeminiApi(string $userMessage, array $books): ?string {
        $contextData = "Danh sách sách hiện có tại Smart Bookstore:\n";
        foreach ($books as $b) {
            $stockText = ((int)$b['stock_qty'] > 0) ? "Còn {$b['stock_qty']} cuốn" : 'Tạm hết hàng';
            $soldText = isset($b['total_sold']) ? "Đã bán: {$b['total_sold']}" : '';
            $rateText = (!empty($b['review_count']) && (int)$b['review_count'] > 0)
                ? 'Đánh giá: ' . number_format((float)$b['avg_rating'], 1) . "/5 ({$b['review_count']} lượt)"
                : '';
            $desc = mb_substr((string)($b['description'] ?? ''), 0, 140, 'UTF-8');
            $metaParts = array_filter([$stockText, $soldText, $rateText]);
            $contextData .= "- {$b['title']} | Tác giả: {$b['author']} | Thể loại: {$b['category_name']} | Giá: "
                . number_format((float)$b['price'], 0, ',', '.') . 'đ | ' . implode(' | ', $metaParts)
                . " | Mô tả: {$desc}\n";
        }

        $policy = "Thông tin cửa hàng:\n"
            . "- Mã giảm giá: UIT10 (giảm 10%, tối đa 50.000đ), FREESHIP (giảm 25.000đ cho đơn từ 150.000đ), BOOK50K (giảm 50.000đ cho đơn từ 300.000đ).\n"
            . "- Thanh toán: COD, Quét mã QR (VietQR), Visa, Mastercard, MoMo, VNPAY, ZaloPay.\n"
            . "- Liên hệ: 123 Đường Sách, Quận 1, TP.HCM | Hotline: 0988 123 456 | Mở cửa: 08:00 - 21:00 (Thứ 2 - CN).\n";

        $prompt = "Bạn là Trợ lý AI tư vấn sách thân thiện, trả lời đúng trọng tâm của cửa hàng Smart Bookstore.\n"
            . "Quy tắc: Trả lời ngắn gọn bằng tiếng Việt thuần (không dùng dấu * hay # của Markdown), bám sát điều kiện giá/thể loại/tồn kho mà khách hỏi. Không bịa sách ngoài danh sách.\n\n"
            . $policy . "\n" . $contextData . "\nKhách hàng hỏi: {$userMessage}";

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

    /**
     * Bỏ dấu tiếng Việt và chuyển chữ thường để so khớp chính xác cả khi khách gõ không dấu.
     */
    private function normalizeText(string $text): string {
        $text = mb_strtolower($text, 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a',
            'ă'=>'a','ằ'=>'a','ắ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a',
            'â'=>'a','ầ'=>'a','ấ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a',
            'è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e',
            'ê'=>'e','ề'=>'e','ế'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
            'ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i',
            'ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o',
            'ô'=>'o','ồ'=>'o','ố'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o',
            'ơ'=>'o','ờ'=>'o','ớ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
            'ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u',
            'ư'=>'u','ừ'=>'u','ứ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u',
            'ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y',
            'đ'=>'d',
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/\s+/u', ' ', trim($text));
        return $text ?? '';
    }

    private function containsPhrase(string $haystack, string $phrase): bool {
        if ($phrase === '' || $haystack === '') {
            return false;
        }
        $pattern = '/(?:^|[^\p{L}\p{N}])' . preg_quote($phrase, '/') . '(?:$|[^\p{L}\p{N}])/u';
        return preg_match($pattern, $haystack) === 1;
    }

    private function parseVietnameseAmount(string $rawNum, string $unit = ''): float {
        $unit = trim($unit);
        $clean = trim($rawNum);

        if ($unit === 'tr' || $unit === 'trieu') {
            return (float)str_replace(',', '.', $clean) * 1000000.0;
        }
        if (in_array($unit, ['k', 'nghin', 'ngan'], true)) {
            if (preg_match('/^\d+[.,]\d{3}$/', $clean)) {
                return (float)str_replace(['.', ','], '', $clean) * 1000.0;
            }
            return (float)str_replace(',', '.', $clean) * 1000.0;
        }

        // Không có đơn vị k/tr: dấu chấm/phẩy coi là phân cách hàng nghìn (VD: 150.000)
        $val = (float)str_replace(['.', ','], '', $clean);
        if ($val > 0 && $val < 1000) {
            $val *= 1000.0;
        }
        return $val;
    }

    /**
     * Trích xuất khoảng giá từ câu hỏi và xóa cụm giá khỏi chuỗi để không làm nhiễu từ khóa.
     */
    private function extractPriceRange(string $qNorm): array {
        $minPrice = null;
        $maxPrice = null;
        $cleaned = $qNorm;
        $explicitPrice = false;

        // 1. Khoảng giá: "từ 100k đến 200k", "100 - 200k", "100.000 đến 200.000đ"
        if (preg_match(
            '/(?:tu\s+)?(\d+(?:[.,]\d+)?)\s*(k|nghin|ngan|tr|trieu|d|dong|vnd)?\s*(?:den|toi|-|~)\s*(\d+(?:[.,]\d+)?)\s*(k|nghin|ngan|tr|trieu|d|dong|vnd)?(?=\s|$|[.,;!?])/u',
            $cleaned,
            $m
        )) {
            $u1 = $m[2] ?? '';
            $u2 = $m[4] ?? '';
            $hasContext = ($u1 !== '' || $u2 !== '' || strpos($m[0], 'tu ') !== false || strpos($m[0], 'den ') !== false || strpos($m[0], 'toi ') !== false);
            if ($hasContext) {
                $effU1 = $u1 !== '' ? $u1 : $u2;
                $v1 = $this->parseVietnameseAmount($m[1], $effU1);
                $v2 = $this->parseVietnameseAmount($m[3], $u2 !== '' ? $u2 : $u1);
                if ($v1 > 0 && $v2 > 0) {
                    $minPrice = min($v1, $v2);
                    $maxPrice = max($v1, $v2);
                    $explicitPrice = true;
                    $cleaned = str_replace($m[0], ' ', $cleaned);
                }
            }
        }

        // 2. Giá tối đa: "dưới 100k", "< 150000", "không quá 200k", "rẻ hơn 100k", "tối đa 120k"
        if ($maxPrice === null && preg_match(
            '/(?:duoi|nho hon|thap hon|it hon|khong qua|toi da|re hon|<=|<)\s*(\d+(?:[.,]\d+)?)\s*(k|nghin|ngan|tr|trieu|d|dong|vnd)?(?=\s|$|[.,;!?])/u',
            $cleaned,
            $m
        )) {
            $val = $this->parseVietnameseAmount($m[1], $m[2] ?? '');
            if ($val > 0) {
                $maxPrice = $val;
                $explicitPrice = true;
                $cleaned = str_replace($m[0], ' ', $cleaned);
            }
        }

        // 3. Giá tối thiểu: "trên 200k", "từ 150k trở lên", "> 200.000đ", "tối thiểu 100k"
        if ($minPrice === null && preg_match(
            '/(?:tren|lon hon|cao hon|nhieu hon|dat hon|toi thieu|tu|>=|>)\s*(\d+(?:[.,]\d+)?)\s*(k|nghin|ngan|tr|trieu|d|dong|vnd)?(?:\s*tro\s*len)?(?=\s|$|[.,;!?])/u',
            $cleaned,
            $m
        )) {
            $val = $this->parseVietnameseAmount($m[1], $m[2] ?? '');
            if ($val > 0) {
                $minPrice = $val;
                $explicitPrice = true;
                $cleaned = str_replace($m[0], ' ', $cleaned);
            }
        }

        // 4. Tầm giá xấp xỉ: "khoảng 150k", "tầm 100k"
        if ($minPrice === null && $maxPrice === null && preg_match(
            '/(?:khoang|tam|co|chung)\s*(\d+(?:[.,]\d+)?)\s*(k|nghin|ngan|tr|trieu|d|dong|vnd)?(?=\s|$|[.,;!?])/u',
            $cleaned,
            $m
        )) {
            $val = $this->parseVietnameseAmount($m[1], $m[2] ?? '');
            if ($val >= 10000) {
                $minPrice = round($val * 0.7);
                $maxPrice = round($val * 1.25);
                $explicitPrice = true;
                $cleaned = str_replace($m[0], ' ', $cleaned);
            }
        }

        // 5. Số tiền có đơn vị rõ ràng đứng riêng: "100k", "150.000đ", "200 nghin"
        if ($minPrice === null && $maxPrice === null && preg_match(
            '/(?:^|\s)(\d+(?:[.,]\d+)?)\s*(k|nghin|ngan|tr|trieu|d|dong|vnd)(?=\s|$|[.,;!?])/u',
            $cleaned,
            $m
        )) {
            $val = $this->parseVietnameseAmount($m[1], $m[2]);
            if ($val >= 10000) {
                $maxPrice = $val;
                $explicitPrice = true;
                $cleaned = str_replace($m[0], ' ', $cleaned);
            }
        }

        // Xóa mọi token tiền thừa còn sót (VD: "100k", "200k")
        $cleaned = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:k|nghin|ngan|tr|trieu|vnd|dong)\b/u', ' ', $cleaned);
        $cleaned = preg_replace('/\s+/u', ' ', trim((string)$cleaned));

        return [
            'min'      => $minPrice,
            'max'      => $maxPrice,
            'explicit' => $explicitPrice,
            'cleaned'  => $cleaned ?? '',
        ];
    }

    private function detectCategories(string $qNorm): array {
        $hits = [];
        foreach (self::CATEGORY_KEYWORDS as $catName => $keywords) {
            $score = 0;
            foreach ($keywords as $kw) {
                if ($this->containsPhrase($qNorm, $kw)) {
                    $score += (strpos($kw, ' ') !== false) ? 3 : 2;
                }
            }
            if ($score > 0) {
                $hits[$catName] = $score;
            }
        }
        arsort($hits);
        return $hits;
    }

    private function matchesPrice(array $book, ?float $minPrice, ?float $maxPrice): bool {
        $price = (float)$book['price'];
        if ($minPrice !== null && $price < $minPrice) {
            return false;
        }
        if ($maxPrice !== null && $price > $maxPrice) {
            return false;
        }
        return true;
    }

    private function describePriceRange(?float $minPrice, ?float $maxPrice): string {
        if ($minPrice !== null && $maxPrice !== null) {
            return 'từ ' . format_vnd($minPrice) . ' đến ' . format_vnd($maxPrice);
        }
        if ($maxPrice !== null) {
            return 'dưới ' . format_vnd($maxPrice);
        }
        if ($minPrice !== null) {
            return 'từ ' . format_vnd($minPrice) . ' trở lên';
        }
        return '';
    }

    private function formatBookLine(array $b, bool $showSold = false): string {
        $qty = (int)$b['stock_qty'];
        $st = $qty > 0 ? "Còn {$qty} cuốn" : 'Hết hàng';
        $extra = [];
        if (!empty($b['review_count']) && (int)$b['review_count'] > 0) {
            $extra[] = number_format((float)$b['avg_rating'], 1) . '★';
        }
        if ($showSold && isset($b['total_sold']) && (int)$b['total_sold'] > 0) {
            $extra[] = 'Đã bán ' . (int)$b['total_sold'];
        }
        $extra[] = $st;
        $cat = !empty($b['category_name']) ? " ({$b['category_name']})" : '';
        return "• {$b['title']} — {$b['author']}{$cat}: " . format_vnd($b['price']) . ' [' . implode(' • ', $extra) . ']';
    }

    private function buildLocalRecommendation(string $query, array $books): string {
        $qLower = mb_strtolower(trim($query), 'UTF-8');
        $qNorm  = $this->normalizeText($query);

        // Số lượng gợi ý mong muốn (VD: "top 3 sách...", "gợi ý 6 cuốn...")
        $limit = 5;
        if (preg_match('/(?:top|goi y|liet ke|tim|chon)\s*(\d+)\s*(?:cuon|quyen|sach|dau sach)?/u', $qNorm, $lm)) {
            $limit = max(1, min(8, (int)$lm[1]));
        }

        // 1. Trích xuất khoảng giá (đồng thời loại bỏ cụm giá khỏi chuỗi từ khóa)
        $priceInfo = $this->extractPriceRange($qNorm);
        $minPrice  = $priceInfo['min'];
        $maxPrice  = $priceInfo['max'];
        $cleaned   = $priceInfo['cleaned'];

        // Phát hiện các ý định về sắp xếp & kho hàng
        $askOutOfStock = $this->containsPhrase($qNorm, 'het hang')
            || $this->containsPhrase($qNorm, 'sap het')
            || $this->containsPhrase($qNorm, 'con it')
            || $this->containsPhrase($qNorm, 'ton kho thap')
            || $this->containsPhrase($qNorm, 'can nhap');
        $askOnlyOut = $this->containsPhrase($qNorm, 'het hang') && !$this->containsPhrase($qNorm, 'sap het');
        $askBestseller = $this->containsPhrase($qNorm, 'ban chay')
            || $this->containsPhrase($qNorm, 'hot nhat')
            || $this->containsPhrase($qNorm, 'pho bien')
            || $this->containsPhrase($qNorm, 'mua nhieu');
        $askTopRated = $this->containsPhrase($qNorm, 'danh gia cao')
            || $this->containsPhrase($qNorm, 'nhieu sao')
            || $this->containsPhrase($qNorm, '5 sao')
            || $this->containsPhrase($qNorm, 'yeu thich')
            || $this->containsPhrase($qNorm, 'review tot');
        $askNewest = $this->containsPhrase($qNorm, 'moi nhat')
            || $this->containsPhrase($qNorm, 'moi ve')
            || $this->containsPhrase($qNorm, 'moi nhap');
        $askCheapest = $this->containsPhrase($qNorm, 're nhat')
            || $this->containsPhrase($qNorm, 'thap nhat')
            || $this->containsPhrase($qNorm, 'it tien nhat');
        $askMostExpensive = $this->containsPhrase($qNorm, 'dat nhat')
            || $this->containsPhrase($qNorm, 'mac nhat')
            || $this->containsPhrase($qNorm, 'cao nhat');
        $askInStock = $this->containsPhrase($qNorm, 'con hang')
            || $this->containsPhrase($qNorm, 'co san');
        $askCheap = !$priceInfo['explicit'] && !$askCheapest && (
            $this->containsPhrase($qNorm, 'gia re')
            || $this->containsPhrase($qNorm, 'sach re')
            || $this->containsPhrase($qNorm, 're')
        );
        if ($askCheap) {
            $maxPrice = 100000.0;
        }

        // 2. Xử lý câu hỏi chào hỏi / hướng dẫn sử dụng
        $qGreeting = trim((string)preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $qNorm));
        $qGreeting = trim((string)preg_replace('/\s+/u', ' ', $qGreeting));
        $isGreeting = in_array($qGreeting, ['chao', 'xin chao', 'hello', 'hi', 'hey', 'alo', 'chao ban', 'chao shop', 'ban la ai', 'huong dan', 'help', 'ban lam duoc gi', 'co gi'], true);
        if ($isGreeting) {
            return "Chào bạn! Mình là Trợ lý AI của Smart Bookstore. Mình có thể giúp bạn:\n"
                . "• Tìm sách theo chủ đề/thể loại (VD: \"sách lập trình\", \"sách kinh tế\", \"sách thiếu nhi\", \"tâm lý học\")\n"
                . "• Lọc theo tầm giá (VD: \"sách dưới 100k\", \"sách từ 100k đến 200k\", \"sách rẻ nhất\")\n"
                . "• Tìm theo tên sách hoặc tác giả (VD: \"sách Nguyễn Nhật Ánh\", \"Clean Code giá bao nhiêu\")\n"
                . "• Xem sách bán chạy, đánh giá cao, hoặc kiểm tra sách sắp hết/hết hàng\n"
                . "• Hỏi về mã giảm giá, phương thức thanh toán, giao hàng & liên hệ";
        }

        // 3. Xử lý câu hỏi chính sách cửa hàng (chỉ trả lời nhanh nếu không nhắc tên chủ đề sách)
        $categoryHits = $this->detectCategories($cleaned);
        if (empty($categoryHits) && $minPrice === null && $maxPrice === null && !$askOutOfStock && !$askBestseller) {
            if ($this->containsPhrase($qNorm, 'ma giam gia') || $this->containsPhrase($qNorm, 'voucher')
                || $this->containsPhrase($qNorm, 'coupon') || $this->containsPhrase($qNorm, 'khuyen mai')
                || $this->containsPhrase($qNorm, 'uu dai') || $this->containsPhrase($qNorm, 'uit10')
                || $this->containsPhrase($qNorm, 'freeship') || $this->containsPhrase($qNorm, 'book50k')) {
                return "Các mã giảm giá đang áp dụng tại Smart Bookstore:\n"
                    . "• UIT10 — Giảm 10% (tối đa 50.000 đ), không yêu cầu đơn tối thiểu\n"
                    . "• FREESHIP — Giảm 25.000 đ cho đơn từ 150.000 đ\n"
                    . "• BOOK50K — Giảm 50.000 đ cho đơn từ 300.000 đ\n"
                    . "Bạn nhập mã ở bước Thanh toán để được giảm trực tiếp nhé!";
            }
            if ($this->containsPhrase($qNorm, 'thanh toan') || $this->containsPhrase($qNorm, 'tra tien')
                || $this->containsPhrase($qNorm, 'vietqr') || $this->containsPhrase($qNorm, 'quet qr')
                || $this->containsPhrase($qNorm, 'ma qr') || $this->containsPhrase($qNorm, 'visa')
                || $this->containsPhrase($qNorm, 'mastercard') || $this->containsPhrase($qNorm, 'momo')
                || $this->containsPhrase($qNorm, 'vnpay') || $this->containsPhrase($qNorm, 'zalopay')
                || $this->containsPhrase($qNorm, 'cod')) {
                return "Smart Bookstore hiện hỗ trợ các phương thức thanh toán:\n"
                    . "• Tiền mặt khi nhận hàng (COD)\n"
                    . "• Quét mã QR (VietQR / App Ngân hàng — tự điền số tiền)\n"
                    . "• Thẻ quốc tế Visa & Mastercard\n"
                    . "• Ví điện tử MoMo, VNPAY / VNPAY-QR và ZaloPay\n"
                    . "Mẹo: Bạn có thể chọn riêng từng cuốn sách muốn thanh toán ngay trong giỏ hàng hoặc màn hình thanh toán.";
            }
            if ($this->containsPhrase($qNorm, 'giao hang') || $this->containsPhrase($qNorm, 'van chuyen')
                || $this->containsPhrase($qNorm, 'ship') || $this->containsPhrase($qNorm, 'theo doi don')
                || $this->containsPhrase($qNorm, 'tra cuu don') || $this->containsPhrase($qNorm, 'huy don')) {
                return "Thông tin giao hàng & phí ship tại Smart Bookstore:\n"
                    . "• Nội thành TP.HCM: 15.000 đ (giao nhanh 2 giờ +15.000 đ)\n"
                    . "• Ngoại thành TP.HCM: 22.000 đ (giao nhanh +20.000 đ)\n"
                    . "• Tỉnh / TP khác: 30.000 đ (giao nhanh +20.000 đ)\n"
                    . "• Phụ phí khối lượng: miễn phí 3 cuốn đầu, từ cuốn thứ 4 +3.000 đ/cuốn (tối đa 30.000 đ)\n"
                    . "• Miễn phí giao tiêu chuẩn cho đơn từ 250.000 đ (hoặc dùng mã FREESHIP giảm tối đa 25.000 đ cho đơn từ 150.000 đ).\n"
                    . "• Bạn có thể tra cứu hành trình tại mục \"Tra cứu đơn hàng\" hoặc hủy đơn khi đang \"Chờ xác nhận\" / \"Đang đóng gói\".";
            }
            if ($this->containsPhrase($qNorm, 'lien he') || $this->containsPhrase($qNorm, 'hotline')
                || $this->containsPhrase($qNorm, 'so dien thoai') || $this->containsPhrase($qNorm, 'sdt')
                || $this->containsPhrase($qNorm, 'dia chi') || $this->containsPhrase($qNorm, 'gio mo cua')
                || $this->containsPhrase($qNorm, 'o dau')) {
                return "Thông tin liên hệ Smart Bookstore:\n"
                    . "• Địa chỉ: 123 Đường Sách, Quận 1, TP.HCM\n"
                    . "• Hotline: 0988 123 456\n"
                    . "• Email: contact@smartbookstore.vn\n"
                    . "• Giờ mở cửa: 08:00 - 21:00 (Thứ 2 - Chủ nhật)";
            }
        }

        // 4. Xử lý tra cứu tồn kho (Hết hàng / Sắp hết hàng)
        if ($askOutOfStock) {
            $outBooks = [];
            $lowBooks = [];
            foreach ($books as $b) {
                $qty = (int)$b['stock_qty'];
                if ($qty === 0) {
                    $outBooks[] = $b;
                } elseif ($qty <= 5) {
                    $lowBooks[] = $b;
                }
            }
            usort($lowBooks, fn($a, $b) => (int)$a['stock_qty'] <=> (int)$b['stock_qty']);

            if ($askOnlyOut) {
                if (empty($outBooks)) {
                    return 'Hiện tại tất cả sách trong cửa hàng đều đang còn hàng!';
                }
                $lines = ['Các đầu sách hiện đang tạm hết hàng (tồn kho = 0):'];
                foreach ($outBooks as $b) {
                    $lines[] = $this->formatBookLine($b);
                }
                return implode("\n", $lines);
            }

            if (empty($outBooks) && empty($lowBooks)) {
                return 'Hiện tại kho ổn định, không có đầu sách nào hết hoặc sắp hết hàng!';
            }
            $lines = ['Tình hình sách hết / sắp hết hàng (≤ 5 cuốn) trong kho:'];
            foreach ($outBooks as $b) {
                $lines[] = $this->formatBookLine($b);
            }
            foreach ($lowBooks as $b) {
                $lines[] = $this->formatBookLine($b);
            }
            return implode("\n", $lines);
        }

        // 5. Loại bỏ cụm từ ý định đặc biệt & stop words để lấy từ khóa thực sự (tên sách, tác giả, chủ đề)
        $intentPhrases = [
            'ban chay nhat', 'ban chay', 'hot nhat', 'pho bien nhat', 'pho bien', 'mua nhieu nhat', 'mua nhieu',
            'danh gia cao nhat', 'danh gia cao', 'nhieu sao nhat', 'nhieu sao', '5 sao', 'review tot',
            'yeu thich nhat', 'yeu thich', 'hay nhat', 'tot nhat', 'dep nhat', 'moi nhat', 'moi ve', 'moi nhap',
            're nhat', 'thap nhat', 'it tien nhat', 'dat nhat', 'mac nhat', 'cao nhat', 'nhieu nhat',
            'con hang', 'co san', 'gia re', 'sach re',
            'gia bao nhieu', 'gia nhieu', 'bao nhieu tien', 'con khong', 'co ban khong',
            'cong nghe thong tin', 'ky nang song', 'khoa hoc', 'lich su', 'van hoc',
            'kinh te', 'thieu nhi', 'lap trinh', 'tri tue nhan tao', 'machine learning', 'hoc may',
        ];
        $residual = $cleaned;
        foreach ($intentPhrases as $ip) {
            if ($this->containsPhrase($residual, $ip)) {
                $residual = preg_replace('/(?:^|[^\p{L}\p{N}])' . preg_quote($ip, '/') . '(?:$|[^\p{L}\p{N}])/u', ' ', $residual);
            }
        }
        $residual = preg_replace('/\b\d+\b/u', ' ', (string)$residual); // bỏ số lượng "top 5"

        $rawTokens = preg_split('/[\s,.;:!?()"\'\/]+/u', (string)$residual, -1, PREG_SPLIT_NO_EMPTY);
        $tokens = [];
        foreach ($rawTokens as $t) {
            if (mb_strlen($t, 'UTF-8') < 2) {
                continue;
            }
            if (in_array($t, self::STOP_WORDS, true)) {
                continue;
            }
            $tokens[] = $t;
        }
        $tokens = array_values(array_unique($tokens));
        $keywordPhrase = implode(' ', $tokens);

        // Nhận diện ý định hỏi riêng về sách Trí tuệ nhân tạo (AI)
        $asksAI = preg_match('/(?:^|\s)(?:sach|ve|hoc|nhap mon|co ban)\s+ai(?:\s|$|[?!.,])/u', $qNorm) === 1
            || $this->containsPhrase($qNorm, 'tri tue nhan tao')
            || $this->containsPhrase($qNorm, 'machine learning')
            || $this->containsPhrase($qNorm, 'hoc may');
        // Nếu khách hỏi trực tiếp về AI/trí tuệ nhân tạo thì lọc chính xác theo chủ đề AI (không cộng điểm đại trà cho toàn bộ sách CNTT)
        if ($asksAI) {
            unset($categoryHits['Công nghệ thông tin']);
        }

        // Kiểm tra khách hỏi riêng một đầu sách/tác giả cụ thể nằm trong CATEGORY_KEYWORDS (VD: "Clean Code", "Nguyễn Nhật Ánh", "Python")
        $specificTopicOnly = false;
        if (!empty($tokens)) {
            $specificTopicOnly = true;
        }

        // Phát hiện ý định con trong Khoa học - Lịch sử (chỉ hỏi Lịch sử, không hỏi Vũ trụ/Khoa học)
        $asksHistoryOnly = $this->containsPhrase($qNorm, 'lich su')
            && !$this->containsPhrase($qNorm, 'khoa hoc')
            && !$this->containsPhrase($qNorm, 'vu tru');

        $hasSpecificFilter = !empty($categoryHits) || !empty($tokens) || $asksAI;
        $hasSortIntent = $askBestseller || $askTopRated || $askNewest || $askCheapest || $askMostExpensive;
        $hasAnyConstraint = $hasSpecificFilter || $minPrice !== null || $maxPrice !== null || $hasSortIntent || $askInStock;

        // 6. Chấm điểm từng cuốn sách
        $allMatchedNoPrice = [];
        $matchedWithPrice  = [];

        foreach ($books as $b) {
            if ($askInStock && (int)$b['stock_qty'] <= 0) {
                continue;
            }

            $titleNorm  = $this->normalizeText((string)($b['title'] ?? ''));
            $authorNorm = $this->normalizeText((string)($b['author'] ?? ''));
            $pubNorm    = $this->normalizeText((string)($b['publisher'] ?? ''));
            $catNorm    = $this->normalizeText((string)($b['category_name'] ?? ''));
            $descNorm   = $this->normalizeText((string)($b['description'] ?? ''));
            $titleLow   = mb_strtolower((string)($b['title'] ?? ''), 'UTF-8');
            $authorLow  = mb_strtolower((string)($b['author'] ?? ''), 'UTF-8');

            $score = 0.0;
            $strongHit = false;

            if ($hasSpecificFilter) {
                // Khớp chủ đề AI chuyên biệt
                if ($asksAI) {
                    if ($this->containsPhrase($titleNorm, 'tri tue nhan tao')) {
                        $score += 55;
                        $strongHit = true;
                    } elseif ($this->containsPhrase($descNorm, 'tri tue nhan tao')
                        || $this->containsPhrase($descNorm, 'hoc may')
                        || $this->containsPhrase($descNorm, 'machine learning')) {
                        $score += 26;
                        $strongHit = true;
                    }
                }

                // Khớp thể loại đã nhận diện từ câu hỏi
                if (!empty($categoryHits) && isset($categoryHits[$b['category_name'] ?? ''])) {
                    $score += 14 + $categoryHits[$b['category_name']];
                    $strongHit = true;
                }

                // Ưu tiên sách lịch sử thực sự khi khách hỏi riêng về lịch sử
                if ($asksHistoryOnly) {
                    if ($this->containsPhrase($titleNorm, 'lich su') || $this->containsPhrase($titleNorm, 'luoc su') || $this->containsPhrase($titleNorm, 'su luoc')) {
                        $score += 24;
                        $strongHit = true;
                    } elseif ($this->containsPhrase($descNorm, 'lich su')) {
                        $score += 10;
                    }
                }

                // Khớp cụm từ khóa chủ đề trong thể loại tương ứng
                foreach (array_keys($categoryHits) as $cName) {
                    foreach (self::CATEGORY_KEYWORDS[$cName] ?? [] as $kw) {
                        if ($this->containsPhrase($qNorm, $kw)) {
                            if ($this->containsPhrase($titleNorm, $kw)) {
                                $score += 18;
                                $strongHit = true;
                            } elseif ($this->containsPhrase($authorNorm, $kw)) {
                                $score += 22;
                                $strongHit = true;
                            } elseif ($this->containsPhrase($descNorm, $kw)) {
                                $score += 8;
                            }
                        }
                    }
                }

                // Khớp cụm từ khóa trực tiếp (tên sách / tác giả / NXB)
                $phraseMatched = false;
                if ($keywordPhrase !== '' && mb_strlen($keywordPhrase, 'UTF-8') >= 3) {
                    if ($this->containsPhrase($titleNorm, $keywordPhrase)) {
                        $score += 55;
                        $strongHit = true;
                        $phraseMatched = true;
                    } elseif ($this->containsPhrase($authorNorm, $keywordPhrase)) {
                        $score += 50;
                        $strongHit = true;
                        $phraseMatched = true;
                    } elseif ($this->containsPhrase($pubNorm, $keywordPhrase)) {
                        $score += 25;
                        $strongHit = true;
                        $phraseMatched = true;
                    } elseif ($this->containsPhrase($descNorm, $keywordPhrase)) {
                        $score += 16;
                        $strongHit = true;
                        $phraseMatched = true;
                    }
                }

                // Khớp từng từ khóa theo ranh giới từ (word boundary)
                $tokenHits = 0;
                $primaryTokenHits = 0;
                foreach ($tokens as $tok) {
                    if ($tok === 'ai' && !$asksAI) {
                        continue;
                    }
                    $tokLen = mb_strlen($tok, 'UTF-8');
                    $hitHere = false;
                    if ($this->containsPhrase($titleNorm, $tok)) {
                        $score += ($tokLen >= 3) ? 12 : 7;
                        $hitHere = true;
                        $primaryTokenHits++;
                        $strongHit = true;
                    }
                    if ($this->containsPhrase($authorNorm, $tok)) {
                        $score += ($tokLen >= 3) ? 14 : 7;
                        $hitHere = true;
                        $primaryTokenHits++;
                        $strongHit = true;
                    }
                    if ($this->containsPhrase($pubNorm, $tok)) {
                        $score += ($tokLen >= 3) ? 8 : 4;
                        $hitHere = true;
                        $primaryTokenHits++;
                    }
                    if ($this->containsPhrase($catNorm, $tok)) {
                        $score += 6;
                        $hitHere = true;
                    }
                    // Trong mô tả chỉ chấp nhận từ >= 3 ký tự để tránh nhiễu từ ngắn ("an", "co", "di"...)
                    if (!$hitHere && $tokLen >= 3 && $this->containsPhrase($descNorm, $tok)) {
                        $score += 4;
                        $hitHere = true;
                    }
                    if ($hitHere) {
                        $tokenHits++;
                    }
                }

                // Thưởng nếu khớp chính xác có dấu tiếng Việt trong tên sách / tác giả
                if (mb_strlen($qLower, 'UTF-8') >= 3) {
                    if (mb_strpos($titleLow, $qLower, 0, 'UTF-8') !== false) {
                        $score += 18;
                    } elseif (mb_strpos($authorLow, $qLower, 0, 'UTF-8') !== false) {
                        $score += 15;
                    }
                }

                // Thưởng lớn khi khớp đủ mọi từ khóa
                if (count($tokens) >= 2 && $tokenHits === count($tokens)) {
                    $score += 18;
                }

                // Chặn nhiễu: nếu khách gõ cụm từ tự do (không khớp thể loại/AI) và có >= 2 từ khóa
                // mà không khớp cụm đầy đủ lẫn không đạt tối thiểu 50% từ khóa chính -> bỏ qua!
                if (empty($categoryHits) && !$asksAI && !$phraseMatched && count($tokens) >= 2) {
                    $minNeeded = (int)ceil(count($tokens) / 2);
                    if ($tokenHits < $minNeeded || $primaryTokenHits === 0) {
                        continue;
                    }
                }
                if (empty($categoryHits) && !$asksAI && !$strongHit && $score < 8) {
                    continue;
                }

                if ($score <= 0) {
                    continue;
                }
            } elseif ($hasAnyConstraint) {
                $score = 1.0;
            } else {
                continue;
            }

            // Ưu tiên nhẹ sách còn hàng khi khách tìm theo chủ đề chung
            $inStockBonus = ((int)$b['stock_qty'] > 0) ? 0.5 : 0.0;
            $item = ['book' => $b, 'score' => $score + $inStockBonus];
            $allMatchedNoPrice[] = $item;

            if ($this->matchesPrice($b, $minPrice, $maxPrice)) {
                $matchedWithPrice[] = $item;
            }
        }

        // 7. Sắp xếp kết quả theo ý định
        $sortFn = function (array $a, array $b) use ($askCheapest, $askMostExpensive, $askBestseller, $askTopRated, $askNewest, $hasSpecificFilter): int {
            $ba = $a['book'];
            $bb = $b['book'];

            if ($hasSpecificFilter && abs($b['score'] - $a['score']) >= 4.0) {
                return $b['score'] <=> $a['score'];
            }
            if ($askCheapest) {
                return (float)$ba['price'] <=> (float)$bb['price'];
            }
            if ($askMostExpensive) {
                return (float)$bb['price'] <=> (float)$ba['price'];
            }
            if ($askBestseller) {
                $cmp = (int)($bb['total_sold'] ?? 0) <=> (int)($ba['total_sold'] ?? 0);
                return $cmp !== 0 ? $cmp : ($b['score'] <=> $a['score']);
            }
            if ($askTopRated) {
                $cmp = (float)($bb['avg_rating'] ?? 0) <=> (float)($ba['avg_rating'] ?? 0);
                if ($cmp !== 0) return $cmp;
                return (int)($bb['review_count'] ?? 0) <=> (int)($ba['review_count'] ?? 0);
            }
            if ($askNewest) {
                return (int)$bb['book_id'] <=> (int)$ba['book_id'];
            }
            $cmp = $b['score'] <=> $a['score'];
            if ($cmp !== 0) return $cmp;
            return (int)($bb['total_sold'] ?? 0) <=> (int)($ba['total_sold'] ?? 0);
        };

        usort($matchedWithPrice, $sortFn);
        usort($allMatchedNoPrice, $sortFn);

        // Cắt bớt các kết quả quá yếu so với kết quả khớp nhất (loại bỏ sách không liên quan dính 1 từ lẻ)
        if ($hasSpecificFilter && !$askCheapest && !$askMostExpensive && !$askBestseller && !$askTopRated && !$askNewest) {
            if (!empty($matchedWithPrice)) {
                $topScore = $matchedWithPrice[0]['score'];
                if ($topScore >= 28) {
                    $threshold = max(22.0, $topScore * 0.55);
                    $matchedWithPrice = array_values(array_filter(
                        $matchedWithPrice,
                        fn($it) => $it['score'] >= $threshold
                    ));
                }
            }
            if (!empty($allMatchedNoPrice)) {
                $topAll = $allMatchedNoPrice[0]['score'];
                if ($topAll >= 28) {
                    $thresholdAll = max(22.0, $topAll * 0.55);
                    $allMatchedNoPrice = array_values(array_filter(
                        $allMatchedNoPrice,
                        fn($it) => $it['score'] >= $thresholdAll
                    ));
                }
            }
        }

        // 8. Xây dựng câu trả lời đúng trọng tâm
        $priceText = $this->describePriceRange($minPrice, $maxPrice);
        $catText = !empty($categoryHits) ? array_key_first($categoryHits) : '';

        if (!empty($matchedWithPrice)) {
            $top = array_slice($matchedWithPrice, 0, $limit);
            $header = 'Dựa trên yêu cầu của bạn, Smart Bookstore gợi ý:';
            if ($asksAI) {
                $header = 'Các đầu sách liên quan đến Trí tuệ nhân tạo (AI)' . ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($askCheapest) {
                $header = $catText ? "Các sách {$catText} giá rẻ nhất" : 'Các đầu sách giá rẻ nhất tại cửa hàng';
                $header .= ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($askMostExpensive) {
                $header = $catText ? "Các sách {$catText} giá cao nhất" : 'Các đầu sách giá cao nhất tại cửa hàng';
                $header .= ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($askBestseller) {
                $header = $catText ? "Các sách {$catText} bán chạy nhất" : 'Top sách bán chạy nhất tại cửa hàng';
                $header .= ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($askTopRated) {
                $header = $catText ? "Các sách {$catText} được đánh giá cao nhất" : 'Các sách được đánh giá cao nhất';
                $header .= ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($askNewest) {
                $header = 'Các đầu sách mới nhất' . ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($specificTopicOnly && $keywordPhrase !== '' && !empty($matchedWithPrice) && $matchedWithPrice[0]['score'] >= 45) {
                $header = "Kết quả phù hợp với \"{$query}\"" . ($priceText ? " ({$priceText})" : '') . ':';
            } elseif ($catText && $priceText) {
                $header = "Gợi ý sách {$catText} {$priceText}:";
            } elseif ($priceText && empty($tokens)) {
                $header = "Các đầu sách có giá {$priceText}:";
            } elseif ($catText) {
                $header = "Gợi ý sách thuộc chủ đề {$catText}:";
            } elseif ($keywordPhrase !== '') {
                $header = "Kết quả phù hợp với \"{$query}\"" . ($priceText ? " ({$priceText})" : '') . ':';
            }

            $lines = [$header];
            foreach ($top as $item) {
                $lines[] = $this->formatBookLine($item['book'], $askBestseller);
            }
            if (count($matchedWithPrice) > $limit) {
                $lines[] = "\n(Còn " . (count($matchedWithPrice) - $limit) . " đầu sách khác phù hợp — bạn có thể nói rõ hơn về tác giả hoặc tầm giá để thu hẹp kết quả.)";
            }
            return implode("\n", $lines);
        }

        // Trường hợp có sách đúng chủ đề nhưng KHÔNG nằm trong khoảng giá khách yêu cầu -> báo rõ trung thực!
        $topicLabel = $catText !== '' ? $catText : $keywordPhrase;
        if ($priceText !== '' && $topicLabel !== '' && !empty($allMatchedNoPrice)) {
            $cheapestAlt = $allMatchedNoPrice;
            usort($cheapestAlt, fn($a, $b) => (float)$a['book']['price'] <=> (float)$b['book']['price']);
            $topAlt = array_slice($cheapestAlt, 0, 3);
            $lines = ["Hiện chưa có sách \"{$topicLabel}\" nào có giá {$priceText}. Bạn có thể tham khảo các sách {$topicLabel} có giá gần nhất:"];
            foreach ($topAlt as $item) {
                $lines[] = $this->formatBookLine($item['book']);
            }
            return implode("\n", $lines);
        }

        // Trường hợp khoảng giá không khớp sách nào (VD: "sách dưới 10k")
        if ($priceText !== '') {
            $cheapestAll = $books;
            usort($cheapestAll, fn($a, $b) => (float)$a['price'] <=> (float)$b['price']);
            $tip = '';
            if (!empty($cheapestAll)) {
                $minBook = $cheapestAll[0];
                $tip = "\nGợi ý: Cuốn sách giá mềm nhất hiện tại là {$minBook['title']} (" . format_vnd($minBook['price']) . ") — bạn thử hỏi \"sách dưới 100k\" nhé!";
            }
            return "Hiện cửa hàng chưa có đầu sách nào có giá {$priceText}." . $tip;
        }

        // Trường hợp không nhận diện được sách/chủ đề
        return "Mình chưa tìm thấy đầu sách phù hợp với \"{$query}\".\n"
            . "Bạn thử hỏi cụ thể hơn nhé, ví dụ:\n"
            . "• \"Gợi ý sách lập trình dưới 200k\"\n"
            . "• \"Sách kinh tế bán chạy\"\n"
            . "• \"Sách của Nguyễn Nhật Ánh\"\n"
            . "• \"Sách dưới 100k\"\n"
            . "• \"Sách nào đang hết / sắp hết hàng?\"";
    }
}
