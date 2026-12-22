<?php
require_once BASE_PATH . '/models/DiningTable.php';

final class TableController
{
    public static function index(): void
    {
        require_role('admin');
        $area = self::field($_GET, 'area');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            try {
                flash('success', self::save($area));
            } catch (DomainException $ex) {
                flash('warning', $ex->getMessage());
            } catch (PDOException $ex) {
                flash('danger', match ((int) ($ex->errorInfo[1] ?? 0)) {
                    1062 => 'Tên bàn đã tồn tại trong nhà hàng.',
                    1451 => 'Bàn có dữ liệu liên quan nên không thể xóa.',
                    default => 'Không thể lưu thông tin bàn. Vui lòng thử lại.',
                });
            }
            $query = ['page' => 'admin_tables'];
            if ($area !== '') $query['area'] = $area;
            redirect('index.php?' . http_build_query($query));
        }

        $areas = DiningTable::areas();
        if (!in_array($area, $areas, true)) $area = '';
        $tables = DiningTable::all($area);
        $edit = null;
        $editId = self::field($_GET, 'edit');
        foreach ($tables as $table) {
            if ((string) $table['id'] === $editId) {
                $edit = $table;
                break;
            }
        }
        render('admin/tables', [
            'pageTitle' => 'Quản lý bàn - ' . config('app.name'),
            'tables' => $tables, 'areas' => $areas, 'area' => $area,
            'edit' => $edit,
        ]);
    }

    private static function field(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    private static function save(string &$filter): string
    {
        $action = self::field($_POST, 'action');
        if (!in_array($action, ['create', 'edit', 'status', 'delete'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        if ($action !== 'create') {
            $id = filter_var(self::field($_POST, 'id'), FILTER_VALIDATE_INT);
            $original = self::field($_POST, 'original');
            if ($id < 1 || $original === '') {
                throw new DomainException('Mã bàn hoặc phiên bản không hợp lệ.');
            }
            if ($action === 'delete') {
                DiningTable::delete($id, $original);
                return 'Đã xóa bàn.';
            }
        }

        $status = self::field($_POST, 'status');
        if (!isset(DiningTable::STATES[$status])) {
            throw new DomainException('Trạng thái không hợp lệ.');
        }
        if ($action === 'status') {
            DiningTable::setStatus($id, $original, $status);
            return 'Đã đổi trạng thái bàn.';
        }

        $name = self::field($_POST, 'name');
        $area = self::field($_POST, 'area');
        if (!preg_match('/^[^[:cntrl:]]{1,30}$/uD', $name) ||
            !preg_match('/^[^[:cntrl:]]{1,50}$/uD', $area)) {
            throw new DomainException('Nhập tên bàn từ 1 đến 30 ký tự và khu vực từ 1 đến 50 ký tự.');
        }
        $capacity = filter_var(self::field($_POST, 'capacity'), FILTER_VALIDATE_INT);
        if ($capacity < 1 || $capacity > 255) {
            throw new DomainException('Số ghế phải là số nguyên từ 1 đến 255.');
        }
        if ($action === 'create') {
            DiningTable::create($name, $area, $capacity, $status);
        } else {
            DiningTable::update($id, $original, $name, $area, $capacity, $status);
        }
        if ($filter !== '') {
            $filter = $area;
        }
        return 'Đã lưu ' . $name . ' tại ' . $area . '.';
    }
}
