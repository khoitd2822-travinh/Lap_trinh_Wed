$(function () {
    let lang = 'vi';
    let isSending = false;
    let handedToStaff = false;
    let renderedCount = 0;
    let pollTimer = null;
    const API_URL = 'api/chat.php';

    const i18n = {
        vi: {
            title: 'Trợ lý Hương Việt',
            langBtn: 'EN',
            placeholder: 'Nhập tin nhắn...',
            send: 'Gửi',
            welcome: 'Xin chào! Mình là trợ lý ảo của <strong>Nhà hàng Hương Việt</strong>. Mình có thể giúp gì cho bạn hôm nay?',
            typing: 'Đang trả lời...',
            staffLabel: 'Nhân viên',
            staffBanner: 'Đang chờ nhân viên hỗ trợ trực tiếp. Tin nhắn của bạn đã được chuyển tới nhân viên.',
            errorPrefix: '⚠️ ',
            networkError: 'Không kết nối được tới máy chủ. Bạn vui lòng thử lại.',
            quick: [
                { label: 'Tư vấn món', text: 'Tư vấn món ngon' },
                { label: 'Món chay', text: 'Món chay có gì?' },
                { label: 'Khuyến mãi', text: 'Hiện có khuyến mãi gì?' },
                { label: 'Đặt bàn', text: 'Tôi muốn đặt bàn' },
                { label: 'Gặp nhân viên', text: 'Gặp nhân viên' }
            ]
        },
        en: {
            title: 'Huong Viet Assistant',
            langBtn: 'VI',
            placeholder: 'Type a message...',
            send: 'Send',
            welcome: 'Hello! I am the virtual assistant of <strong>Huong Viet Restaurant</strong>. How can I help you today?',
            typing: 'Typing...',
            staffLabel: 'Staff',
            staffBanner: 'Connected to staff support queue. A staff member will reply to you shortly.',
            errorPrefix: '⚠️ ',
            networkError: 'Could not reach the server. Please try again.',
            quick: [
                { label: 'Recommend dishes', text: 'Recommend some dishes' },
                { label: 'Vegetarian', text: 'Any vegetarian dishes?' },
                { label: 'Promotions', text: 'Any current promotions?' },
                { label: 'Book a table', text: 'I want to book a table' },
                { label: 'Talk to staff', text: 'Talk to staff' }
            ]
        }
    };

    function escapeHtml(text) {
        return $('<div>').text(text).html();
    }

    function formatBotText(text) {
        // Escape trước để chống XSS, sau đó mới định dạng **in đậm** và xuống dòng
        return escapeHtml(text)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\n/g, '<br>');
    }

    function scrollToBottom() {
        const body = $('#chat-body')[0];
        if (body) {
            body.scrollTop = body.scrollHeight;
        }
    }

    function applyLanguage(newLang) {
        lang = newLang === 'en' ? 'en' : 'vi';
        const t = i18n[lang];
        $('#chat-title').text(t.title);
        $('#chat-lang').text(t.langBtn);
        $('#chat-input').attr('placeholder', t.placeholder);
        $('#chat-send').text(t.send);
        $('#chat-welcome').html(t.welcome);

        const quickHtml = t.quick
            .map(q => `<button type="button" class="chat-quick-btn" data-text="${escapeHtml(q.text)}">${escapeHtml(q.label)}</button>`)
            .join('');
        $('#chat-quick-replies').html(quickHtml);
    }

    function addMessage(text, sender, extraClass) {
        let content;
        if (sender === 'staff') {
            content = `<span class="chat-sender-badge">${escapeHtml(i18n[lang].staffLabel)}</span>` + formatBotText(text);
        } else if (sender === 'bot') {
            content = formatBotText(text);
        } else {
            content = escapeHtml(text);
        }
        const cls = extraClass ? `chat-msg ${sender} ${extraClass}` : `chat-msg ${sender}`;
        const $el = $(`<div class="${cls}">${content}</div>`);
        $('#chat-body').append($el);
        scrollToBottom();
        return $el;
    }

    function updateStaffState(isHanded) {
        handedToStaff = Boolean(isHanded);
        $('#chat-staff-banner').remove();
        if (handedToStaff) {
            $('#chat-body').prepend(`<div id="chat-staff-banner" class="chat-staff-banner">${escapeHtml(i18n[lang].staffBanner)}</div>`);
            if (!pollTimer) {
                pollTimer = setInterval(function () {
                    if (!isSending) {
                        syncHistory();
                    }
                }, 5000);
            }
        } else if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function setBusy(busy) {
        isSending = busy;
        $('#chat-input').prop('disabled', busy);
        $('#chat-send').prop('disabled', busy);
    }

    function sendUserMessage(text) {
        const msg = String(text || '').trim();
        if (!msg || isSending) return;

        addMessage(msg, 'customer');
        renderedCount += 1;
        $('#chat-input').val('');
        setBusy(true);

        const $typing = handedToStaff ? $() : addMessage(i18n[lang].typing, 'bot', 'chat-typing');

        $.ajax({
            url: API_URL,
            method: 'POST',
            contentType: 'application/json; charset=UTF-8',
            dataType: 'json',
            data: JSON.stringify({ action: 'send', message: msg, lang: lang })
        })
            .done(function (res) {
                $typing.remove();
                if (!res || !res.ok) {
                    const errText = (res && res.error) ? res.error : i18n[lang].networkError;
                    addMessage(i18n[lang].errorPrefix + errText, 'bot');
                    return;
                }
                if (typeof res.handed_to_staff !== 'undefined') {
                    updateStaffState(res.handed_to_staff);
                }
                if (res.reply) {
                    addMessage(res.reply, 'bot');
                    renderedCount += 1;
                }
            })
            .fail(function (xhr) {
                $typing.remove();
                const errText = (xhr.responseJSON && xhr.responseJSON.error)
                    ? xhr.responseJSON.error
                    : i18n[lang].networkError;
                addMessage(i18n[lang].errorPrefix + errText, 'bot');
            })
            .always(function () {
                setBusy(false);
                $('#chat-input').trigger('focus');
            });
    }

    function syncHistory() {
        $.getJSON(API_URL, { action: 'history', lang: lang })
            .done(function (res) {
                if (!res || !res.ok) return;
                if (Array.isArray(res.messages) && res.messages.length > renderedCount) {
                    const newMsgs = res.messages.slice(renderedCount);
                    newMsgs.forEach(function (m) {
                        addMessage(m.content, m.sender);
                    });
                    renderedCount = res.messages.length;
                }
                if (typeof res.handed_to_staff !== 'undefined' && Boolean(res.handed_to_staff) !== handedToStaff) {
                    updateStaffState(res.handed_to_staff);
                }
            });
    }

    function loadHistory() {
        $.getJSON(API_URL, { action: 'history', lang: lang })
            .done(function (res) {
                if (!res || !res.ok) return;
                if (res.language === 'en' || res.language === 'vi') {
                    applyLanguage(res.language);
                }
                if (Array.isArray(res.messages) && res.messages.length > 0) {
                    res.messages.forEach(function (m) {
                        addMessage(m.content, m.sender);
                    });
                    renderedCount = res.messages.length;
                }
                updateStaffState(res.handed_to_staff);
            });
    }

    // Đóng / mở khung chat
    $('#chat-toggle').on('click', function () {
        $('#chat-panel').toggleClass('d-none');
        if (!$('#chat-panel').hasClass('d-none')) {
            scrollToBottom();
            $('#chat-input').trigger('focus');
        }
    });
    $('#chat-close').on('click', function () {
        $('#chat-panel').addClass('d-none');
    });

    // Đổi ngôn ngữ VI / EN và đồng bộ với server
    $('#chat-lang').on('click', function () {
        const nextLang = lang === 'vi' ? 'en' : 'vi';
        applyLanguage(nextLang);
        $.ajax({
            url: API_URL,
            method: 'POST',
            contentType: 'application/json; charset=UTF-8',
            dataType: 'json',
            data: JSON.stringify({ action: 'lang', lang: nextLang })
        });
    });

    // Bấm nút gợi ý nhanh
    $(document).on('click', '.chat-quick-btn', function () {
        sendUserMessage($(this).data('text'));
    });

    // Gửi tin nhắn bằng form
    $('#chat-form').on('submit', function (e) {
        e.preventDefault();
        sendUserMessage($('#chat-input').val());
    });

    applyLanguage(lang);
    loadHistory();
});