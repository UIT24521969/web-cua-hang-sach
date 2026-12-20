<?php

class Import {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAllSuppliers(): array {
        return $this->pdo->query(
            'SELECT s.*, COUNT(ir.import_id) AS receipt_count
             FROM suppliers s
             LEFT JOIN import_receipts ir ON s.supplier_id = ir.supplier_id
             GROUP BY s.supplier_id
             ORDER BY s.supplier_name ASC'
        )->fetchAll();
    }

    public function createSupplier(array $data): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO suppliers (supplier_name, phone, email, address)
             VALUES (:name, :phone, :email, :address)'
        );
        return $stmt->execute([
            'name'    => trim($data['supplier_name']),
            'phone'   => trim($data['phone'] ?? ''),
            'email'   => trim($data['email'] ?? ''),
            'address' => trim($data['address'] ?? ''),
        ]);
    }

    public function updateSupplier(int $id, array $data): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE suppliers
             SET supplier_name = :name, phone = :phone, email = :email, address = :address
             WHERE supplier_id = :id'
        );
        return $stmt->execute([
            'id'      => $id,
            'name'    => trim($data['supplier_name']),
            'phone'   => trim($data['phone'] ?? ''),
            'email'   => trim($data['email'] ?? ''),
            'address' => trim($data['address'] ?? ''),
        ]);
    }

    public function deleteSupplier(int $id): array {
        $chk = $this->pdo->prepare('SELECT COUNT(*) FROM import_receipts WHERE supplier_id = :id');
        $chk->execute(['id' => $id]);
        if ((int)$chk->fetchColumn() > 0) {
            return ['ok' => false, 'message' => 'Nhà cung cấp này đã có phiếu nhập kho nên không thể xóa.'];
        }
        $this->pdo->prepare('DELETE FROM suppliers WHERE supplier_id = :id')->execute(['id' => $id]);
        return ['ok' => true, 'message' => 'Đã xóa nhà cung cấp thành công!'];
    }

    /**
     * Lập phiếu nhập kho nhiều dòng sách trong 1 transaction và tự động cộng stock_qty.
     */
    public function createImportReceipt(int $supplierId, int $userId, array $items): array {
        $cleanItems = [];
        $totalCost = 0.0;
        foreach ($items as $it) {
            $bid   = (int)($it['book_id'] ?? 0);
            $qty   = (int)($it['quantity'] ?? 0);
            $price = (float)($it['import_price'] ?? 0);
            if ($bid > 0 && $qty > 0 && $price >= 0) {
                $cleanItems[] = ['book_id' => $bid, 'quantity' => $qty, 'import_price' => $price];
                $totalCost += $qty * $price;
            }
        }

        if ($supplierId <= 0 || empty($cleanItems)) {
            return ['ok' => false, 'message' => 'Vui lòng chọn nhà cung cấp và ít nhất 1 sách hợp lệ!'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmtRec = $this->pdo->prepare(
                'INSERT INTO import_receipts (supplier_id, user_id, total_cost)
                 VALUES (:sid, :uid, :cost)'
            );
            $stmtRec->execute([
                'sid'  => $supplierId,
                'uid'  => $userId,
                'cost' => $totalCost,
            ]);
            $importId = (int)$this->pdo->lastInsertId();

            $stmtDet = $this->pdo->prepare(
                'INSERT INTO import_details (import_id, book_id, quantity, import_price)
                 VALUES (:iid, :bid, :qty, :price)'
            );
            $stmtAdd = $this->pdo->prepare(
                'UPDATE books SET stock_qty = stock_qty + :qty WHERE book_id = :bid'
            );

            foreach ($cleanItems as $it) {
                $stmtDet->execute([
                    'iid'   => $importId,
                    'bid'   => $it['book_id'],
                    'qty'   => $it['quantity'],
                    'price' => $it['import_price'],
                ]);
                $stmtAdd->execute([
                    'qty' => $it['quantity'],
                    'bid' => $it['book_id'],
                ]);
            }

            $this->pdo->commit();
            return ['ok' => true, 'import_id' => $importId, 'total_cost' => $totalCost];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Lỗi lập phiếu nhập kho: ' . $e->getMessage()];
        }
    }

    public function getImportReceipts(?string $fromDate = null, ?string $toDate = null): array {
        $where = [];
        $params = [];
        if ($fromDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $where[] = 'ir.import_date >= :from_dt';
            $params['from_dt'] = $fromDate . ' 00:00:00';
        }
        if ($toDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $where[] = 'ir.import_date <= :to_dt';
            $params['to_dt'] = $toDate . ' 23:59:59';
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $this->pdo->prepare(
            "SELECT ir.*, s.supplier_name, u.full_name AS staff_name
             FROM import_receipts ir
             LEFT JOIN suppliers s ON ir.supplier_id = s.supplier_id
             LEFT JOIN users u ON ir.user_id = u.user_id
             {$whereSql}
             ORDER BY ir.import_id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getImportDetailsMap(array $receipts): array {
        $map = [];
        if (empty($receipts)) {
            return $map;
        }
        $stmt = $this->pdo->prepare(
            'SELECT id.*, b.title
             FROM import_details id
             LEFT JOIN books b ON id.book_id = b.book_id
             WHERE id.import_id = :iid'
        );
        foreach ($receipts as $r) {
            $iid = (int)$r['import_id'];
            $stmt->execute(['iid' => $iid]);
            $map[$iid] = $stmt->fetchAll();
        }
        return $map;
    }
}
