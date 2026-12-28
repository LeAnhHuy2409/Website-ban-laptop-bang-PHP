<?php
/**
 * Cấu hình tích hợp AI bên ngoài (Gemini / OpenAI) cho Chatbot tư vấn LaptopStore.
 *
 * Cách kích hoạt nhanh:
 * 1. Điền API Key của Gemini (lấy tại https://aistudio.google.com/apikey)
 *    hoặc OpenAI (lấy tại https://platform.openai.com/api-keys) vào bên dưới,
 *    HOẶC đặt biến môi trường GEMINI_API_KEY / OPENAI_API_KEY.
 * 2. AI_PROVIDER hỗ trợ:
 *    - 'auto'   : Tự động dùng Gemini nếu có GEMINI_API_KEY, ngược lại dùng OpenAI.
 *    - 'gemini' : Bắt buộc dùng Google Gemini API.
 *    - 'openai' : Bắt buộc dùng OpenAI Chat Completions API.
 */

if (is_file(__DIR__ . '/ai_config.local.php')) {
    require_once __DIR__ . '/ai_config.local.php';
}

if (!defined('AI_PROVIDER')) {
    define('AI_PROVIDER', getenv('AI_PROVIDER') ?: 'auto');
}

if (!defined('AI_GEMINI_API_KEY')) {
    define('AI_GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
}

if (!defined('AI_GEMINI_MODEL')) {
    define('AI_GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite');
}

if (!defined('AI_OPENAI_API_KEY')) {
    define('AI_OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');
}

if (!defined('AI_OPENAI_MODEL')) {
    define('AI_OPENAI_MODEL', getenv('OPENAI_MODEL') ?: 'gpt-4o-mini');
}

if (!defined('AI_REQUEST_TIMEOUT')) {
    define('AI_REQUEST_TIMEOUT', 25);
}

if (!defined('AI_MAX_HISTORY_TURNS')) {
    define('AI_MAX_HISTORY_TURNS', 8);
}

if (!defined('AI_RATE_LIMIT_SECONDS')) {
    define('AI_RATE_LIMIT_SECONDS', 1);
}
