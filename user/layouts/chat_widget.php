<?php
require_once __DIR__ . '/../../includes/ai_service.php';
$custId = get_logged_in_customer_id($conn);
$aiLoggedIn = $custId > 0;
$aiProviderState = ai_resolve_provider_config();
$aiIsConfigured = !empty($aiProviderState['ok']);
$aiSavedHistory = ($aiLoggedIn && isset($_SESSION['ai_chat_history']) && is_array($_SESSION['ai_chat_history']))
    ? array_values($_SESSION['ai_chat_history'])
    : [];
$aiHistoryJson = json_encode(
    $aiSavedHistory,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
if ($aiHistoryJson === false) {
    $aiHistoryJson = '[]';
}
?>
<div class="ai-chat-widget" id="aiChatWidget">
    <button type="button" class="ai-chat-launcher" id="aiChatLauncher" aria-expanded="false" aria-controls="aiChatPanel">
        <span class="ai-launcher-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
        </span>
        <span class="ai-launcher-text">Tư vấn AI</span>
    </button>

    <section class="ai-chat-panel" id="aiChatPanel" aria-label="Chatbot AI tư vấn LaptopStore" hidden>
        <header class="ai-chat-header">
            <div class="ai-chat-title-wrap">
                <span class="ai-chat-avatar" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
                </span>
                <div>
                    <h3 class="ai-chat-title">Trợ lý AI LaptopStore</h3>
                    <p class="ai-chat-subtitle">
                        <?php
                        if (!$aiLoggedIn) {
                            echo 'Đăng nhập để sử dụng tư vấn AI';
                        } elseif ($aiIsConfigured) {
                            echo 'Tư vấn cấu hình &amp; chọn laptop 24/7';
                        } else {
                            echo 'Chưa cấu hình API Key AI';
                        }
                        ?>
                    </p>
                </div>
            </div>
            <div class="ai-chat-header-actions">
                <?php if ($aiLoggedIn): ?>
                    <button type="button" class="ai-header-icon-btn" id="aiChatResetBtn" title="Cuộc trò chuyện mới" aria-label="Cuộc trò chuyện mới">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    </button>
                <?php endif; ?>
                <button type="button" class="ai-header-icon-btn" id="aiChatCloseBtn" title="Thu gọn" aria-label="Thu gọn hộp thoại AI">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
        </header>

        <?php if ($aiLoggedIn): ?>
            <div class="ai-chat-messages" id="aiChatMessages" aria-live="polite"></div>

            <div class="ai-chat-suggestions" id="aiChatSuggestions">
                <button type="button" class="ai-suggestion-chip" data-prompt="Tư vấn laptop gaming tầm 20 - 30 triệu">Gaming 20–30tr</button>
                <button type="button" class="ai-suggestion-chip" data-prompt="Tìm laptop văn phòng học tập dưới 20 triệu">Văn phòng &lt;20tr</button>
                <button type="button" class="ai-suggestion-chip" data-prompt="Nên chọn MacBook Air M2 hay MacBook Pro M3?">So sánh MacBook</button>
                <button type="button" class="ai-suggestion-chip" data-prompt="Gợi ý laptop đồ họa có card RTX 4060">Đồ họa RTX 4060</button>
            </div>

            <form class="ai-chat-form" id="aiChatForm">
                <input type="text" id="aiChatInput" class="ai-chat-input" maxlength="500" placeholder="Hỏi nhu cầu, tầm giá, cấu hình..." autocomplete="off" />
                <button type="submit" class="ai-chat-send-btn" id="aiChatSendBtn" aria-label="Gửi tin nhắn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                </button>
            </form>
        <?php else: ?>
            <div class="ai-chat-guest-gate">
                <div class="alert alert-warning" style="margin-bottom:0;width:100%;">
                    Vui lòng đăng nhập tài khoản để sử dụng chức năng tư vấn AI.
                </div>
                <p>Chỉ khách hàng đã đăng nhập tài khoản mới có thể trò chuyện với trợ lý AI tư vấn laptop của LaptopStore.</p>
                <div class="ai-guest-actions">
                    <a href="index.php?mod=customer&act=login" class="btn btn-primary btn-sm">Đăng nhập</a>
                    <a href="index.php?mod=customer&act=register" class="btn btn-outline btn-sm">Đăng ký tài khoản</a>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
(function() {
    var widget = document.getElementById('aiChatWidget');
    var launcher = document.getElementById('aiChatLauncher');
    var panel = document.getElementById('aiChatPanel');
    var closeBtn = document.getElementById('aiChatCloseBtn');
    var resetBtn = document.getElementById('aiChatResetBtn');
    var messagesEl = document.getElementById('aiChatMessages');
    var suggestionsEl = document.getElementById('aiChatSuggestions');
    var form = document.getElementById('aiChatForm');
    var input = document.getElementById('aiChatInput');
    var sendBtn = document.getElementById('aiChatSendBtn');
    if (!widget || !launcher || !panel) return;

    var initialHistory = <?php echo $aiHistoryJson; ?>;
    var isSending = false;
    var storageKey = 'laptopstore_ai_chat_open';

    function setOpenState(open) {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        widget.classList.toggle('is-open', open);
        try {
            sessionStorage.setItem(storageKey, open ? '1' : '0');
        } catch (e) {}
        if (open && messagesEl) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
        if (open && input) {
            setTimeout(function() { input.focus(); }, 50);
        }
    }

    launcher.addEventListener('click', function() {
        setOpenState(panel.hidden);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            setOpenState(false);
        });
    }

    try {
        if (sessionStorage.getItem(storageKey) === '1') {
            setOpenState(true);
        }
    } catch (e) {}

    if (!messagesEl || !form || !input) return;

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatAiReply(rawText) {
        var escaped = escapeHtml(String(rawText || ''));
        escaped = escaped.replace(
            /\[([^\]]+)\]\((index\.php\?mod=product&amp;act=detail&amp;id=\d+)\)/g,
            '<a class="ai-inline-link" href="$2">$1</a>'
        );
        escaped = escaped.replace(/(^|\n)([ \t]*)[*\-]\s+/g, '$1$2• ');
        escaped = escaped.replace(/\*\*([^\n]+?)\*\*/g, '<strong>$1</strong>');
        escaped = escaped.replace(/\*([^*\n]+?)\*/g, '<em>$1</em>');
        return escaped.replace(/\n/g, '<br>');
    }

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function renderWelcome() {
        var row = document.createElement('div');
        row.className = 'ai-msg-row ai-msg-bot';
        row.innerHTML =
            '<div class="ai-msg-bubble">' +
                'Xin chào! Mình là trợ lý AI của <strong>LaptopStore</strong>. Bạn đang cần tìm laptop cho nhu cầu gì (học tập, văn phòng, gaming, đồ họa) và tầm giá khoảng bao nhiêu?' +
            '</div>';
        messagesEl.appendChild(row);
    }

    function appendMessage(role, text, products, isError) {
        var row = document.createElement('div');
        row.className = 'ai-msg-row ' + (role === 'user' ? 'ai-msg-user' : 'ai-msg-bot');

        var bubble = document.createElement('div');
        bubble.className = 'ai-msg-bubble' + (isError ? ' is-error' : '');
        if (role === 'user') {
            bubble.innerHTML = escapeHtml(text).replace(/\n/g, '<br>');
        } else {
            bubble.innerHTML = formatAiReply(text);
        }
        row.appendChild(bubble);

        if (role !== 'user' && Array.isArray(products) && products.length > 0) {
            var cardsWrap = document.createElement('div');
            cardsWrap.className = 'ai-product-cards';
            products.forEach(function(p) {
                var card = document.createElement('a');
                card.className = 'ai-product-mini';
                card.href = p.url || ('index.php?mod=product&act=detail&id=' + p.id);
                var stockLabel = Number(p.stock) > 0 ? 'Còn hàng' : 'Hết hàng';
                card.innerHTML =
                    '<img src="' + escapeHtml(p.photo) + '" alt="' + escapeHtml(p.name) + '" />' +
                    '<div class="ai-product-mini-info">' +
                        '<div class="ai-product-mini-name">' + escapeHtml(p.name) + '</div>' +
                        '<div class="ai-product-mini-meta">' +
                            '<span class="ai-product-mini-price">' + escapeHtml(p.priceFormatted) + '</span>' +
                            '<span class="ai-product-mini-stock">' + escapeHtml(stockLabel) + '</span>' +
                        '</div>' +
                    '</div>';
                cardsWrap.appendChild(card);
            });
            row.appendChild(cardsWrap);
        }

        messagesEl.appendChild(row);
        scrollToBottom();
    }

    function showTyping() {
        var row = document.createElement('div');
        row.className = 'ai-msg-row ai-msg-bot';
        row.id = 'aiTypingIndicator';
        row.innerHTML = '<div class="ai-msg-bubble ai-typing"><span></span><span></span><span></span></div>';
        messagesEl.appendChild(row);
        scrollToBottom();
    }

    function removeTyping() {
        var el = document.getElementById('aiTypingIndicator');
        if (el && el.parentNode) {
            el.parentNode.removeChild(el);
        }
    }

    function renderInitialMessages() {
        messagesEl.innerHTML = '';
        renderWelcome();
        if (Array.isArray(initialHistory) && initialHistory.length > 0) {
            initialHistory.forEach(function(turn) {
                if (!turn || !turn.content) return;
                appendMessage(turn.role === 'user' ? 'user' : 'assistant', turn.content, turn.products || []);
            });
            if (suggestionsEl) suggestionsEl.style.display = 'none';
        } else if (suggestionsEl) {
            suggestionsEl.style.display = 'flex';
        }
        scrollToBottom();
    }

    function setBusy(busy) {
        isSending = busy;
        input.disabled = busy;
        if (sendBtn) sendBtn.disabled = busy;
    }

    function sendPrompt(text) {
        var msg = String(text || '').trim();
        if (!msg || isSending) return;

        if (suggestionsEl) suggestionsEl.style.display = 'none';
        appendMessage('user', msg);
        input.value = '';
        setBusy(true);
        showTyping();

        fetch('index.php?mod=ai&act=chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ message: msg })
        })
        .then(function(res) {
            return res.json().catch(function() {
                return { ok: false, error: 'Phản hồi máy chủ không hợp lệ.' };
            });
        })
        .then(function(data) {
            removeTyping();
            if (data && data.ok) {
                appendMessage('assistant', data.reply, data.products || []);
            } else if (data && data.requireLogin && data.redirect) {
                window.location.href = data.redirect;
            } else {
                appendMessage('assistant', (data && data.error) ? data.error : 'Không thể xử lý yêu cầu lúc này.', [], true);
            }
        })
        .catch(function() {
            removeTyping();
            appendMessage('assistant', 'Mất kết nối tới máy chủ, vui lòng thử lại sau.', [], true);
        })
        .finally(function() {
            setBusy(false);
            input.focus();
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (isSending) return;
            fetch('index.php?mod=ai&act=reset', {
                method: 'POST',
                credentials: 'same-origin'
            })
            .then(function() {
                initialHistory = [];
                renderInitialMessages();
            })
            .catch(function() {});
        });
    }

    if (suggestionsEl) {
        suggestionsEl.addEventListener('click', function(e) {
            var chip = e.target && e.target.closest ? e.target.closest('.ai-suggestion-chip') : null;
            if (!chip) return;
            sendPrompt(chip.getAttribute('data-prompt') || chip.textContent);
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        sendPrompt(input.value);
    });

    renderInitialMessages();
})();
</script>
