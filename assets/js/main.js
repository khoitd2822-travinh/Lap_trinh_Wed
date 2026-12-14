$(function () {
    // Mở / đóng khung chat
    $('#chat-toggle').on('click', function () {
        $('#chat-panel').toggleClass('d-none');
    });
    $('#chat-close').on('click', function () {
        $('#chat-panel').addClass('d-none');
    });
});