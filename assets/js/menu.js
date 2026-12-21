// Bỏ dấu và đổi thành chữ thường: "Trà Đào" -> "tra dao"
function boDau(s) {
    return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase().replace(/đ/g, 'd');
}

const oTim = document.getElementById('q');
const oLoai = document.getElementById('cat');

// Ẩn những món không khớp từ khóa hoặc danh mục
function locMon() {
    const tuKhoa = boDau(oTim.value.trim());
    let soMon = 0;
    document.querySelectorAll('.item').forEach(mon => {
        const khop = boDau(mon.dataset.name).includes(tuKhoa)
            && (oLoai.value === '0' || mon.dataset.cat === oLoai.value);
        mon.hidden = !khop;
        if (khop) soMon++;
    });
    document.getElementById('empty').hidden = soMon > 0;
}

oTim.addEventListener('input', locMon);   // chạy mỗi khi gõ
oLoai.addEventListener('change', locMon); // chạy khi đổi danh mục