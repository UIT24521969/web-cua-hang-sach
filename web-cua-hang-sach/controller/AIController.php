<?php
require_once 'config/db_connect.php';

class AIController {
    private $pdo;

    private $apiKey = 'AQ.Ab8RN6KLL6aIJfJcmRxZF2gWXVx4lEHf0Po6aw8IBGm1uTJ7_Q';

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function chat() {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json');

        $input = json_decode(file_get_contents('php://input'), true);
        $userMessage = isset($input['message']) ? trim($input['message']) : '';

        if (empty($userMessage)) {
            echo json_encode(['status' => 'error', 'reply' => 'Vui lòng nhập câu hỏi!']);
            exit();
        }

        
        $stmt = $this->pdo->query("SELECT title, author, price, description FROM books LIMIT 10");
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $contextData = "Danh sách sách hiện có tại cửa hàng:\n";
        foreach ($books as $b) {
            $contextData .= "- {$b['title']} (Tác giả: {$b['author']}, Giá: " . number_format($b['price']) . "đ): {$b['description']}\n";
        }

        $prompt = "Bạn là Trợ lý AI tư vấn sách của cửa hàng BookStore. "
                . "Hãy trả lời ngắn gọn, thân thiện và tư vấn dựa trên danh sách sách sau:\n\n"
                . $contextData . "\n"
                . "Khách hàng hỏi: " . $userMessage;

        
        $modelsList = [
            'gemini-2.0-flash-lite-preview-02-05',
            'gemini-2.0-flash',
            'gemini-1.5-flash-8b',
            'gemini-1.5-flash'
        ];

        $aiReply = null;
        $lastError = '';

        foreach ($modelsList as $modelName) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key=" . $this->apiKey;

            $payload = [
                "contents" => [
                    ["parts" => [["text" => $prompt]]]
                ]
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);

            $response = curl_exec($ch);
            curl_close($ch);

            if ($response) {
                $result = json_decode($response, true);
                if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                    $aiReply = $result['candidates'][0]['content']['parts'][0]['text'];
                    break; 
                } elseif (isset($result['error']['message'])) {
                    $lastError = $result['error']['message'];
                }
            }
        }

        if ($aiReply) {
            echo json_encode(['status' => 'success', 'reply' => $aiReply]);
        } else {
            echo json_encode(['status' => 'error', 'reply' => 'Hệ thống AI hiện đang quá tải lượt gọi. Vui lòng bấm gửi lại sau vài giây!']);
        }
        exit();
    }
}
?>