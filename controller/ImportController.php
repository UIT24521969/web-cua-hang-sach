<?php
require_once __DIR__ . '/../models/Import.php';
require_once __DIR__ . '/../models/Book.php';

class ImportController {
    private Import $importModel;
    private Book $bookModel;

    public function __construct(PDO $pdo) {
        require_role([1, 2]); // Admin hoặc Nhân viên kho
        $this->importModel = new Import($pdo);
        $this->bookModel = new Book($pdo);
    }

    public function index(): void {
        $suppliers  = $this->importModel->getAllSuppliers();
        $books      = $this->bookModel->getAllBooksSimple();
        $receipts   = $this->importModel->getImportReceipts();
        $detailsMap = $this->importModel->getImportDetailsMap($receipts);
        $audits     = $this->bookModel->getStockAudits(15);

        $activeAdminTab = 'imports';
        $pageTitle = 'Nhập kho, Kiểm kê & Nhà cung cấp - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/admin/imports.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function stockAudit(): void {
        require_post_csrf('index.php?action=admin-imports#audit');
        $bookId    = (int)($_POST['book_id'] ?? 0);
        $actualQty = (int)($_POST['actual_qty'] ?? -1);
        $note      = trim($_POST['note'] ?? '');

        $res = $this->bookModel->recordStockAudit($bookId, (int)current_user()['user_id'], $actualQty, $note);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=admin-imports#audit');
    }

    public function createReceipt(): void {
        require_post_csrf('index.php?action=admin-imports');

        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $bookIds    = $_POST['book_id'] ?? [];
        $qtys       = $_POST['quantity'] ?? [];
        $prices     = $_POST['import_price'] ?? [];

        $items = [];
        $count = max(count($bookIds), count($qtys), count($prices));
        for ($i = 0; $i < $count; $i++) {
            $items[] = [
                'book_id'      => (int)($bookIds[$i] ?? 0),
                'quantity'     => (int)($qtys[$i] ?? 0),
                'import_price' => (float)($prices[$i] ?? 0),
            ];
        }

        $userId = (int)current_user()['user_id'];
        $res = $this->importModel->createImportReceipt($supplierId, $userId, $items);
        if ($res['ok']) {
            set_flash('success', "Đã lập phiếu nhập kho #PN{$res['import_id']} thành công (Tổng: " . format_vnd($res['total_cost']) . ') và đã cập nhật tồn kho!');
        } else {
            set_flash('error', $res['message']);
        }
        redirect('index.php?action=admin-imports');
    }

    public function saveSupplier(): void {
        require_post_csrf('index.php?action=admin-imports#suppliers');
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $name = trim($_POST['supplier_name'] ?? '');
        if ($name === '') {
            set_flash('error', 'Tên nhà cung cấp không được để trống.');
            redirect('index.php?action=admin-imports#suppliers');
        }

        $data = [
            'supplier_name' => $name,
            'phone'         => trim($_POST['phone'] ?? ''),
            'email'         => trim($_POST['email'] ?? ''),
            'address'       => trim($_POST['address'] ?? ''),
        ];

        if ($supplierId > 0) {
            $this->importModel->updateSupplier($supplierId, $data);
            set_flash('success', "Đã cập nhật nhà cung cấp \"{$name}\"!");
        } else {
            $this->importModel->createSupplier($data);
            set_flash('success', "Đã thêm nhà cung cấp \"{$name}\"!");
        }
        redirect('index.php?action=admin-imports#suppliers');
    }

    public function deleteSupplier(): void {
        require_post_csrf('index.php?action=admin-imports#suppliers');
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $res = $this->importModel->deleteSupplier($supplierId);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=admin-imports#suppliers');
    }
}
