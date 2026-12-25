$(function () {
    let lang = 'vi';
    let isSending = false;
    let oldestId = 0;
    let newestId = 0;
    let draftUiVersion = 0;
    let pendingGuestChat = false;
    const $panel = $('#chat-panel');
    const API_URL = $panel.data('api-url');
    const csrf = String($panel.data('csrf'));

    const i18n = {
        vi: {
            title: 'Trợ lý Hương Việt',
            langBtn: 'EN',
            placeholder: 'Nhập tin nhắn...',
            send: 'Gửi',
            welcome: 'Xin chào! Mình là trợ lý ảo của <strong>Nhà hàng Hương Việt</strong>. Mình có thể giúp gì cho bạn hôm nay?',
            typing: 'Đang trả lời...',
            staffLabel: 'Nhân viên',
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

        const quick = t.quick.slice();
        if (Number($panel.data('signed-in')) === 1) {
            quick.push({ label: lang === 'en' ? 'Sync conversation' : 'Đồng bộ cuộc trò chuyện', text: '__sync_guest_booking__' });
        }
        const quickHtml = quick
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

    function renderHistory(messages, prepend) {
        if (!messages.length) return;
        const $body = $('#chat-body');
        const oldHeight = $body[0].scrollHeight;
        const ordered = prepend ? messages.slice().reverse() : messages;
        ordered.forEach(function (m) {
            const id = Number(m.id);
            if (!id || $('#chat-body').find('[data-message-id="' + id + '"]').length) return;
            const $el = addMessage(m.content, m.sender).attr('data-message-id', id);
            if (prepend) $('#chat-older').after($el);
            oldestId = oldestId ? Math.min(oldestId, id) : id;
            newestId = Math.max(newestId, id);
        });
        if (prepend) $body[0].scrollTop = $body[0].scrollHeight - oldHeight;
    }

    function setBusy(busy) {
        isSending = busy;
        $('#chat-input').prop('disabled', busy);
        $('#chat-send').prop('disabled', busy);
    }

    function showStaffContactForm() {
        if (isSending) return;
        const $existing = $('#chat-staff-contact');
        if ($existing.length) {
            $existing.find('input:not([readonly]), textarea').first().trigger('focus');
            return;
        }

        const en = lang === 'en';
        const accountEmail = String($panel.data('contact-email') || '');
        const phone = String($panel.data('contact-phone') || '');
        const $form = $('<form id="chat-staff-contact" class="chat-msg bot chat-contact-form" novalidate></form>');
        const $title = $('<strong></strong>').text(en ? 'Contact a staff member' : 'Yêu cầu nhân viên liên hệ');
        const $intro = $('<p></p>').text(en
            ? 'Please provide an email address or phone number. You can keep chatting with the bot.'
            : 'Bạn hãy để lại email hoặc số điện thoại để nhân viên liên hệ. Trong lúc chờ, bạn vẫn có thể trò chuyện với bot.');
        const $email = $('<input id="chat-contact-email" type="email" maxlength="120" autocomplete="email">').val(accountEmail);
        if (accountEmail) $email.prop('readonly', true);
        const $phone = $('<input id="chat-contact-phone" type="tel" maxlength="20" autocomplete="tel">').val(phone);
        const $details = $('<textarea id="chat-contact-details" maxlength="500" rows="2"></textarea>');
        const $error = $('<p class="chat-contact-error" role="alert" aria-live="polite"></p>');
        const $send = $('<button type="submit" class="chat-contact-submit"></button>').text(en ? 'Send request' : 'Gửi yêu cầu');
        const $cancel = $('<button type="button" class="chat-contact-cancel"></button>').text(en ? 'Cancel' : 'Hủy');

        $form.append($title, $intro,
            $('<label for="chat-contact-email"></label>').text(accountEmail
                ? (en ? 'Account email' : 'Email tài khoản')
                : (en ? 'Email (optional if phone is provided)' : 'Email (không bắt buộc nếu có số điện thoại)')), $email,
            $('<label for="chat-contact-phone"></label>').text(en ? 'Phone number (optional)' : 'Số điện thoại (không bắt buộc)'), $phone,
            $('<label for="chat-contact-details"></label>').text(en ? 'How can we help?' : 'Bạn cần hỗ trợ gì?'), $details,
            $error, $('<div class="chat-contact-actions"></div>').append($send, $cancel));
        $('#chat-body').append($form);
        scrollToBottom();
        (accountEmail ? $phone : $email).trigger('focus');

        $cancel.on('click', function () { $form.remove(); $('#chat-input').trigger('focus'); });
        $form.on('submit', function (event) {
            event.preventDefault();
            if (isSending) return;
            const email = String($email.val() || '').trim();
            const contactPhone = String($phone.val() || '').trim();
            if (!email && !contactPhone) {
                $error.text(en ? 'Please provide an email address or phone number.' : 'Vui lòng cung cấp email hoặc số điện thoại để nhân viên liên hệ.');
                $email.trigger('focus');
                return;
            }
            if (email && !$email[0].validity.valid) {
                $error.text(en ? 'Please enter a valid email address.' : 'Vui lòng nhập địa chỉ email hợp lệ.');
                $email.trigger('focus');
                return;
            }
            if (contactPhone && !/^[+0-9 ()-]{8,20}$/.test(contactPhone)) {
                $error.text(en ? 'Please enter a valid phone number.' : 'Vui lòng nhập số điện thoại hợp lệ.');
                $phone.trigger('focus');
                return;
            }
            $error.text('');
            setBusy(true);
            $send.prop('disabled', true);
            $cancel.prop('disabled', true);
            $.ajax({ url: API_URL, method: 'POST', contentType: 'application/json; charset=UTF-8', dataType: 'json',
                data: JSON.stringify({ action: 'handoff', email: email, phone: contactPhone, details: String($details.val() || '').trim(), lang: lang, csrf: csrf })
            }).done(function () {
                $form.remove();
                syncHistory();
            }).fail(function (xhr) {
                $error.text((xhr.responseJSON && xhr.responseJSON.error) || i18n[lang].networkError);
            }).always(function () {
                setBusy(false);
                $send.prop('disabled', false);
                $cancel.prop('disabled', false);
            });
        });
    }

    function showBookingPreview(draft) {
        $('#chat-booking-preview').remove();
        const $box = $('<div id="chat-booking-preview" class="chat-msg bot chat-booking-preview"></div>');
        const text = 'Kiểm tra trước khi gửi:\nHọ tên: ' + draft.guest_name + '\nSĐT: ' + draft.guest_phone +
            '\nEmail: ' + (draft.guest_email || 'không cung cấp') + '\nSố khách: ' + draft.party_size + '\nThời gian: ' + draft.reserved_at;
        $box.append($('<div style="white-space:pre-line"></div>').text(text));
        if (draft.needs_review) {
            $box.append($('<p class="chat-contact-error"></p>').text('Thông tin này chưa được cập nhật theo tin nhắn mới. Hãy bấm Sửa thông tin và kiểm tra lại.'));
        }
        const $error = $('<p class="chat-contact-error" role="alert" aria-live="polite"></p>');
        const $edit = $('<button type="button" class="chat-quick-btn">Sửa thông tin</button>');
        const $confirm = $('<button type="button" class="chat-quick-btn">Xác nhận gửi yêu cầu</button>');
        $confirm.prop('disabled', Boolean(draft.needs_review));
        $edit.on('click', function () {
            if ($box.find('.chat-booking-edit').length) return;
            const $form = $('<form class="chat-contact-form chat-booking-edit" novalidate></form>');
            const $name = $('<input type="text" maxlength="100" autocomplete="name" required>')
                .attr('id', 'booking-edit-name').val(draft.guest_name);
            const $email = $('<input type="email" maxlength="120" autocomplete="email" required>')
                .attr('id', 'booking-edit-email').val(draft.guest_email);
            const $phone = $('<input type="tel" maxlength="20" autocomplete="tel" required>')
                .attr('id', 'booking-edit-phone').val(draft.guest_phone);
            const $party = $('<input type="number" min="1" max="20" step="1" required>')
                .attr('id', 'booking-edit-party').val(draft.party_size);
            const $time = $('<input type="datetime-local" step="60" required>')
                .attr('id', 'booking-edit-time').val(String(draft.reserved_at).replace(' ', 'T').slice(0, 16));
            if (draft.user_id !== null) {
                $name.prop('readonly', true);
                $email.prop('readonly', true);
                $phone.prop('readonly', true);
                $form.append($('<p></p>').text('Thông tin liên hệ lấy từ hồ sơ tài khoản. Muốn thay đổi, bạn hãy cập nhật hồ sơ.'));
            }
            const $formError = $('<p class="chat-contact-error" role="alert" aria-live="polite"></p>');
            const $save = $('<button type="submit" class="chat-contact-submit">Lưu thay đổi</button>');
            const $cancel = $('<button type="button" class="chat-contact-cancel">Quay lại</button>');
            $form.append(
                $('<label for="booking-edit-name">Họ tên</label>'), $name,
                $('<label for="booking-edit-email">Email</label>'), $email,
                $('<label for="booking-edit-phone">Số điện thoại</label>'), $phone,
                $('<label for="booking-edit-party">Số khách</label>'), $party,
                $('<label for="booking-edit-time">Ngày và giờ đến</label>'), $time,
                $formError, $('<div class="chat-contact-actions"></div>').append($save, $cancel));
            $box.append($form);
            $edit.prop('disabled', true);
            $confirm.prop('disabled', true);
            $cancel.on('click', function () {
                $form.remove();
                $edit.prop('disabled', false);
                $confirm.prop('disabled', Boolean(draft.needs_review));
            });
            $form.on('submit', function (event) {
                event.preventDefault();
                if (isSending) return;
                if (!$form[0].checkValidity()) {
                    $formError.text('Vui lòng nhập đầy đủ thông tin hợp lệ.');
                    $form[0].reportValidity();
                    return;
                }
                setBusy(true);
                $save.prop('disabled', true);
                $cancel.prop('disabled', true);
                $.ajax({ url: API_URL, method: 'POST', contentType: 'application/json; charset=UTF-8', dataType: 'json',
                    data: JSON.stringify({ action: 'update_booking_draft', csrf: csrf, revision: draft.revision, fields: {
                        guest_name: $name.val(), guest_email: $email.val(), guest_phone: $phone.val(),
                        party_size: $party.val(), reserved_at: $time.val(), note: draft.note || ''
                    } })
                }).done(function (res) {
                    showBookingPreview(res.booking_preview);
                }).fail(function (xhr) {
                    $formError.text((xhr.responseJSON && xhr.responseJSON.error) || i18n[lang].networkError);
                }).always(function () {
                    setBusy(false);
                    $save.prop('disabled', false);
                    $cancel.prop('disabled', false);
                });
            });
            $name.trigger('focus');
            scrollToBottom();
        });
        $confirm.on('click', function () {
            if (isSending) return;
            setBusy(true);
            $edit.prop('disabled', true);
            $confirm.prop('disabled', true);
            $.ajax({ url: API_URL, method: 'POST', contentType: 'application/json; charset=UTF-8', dataType: 'json',
                data: JSON.stringify({ action: 'confirm_booking', csrf: csrf, lang: lang, revision: draft.revision })
            }).done(function (res) {
                $box.remove();
                syncHistory();
                if (res.claim_code) {
                    const $claim = $('<div class="chat-msg bot"></div>');
                    $claim.append($('<strong></strong>').text('Mã QR nhận đơn — vui lòng lưu lại, không chia sẻ:'));
                    if (typeof qrcode === 'function') {
                        try {
                            const qr = qrcode(0, 'M');
                            qr.addData(res.claim_code);
                            qr.make();
                            const qrImage = qr.createDataURL(6, 24);
                            $claim.append($('<img>').attr({ src: qrImage, alt: 'QR chứa mã nhận đơn bí mật' }));
                            $claim.append($('<a class="chat-quick-btn chat-qr-download">Tải ảnh QR</a>')
                                .attr({ href: qrImage, download: 'ma-qr-dat-ban.gif' }));
                        } catch (error) {
                            $claim.append($('<p></p>').text('Không tạo được ảnh QR. Vui lòng lưu mã bên dưới và liên hệ nhân viên để được hỗ trợ.'));
                            $claim.append($('<div style="word-break:break-all"></div>').text(res.claim_code));
                        }
                    } else {
                        $claim.append($('<p></p>').text('Không tạo được ảnh QR. Vui lòng lưu mã bên dưới và liên hệ nhân viên để được hỗ trợ.'));
                        $claim.append($('<div style="word-break:break-all"></div>').text(res.claim_code));
                    }
                    $claim.append($('<div></div>').text(res.claim_available
                        ? 'Mã chỉ hiện lần này. Bạn cần mã và email đã cung cấp để nhận đơn vào tài khoản.'
                        : 'Mã chỉ hiện lần này. Đơn không có email; vui lòng liên hệ nhân viên để được hỗ trợ.'));
                    $('#chat-body').append($claim);
                }
            }).fail(function (xhr) {
                $error.text((xhr.responseJSON && xhr.responseJSON.error) || i18n[lang].networkError);
                $edit.prop('disabled', false);
            }).always(function () {
                setBusy(false);
            });
        });
        $box.append($error, $('<div class="chat-booking-actions"></div>').append($edit, $confirm));
        $('#chat-body').append($box);
        scrollToBottom();
    }

    function sendUserMessage(text) {
        const msg = String(text || '').trim();
        if (!msg || isSending) return;

        const requestVersion = ++draftUiVersion;
        $('#chat-booking-preview').remove();
        const $pending = addMessage(msg, 'customer', 'chat-pending');
        $('#chat-input').val('');
        setBusy(true);

        const $typing = addMessage(i18n[lang].typing, 'bot', 'chat-typing');

        $.ajax({
            url: API_URL,
            method: 'POST',
            contentType: 'application/json; charset=UTF-8',
            dataType: 'json',
            data: JSON.stringify({ action: 'send', message: msg, lang: lang, csrf: csrf })
        })
            .done(function (res) {
                $typing.remove();
                if (!res || !res.ok) {
                    const errText = (res && res.error) ? res.error : i18n[lang].networkError;
                    addMessage(i18n[lang].errorPrefix + errText, 'bot');
                    return;
                }
                $pending.remove();
                syncHistory().always(function () {
                    if (requestVersion === draftUiVersion && res.booking_preview) showBookingPreview(res.booking_preview);
                });
            })
            .fail(function (xhr) {
                $typing.remove();
                const errText = (xhr.responseJSON && xhr.responseJSON.error)
                    ? xhr.responseJSON.error
                    : i18n[lang].networkError;
                addMessage(i18n[lang].errorPrefix + errText, 'bot');
                $.getJSON(API_URL, { action: 'history', lang: lang }).done(function (history) {
                    if (requestVersion === draftUiVersion && history.booking_preview) showBookingPreview(history.booking_preview);
                });
            })
            .always(function () {
                $pending.remove();
                setBusy(false);
                $('#chat-input').trigger('focus');
            });
    }

    function syncHistory() {
        return $.getJSON(API_URL, { action: 'history', lang: lang, after: newestId })
            .done(function (res) {
                if (!res || !res.ok) return;
                renderHistory(res.messages || [], false);
                const $preview = $('#chat-booking-preview');
                if ($preview.length) {
                    $('#chat-body').append($preview);
                    scrollToBottom();
                }
            });
    }

    function showGuestChatOffer() {
        if (!pendingGuestChat || $('#chat-panel').hasClass('d-none') || $('#chat-guest-offer').length) return;
        const en = lang === 'en';
        let activeVerificationEmail = null;
        const $offer = $('<div id="chat-guest-offer" class="chat-msg bot chat-guest-offer"></div>');
        $('#chat-body').append($offer);

        function actionButton(text, primary) {
            return $('<button type="button"></button>')
                .addClass(primary ? 'chat-contact-submit' : 'chat-contact-cancel')
                .text(text);
        }
        function renderOffer() {
            $offer.empty();
            const $title = $('<strong></strong>').text(en ? 'Sync your conversation?' : 'Đồng bộ cuộc trò chuyện?');
            const $description = $('<p></p>').text(en
                ? 'To save your earlier conversation and reservation to this account, choose the QR image you received when booking.'
                : 'Để lưu cuộc trò chuyện và đơn đặt bàn trước đó vào tài khoản, bạn hãy chọn ảnh QR đã nhận khi đặt bàn.');
            const $error = $('<p class="chat-contact-error" role="alert" aria-live="polite"></p>');
            const $file = $('<input type="file" accept="image/*" class="d-none" aria-label="Chọn ảnh QR đặt bàn">');
            const $attach = actionButton(en ? 'Sync' : 'Đồng bộ', true);
            const $later = actionButton(en ? 'Later' : 'Để sau', false);
            $offer.append($title, $description, $error, $file,
                $('<div class="chat-contact-actions"></div>').append($attach, $later));
            $attach.on('click', function () {
                if (isSending) return;
                if ($('#chat-booking-preview').length) {
                    $error.text(en ? 'Please finish your current booking draft first.' : 'Vui lòng hoàn tất bản nháp đặt bàn hiện tại trước khi đồng bộ.');
                    return;
                }
                if (activeVerificationEmail) {
                    renderOtp(activeVerificationEmail);
                    return;
                }
                $file[0].click();
            });
            $later.on('click', renderLaterConfirmation);
            $file.on('change', async function () {
                const file = this.files && this.files[0];
                this.value = '';
                if (!file) return;
                let code;
                $attach.prop('disabled', true);
                $later.prop('disabled', true);
                try {
                    if (!window.BookingQrImage) throw new Error('QR_READER_UNAVAILABLE');
                    code = await window.BookingQrImage.decodeFile(file);
                } catch (err) {
                    renderQrError(err && err.message === 'IMAGE_TOO_LARGE'
                        ? (en ? 'The image is too large. Please choose an image under 16 MB.' : 'Ảnh quá lớn. Bạn vui lòng chọn ảnh dưới 16 MB.')
                        : (en ? 'Could not read the QR image. Please choose a clearer image or contact our staff.' : 'Không đọc được ảnh QR. Bạn hãy chọn ảnh rõ hơn hoặc liên hệ nhân viên để được hỗ trợ.'));
                } finally {
                    $attach.prop('disabled', false);
                    $later.prop('disabled', false);
                }
                if (code) startClaim(code);
            });
            scrollToBottom();
        }
        function renderLaterConfirmation() {
            $offer.empty();
            $offer.append(
                $('<strong></strong>').text(en ? 'Sync later?' : 'Để đồng bộ sau?'),
                $('<p></p>').text(en
                    ? 'The reservation code expires when the reservation is completed, cancelled or rejected. Would you like to sync later?'
                    : 'Mã đồng bộ sẽ hết hiệu lực khi đơn đặt bàn hoàn thành, bị hủy hoặc bị từ chối. Bạn vẫn muốn để sau không?'));
            const $later = actionButton(en ? 'Yes, later' : 'Đồng ý để sau', true);
            const $back = actionButton(en ? 'Go back' : 'Quay lại', false);
            $offer.append($('<div class="chat-contact-actions"></div>').append($later, $back));
            $back.on('click', renderOffer);
            $later.on('click', function () {
                const $reopen = $('<button type="button" class="chat-quick-btn"></button>').text(en ? 'Sync conversation' : 'Đồng bộ cuộc trò chuyện');
                $offer.empty().append($reopen);
                $reopen.on('click', renderOffer);
            });
        }
        function renderQrError(message) {
            $offer.empty();
            const $back = actionButton(en ? 'Choose another image' : 'Chọn lại ảnh', false);
            const $staff = actionButton(en ? 'Contact staff' : 'Gặp nhân viên', true);
            $offer.append($('<p role="alert"></p>').text(message),
                $('<div class="chat-contact-actions"></div>').append($back, $staff));
            $back.on('click', renderOffer);
            $staff.on('click', function () {
                $offer.remove();
                showStaffContactForm();
            });
        }
        function startClaim(code) {
            if (isSending) {
                $offer.find('.chat-contact-error').first().text(en ? 'Please wait for the current request, then choose the image again.' : 'Vui lòng đợi yêu cầu hiện tại hoàn tất rồi chọn lại ảnh.');
                return;
            }
            if ($('#chat-booking-preview').length) {
                $offer.find('.chat-contact-error').first().text(en ? 'Please finish your current booking draft first.' : 'Vui lòng hoàn tất bản nháp đặt bàn hiện tại trước khi đồng bộ.');
                return;
            }
            if (!/^[a-f0-9]{48}$/i.test(code)) {
                renderQrError(en ? 'This is not a valid booking QR. Please choose another image or contact our staff.' : 'Ảnh không chứa mã nhận đơn hợp lệ. Bạn hãy chọn lại ảnh hoặc liên hệ nhân viên.');
                return;
            }
            const $error = $offer.find('.chat-contact-error').first();
            $error.text('');
            setBusy(true);
            $offer.find('button').prop('disabled', true);
            $.ajax({ url: API_URL, method: 'POST', contentType: 'application/json; charset=UTF-8', dataType: 'json',
                data: JSON.stringify({ action: 'claim_start', code: code.toLowerCase(), csrf: csrf })
            }).done(function (res) {
                activeVerificationEmail = res.email;
                renderOtp(res.email);
            }).fail(function (xhr) {
                const message = (xhr.responseJSON && xhr.responseJSON.error) || i18n[lang].networkError;
                if ($error.length) $error.text(message);
                else renderQrError(message);
            }).always(function () {
                setBusy(false);
                $offer.find('button').prop('disabled', false);
            });
        }
        function renderOtp(email) {
            $offer.empty();
            const $form = $('<form class="chat-contact-form" novalidate></form>');
            const $otp = $('<input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-label="Mã xác minh email">');
            const $error = $('<p class="chat-contact-error" role="alert" aria-live="polite"></p>');
            const $submit = $('<button type="submit" class="chat-contact-submit"></button>').text(en ? 'Verify' : 'Xác minh');
            const $later = actionButton(en ? 'Later' : 'Để sau', false);
            $form.append(
                $('<strong></strong>').text(en ? 'Verify your email' : 'Xác minh email'),
                $('<p></p>').text(en ? 'Enter the 6-digit code sent to ' + email + '. The code expires in 10 minutes.' : 'Nhập mã 6 số đã gửi đến ' + email + '. Mã có hiệu lực trong 10 phút.'),
                $otp, $error, $('<div class="chat-contact-actions"></div>').append($submit, $later));
            $offer.append($form);
            $later.on('click', renderLaterConfirmation);
            $form.on('submit', function (event) {
                event.preventDefault();
                if (isSending) return;
                const otp = String($otp.val() || '').trim();
                if (!/^[0-9]{6}$/.test(otp)) {
                    $error.text(en ? 'Enter the 6-digit verification code.' : 'Vui lòng nhập mã xác minh gồm 6 chữ số.');
                    return;
                }
                if ($('#chat-booking-preview').length) {
                    $error.text(en ? 'Please finish your current booking draft first.' : 'Vui lòng hoàn tất bản nháp đặt bàn hiện tại trước khi đồng bộ.');
                    return;
                }
                $error.text('');
                setBusy(true);
                $offer.find('button').prop('disabled', true);
                $.ajax({ url: API_URL, method: 'POST', contentType: 'application/json; charset=UTF-8', dataType: 'json',
                    data: JSON.stringify({ action: 'claim_verify', otp: otp, csrf: csrf })
                }).done(function () {
                    pendingGuestChat = false;
                    $offer.remove();
                    $('#chat-body .chat-msg[data-message-id]').remove();
                    oldestId = 0;
                    newestId = 0;
                    draftUiVersion += 1;
                    loadHistory();
                    addMessage(en ? 'Your reservation and conversation have been saved to your account.' : 'Đã đồng bộ đơn đặt bàn và cuộc trò chuyện liên quan vào tài khoản.', 'bot');
                }).fail(function (xhr) {
                    $error.text((xhr.responseJSON && xhr.responseJSON.error) || i18n[lang].networkError);
                }).always(function () {
                    setBusy(false);
                    $offer.find('button').prop('disabled', false);
                });
            });
            $otp.trigger('focus');
            scrollToBottom();
        }
        renderOffer();
    }
    function loadHistory() {
        $.getJSON(API_URL, { action: 'history', lang: lang })
            .done(function (res) {
                if (!res || !res.ok) return;
                if (res.language === 'en' || res.language === 'vi') {
                    applyLanguage(res.language);
                }
                if (Array.isArray(res.messages)) {
                    renderHistory(res.messages, false);
                    $('#chat-older').toggleClass('d-none', res.messages.length < 40);
                }
                if (res.booking_preview) showBookingPreview(res.booking_preview);
                pendingGuestChat = Boolean(res.pending_guest_chat);
                showGuestChatOffer();
            });
    }

    $('#chat-older').on('click', function () {
        $.getJSON(API_URL, { action: 'history', lang: lang, before: oldestId }).done(function (res) {
            if (!res.ok) return;
            renderHistory(res.messages || [], true);
            $('#chat-older').toggleClass('d-none', (res.messages || []).length < 40);
        });
    });

    // Đóng / mở khung chat
    $('#chat-toggle').on('click', function () {
        $('#chat-panel').toggleClass('d-none');
        if (!$('#chat-panel').hasClass('d-none')) {
            showGuestChatOffer();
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
            data: JSON.stringify({ action: 'lang', lang: nextLang, csrf: csrf })
        });
    });

    // Bấm nút gợi ý nhanh
    $(document).on('click', '.chat-quick-btn', function () {
        if ($(this).data('text') === '__sync_guest_booking__') {
            pendingGuestChat = true;
            showGuestChatOffer();
            return;
        }
        if ($(this).data('text') === 'Gặp nhân viên' || $(this).data('text') === 'Talk to staff') {
            showStaffContactForm();
            return;
        }
        sendUserMessage($(this).data('text'));
    });

    // Gửi tin nhắn bằng form
    $('#chat-form').on('submit', function (e) {
        e.preventDefault();
        sendUserMessage($('#chat-input').val());
    });

    applyLanguage(lang);
    loadHistory();
    setInterval(function () { if (!isSending && !$('#chat-panel').hasClass('d-none')) syncHistory(); }, 5000);
});
