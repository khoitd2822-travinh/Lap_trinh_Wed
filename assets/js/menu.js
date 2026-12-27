/** Bỏ dấu và đổi chữ thường: "Trà Đào" -> "tra dao". */
function boDau(s) {
    return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase().replace(/đ/g, 'd');
}

const oTim = document.getElementById('q');
const oLoai = document.getElementById('cat');
const oChay = document.getElementById('veg');
const oCon = document.getElementById('onlyAvail');

/** Ẩn những món không khớp với tất cả điều kiện đang chọn. */
function locMon() {
    const tuKhoa = boDau(oTim.value.trim());
    let soMon = 0;

    document.querySelectorAll('.item').forEach(mon => {
        const khop = boDau(mon.dataset.name).includes(tuKhoa)                    // tên món
            && (oLoai.value === '0' || mon.dataset.cat === oLoai.value)          // danh mục
            && (!oChay.checked || mon.dataset.veg === '1')                       // món chay
            && (!oCon.checked || mon.dataset.avail === '1');                     // còn món
        mon.hidden = !khop;
        if (khop) soMon++;
    });

    // Báo khi không có món nào phù hợp
    document.getElementById('empty').hidden = soMon > 0;
}

oTim.addEventListener('input', locMon);     // chạy mỗi khi gõ
oLoai.addEventListener('change', locMon);   // chạy khi đổi danh mục
oChay.addEventListener('change', locMon);   // chạy khi tích món chay
oCon.addEventListener('change', locMon);    // chạy khi tích chỉ món còn