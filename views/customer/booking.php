<?php
defined('BASE_PATH') && isset($tables) or exit;

// Dùng cùng một mẫu cho lần mở trang và khi cập nhật danh sách bàn.
$showTables = static function (array $tables, int $tableId): void { ?>
    <div class="hv-tables" id="available-tables">
        <?php foreach ($tables as $table): ?>
            <label class="hv-table">
                <input type="radio" name="table_id" value="<?= (int) $table['id'] ?>"
                    data-label="Bàn <?= e($table['name']) ?> · <?= e($table['area']) ?>"
                    <?= $tableId === (int) $table['id'] ? 'checked' : '' ?> required>
                <span class="hv-table-body">
                    <span class="hv-seats" aria-hidden="true">
                        <i></i><i></i>
                        <?php if ((int) $table['capacity'] > 2): ?><i></i><i></i><?php endif; ?>
                    </span>
                    <strong>Bàn <?= e($table['name']) ?></strong>
                    <span><?= e($table['area']) ?></span>
                    <small><?= (int) $table['capacity'] ?> chỗ</small>
                </span>
            </label>
        <?php endforeach; ?>
    </div>
<?php };
if (!empty($tablesOnly)) {
    $showTables($tables, 0);
    return;
}
?>
<section class="hv-booking" aria-labelledby="booking-title">
    <header class="hv-heading">
        <div>
            <p class="hv-kicker"><?= e(config('app.name')) ?></p>
            <h1 id="booking-title">Đặt bàn</h1>
        </div>
        <p>Giờ mở cửa · <?= e(config('contact.hours')) ?></p>
    </header>
    <form id="find-tables" action="<?= e(url('booking.php')) ?>" method="get" class="hv-box hv-search">
        <label>Ngày đến
            <input type="date" name="date" min="<?= e($today) ?>" value="<?= e($date) ?>" required>
        </label>
        <label>Giờ đến
            <input type="time" name="time" value="<?= e($time) ?>" required>
        </label>
        <label>Số khách
            <input type="number" min="1" max="20" name="party_size" value="<?= (int) $party ?>" required>
        </label>
        <label>Khu vực
            <select name="area">
                <option value="">Tất cả khu vực</option>
                <?php foreach ($areas as $a): ?>
                    <option value="<?= e($a) ?>" <?= $area === $a ? 'selected' : '' ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="hv-btn">Xem bàn trống</button>
    </form>
    <p id="search-change" class="hv-message" hidden>Bấm “Xem bàn trống” để cập nhật danh sách theo lựa chọn mới.</p>
    <div id="booking-results">
        <?php if ($error !== ''): ?>
            <p class="hv-message hv-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>
        <?php if ($slot): ?>
            <form class="hv-confirm" method="post" action="<?= e(url('booking.php')) ?>">
                <?= csrf_field() ?>
                <?php foreach (['date' => $date, 'time' => $time, 'party_size' => $party, 'area' => $area] as $key => $value): ?>
                    <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
                <?php endforeach; ?>
                <fieldset class="hv-box">
                    <legend class="hv-title"><span>1</span> Chọn bàn <small id="table-count"><?= count($tables) ?> bàn trống</small></legend>
                    <p class="hv-muted"><?= e($slot->format('H:i · d/m/Y')) ?> · <?= (int) $party ?> khách · <?= e($area ?: 'Tất cả khu vực') ?></p>
                    <?php $showTables($tables, $tableId); ?>
                    <p id="no-tables" class="hv-message" <?= $tables ? 'hidden' : '' ?>>
                        Chưa có bàn phù hợp. Hãy đổi giờ, chọn khu vực khác hoặc gọi <?= e(config('contact.phone')) ?>.
                    </p>
                    <p id="availability-note" role="status" class="hv-muted"></p>
                    <p class="hv-hint">Bàn chỉ được giữ khi bạn gửi đơn thành công. Hai lượt đặt cùng bàn cần cách nhau ít nhất 2 giờ.</p>
                </fieldset>
                <div class="hv-box hv-contact">
                    <h2 class="hv-title"><span>2</span> Thông tin liên hệ</h2>
                    <label>Họ và tên
                        <input name="guest_name" autocomplete="name" maxlength="100" value="<?= e($contact['guest_name']) ?>" required>
                    </label>
                    <label>Số điện thoại
                        <input name="guest_phone" type="tel" autocomplete="tel" maxlength="20" value="<?= e($contact['guest_phone']) ?>" required>
                    </label>
                    <label>Email
                        <input name="guest_email" type="email" autocomplete="email" maxlength="120" value="<?= e($contact['guest_email']) ?>" required>
                    </label>
                    <label>Ghi chú <small>(không bắt buộc)</small>
                        <textarea rows="2" name="note" maxlength="255" placeholder="Ví dụ, cần ghế trẻ em"><?= e($contact['note']) ?></textarea>
                    </label>
                    <div class="hv-summary">
                        <strong><?= (int) $party ?> khách · <?= e($slot->format('H:i, d/m/Y')) ?></strong>
                        <span id="chosen-table">Chưa chọn bàn</span>
                    </div>
                    <button class="hv-btn" type="submit" <?= $tables ? '' : 'disabled' ?>>Gửi yêu cầu đặt bàn</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
<script>
(() => {
    const search = document.getElementById('find-tables');
    const results = document.getElementById('booking-results');
    const summary = document.getElementById('chosen-table');
    const filters = () => new URLSearchParams(new FormData(search)).toString();
    const initialFilters = filters();
    const note = document.getElementById('availability-note');
    const selected = () => results.querySelector('input[name=table_id]:checked');
    function update() {
        const changed = filters() !== initialFilters;
        results.hidden = changed;
        document.getElementById('search-change').hidden = !changed;
        if (summary) summary.textContent = selected()?.dataset.label ?? 'Chưa chọn bàn';
    }
    search.addEventListener('input', update);
    results.addEventListener('change', () => {
        if (note && selected()) note.textContent = '';
        update();
    });
    window.addEventListener('pageshow', update);
    if (!note || !window.fetch) return;

    // Chỉ thay danh sách bàn. Giữ nguyên thông tin liên hệ khách đang nhập.
    const submit = results.querySelector('button[type=submit]');
    const list = document.getElementById('available-tables');
    let busy = false;
    async function refresh() {
        if (busy || document.hidden || results.hidden) return;
        busy = true;
        try {
            const response = await fetch(search.action + '?' + initialFilters + '&refresh=1', {cache: 'no-store'});
            if (response.status === 422) {
                note.textContent = await response.text();
                submit.disabled = true;
                return;
            }
            if (!response.ok) throw new Error();
            const html = await response.text();
            const next = new DOMParser().parseFromString(html, 'text/html').getElementById('available-tables');
            if (!next) throw new Error();
            const count = next.querySelectorAll('input[name=table_id]').length;
            const choice = selected()?.value;
            if (next.innerHTML !== list.innerHTML) {
                list.replaceChildren(...next.childNodes);
                const keep = Array.from(list.querySelectorAll('input')).find(item => item.value === choice);
                if (keep) keep.checked = true;
                document.getElementById('table-count').textContent = count + ' bàn trống';
                document.getElementById('no-tables').hidden = count > 0;
                update();
            }
            submit.disabled = count === 0;
            note.textContent = choice && !selected()
                ? 'Bàn vừa chọn không còn trống. Vui lòng chọn lại.'
                : 'Đã cập nhật lúc ' + new Date().toLocaleTimeString('vi-VN');
        } catch {
            note.textContent = 'Chưa cập nhật được danh sách. Hệ thống sẽ kiểm tra lại khi gửi đơn.';
        } finally {
            busy = false;
        }
    }
    window.setInterval(refresh, 20000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
})();
</script>
