<?php
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Auth.php';
require_once __DIR__ . '/../utils/PermissionHelper.php';
require_once __DIR__ . '/../utils/CSVImporter.php';

class SalesController {
    private $conn;
    
    public function __construct() {
        $this->conn = getDbConnection();
        $this->ensureSalesTable();
    }
    
    private function ensureSalesTable() {
        // Database setup is now handled automatically by Database class
        // This method is kept for backward compatibility but does nothing
    }
    
    public function index() {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }

            $currentUser = Auth::getCurrentUser($this->conn);
            if (!PermissionHelper::hasPermission($currentUser['permissions'], 'licenses', 'read')) {
                Response::forbidden('You do not have permission to view sales');
                return;
            }
            
            $sql = "SELECT s.*, c.name as client_name, c.email as client_email, c.phone as client_phone
                    FROM sales s
                    LEFT JOIN clients c ON s.client_id = c.id
                    WHERE s.user_id = :user_id
                    ORDER BY s.created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            Response::success($sales, 'Sales retrieved successfully');
        } catch (PDOException $e) {
            error_log("Get sales error: " . $e->getMessage());
            Response::error('Failed to fetch sales: ' . $e->getMessage());
        }
    }
    
    public function show($id) {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }

            $currentUser = Auth::getCurrentUser($this->conn);
            if (!PermissionHelper::hasPermission($currentUser['permissions'], 'licenses', 'read')) {
                Response::forbidden('You do not have permission to view sale details');
                return;
            }
            
            $sql = "SELECT s.*, c.name as client_name, c.email as client_email, c.phone as client_phone
                    FROM sales s
                    LEFT JOIN clients c ON s.client_id = c.id
                    WHERE s.id = :id AND s.user_id = :user_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            $sale = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($sale) {
                Response::success($sale, 'Sale retrieved successfully');
            } else {
                Response::notFound('Sale not found');
            }
        } catch (PDOException $e) {
            error_log("Get sale error: " . $e->getMessage());
            Response::error('Failed to fetch sale: ' . $e->getMessage());
        }
    }
    
    public function store() {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }

            $currentUser = Auth::getCurrentUser($this->conn);
            if (!PermissionHelper::hasPermission($currentUser['permissions'], 'licenses', 'add_sell_license')) {
                Response::forbidden('You do not have permission to sell licenses');
                return;
            }
            
            $data = json_decode(file_get_contents("php://input"), true);
            
            error_log("Sale creation request data: " . json_encode($data));
            
            // Validate required fields
            if (!isset($data['purchase_id']) || !isset($data['selling_amount']) || !isset($data['quantity'])) {
                Response::error('Missing required fields: purchase_id, selling_amount, quantity');
                return;
            }
            
            // client_id is NOT NULL in database, so we need to ensure it's provided
            if (empty($data['client_id'])) {
                Response::error('Client is required for sale');
                return;
            }
            
            $this->conn->beginTransaction();
            
            $checkPurchaseSql = "SELECT * FROM license_purchases WHERE id = :purchase_id AND user_id = :user_id";
            $checkStmt = $this->conn->prepare($checkPurchaseSql);
            $checkStmt->bindParam(':purchase_id', $data['purchase_id']);
            $checkStmt->bindParam(':user_id', $userId);
            $checkStmt->execute();
            $purchase = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$purchase) {
                $this->conn->rollBack();
                Response::error('Purchase not found');
                return;
            }
            
            if ($purchase['quantity'] < $data['quantity']) {
                $this->conn->rollBack();
                Response::error('Insufficient quantity in stock. Available: ' . $purchase['quantity']);
                return;
            }
            
            $saleId = $this->generateUUID();
            $sql = "INSERT INTO sales (
                        id, user_id, client_id, purchase_id, tool_name, vendor, invoice_no,
                        quantity, purchase_amount, purchase_gst, total_purchase_cost,
                        selling_amount, selling_gst, total_selling_price, net_gst_paid,
                        margin, sale_date, expiry_date, created_at, updated_at
                    ) VALUES (
                        :id, :user_id, :client_id, :purchase_id, :tool_name, :vendor, :invoice_no,
                        :quantity, :purchase_amount, :purchase_gst, :total_purchase_cost,
                        :selling_amount, :selling_gst, :total_selling_price, :net_gst_paid,
                        :margin, :sale_date, :expiry_date, NOW(), NOW()
                    )";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':id', $saleId);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':client_id', $data['client_id']);
            $stmt->bindParam(':purchase_id', $data['purchase_id']);
            
            // Set defaults from purchase if not provided
            $toolName = $data['tool_name'] ?? $purchase['tool_name'];
            $vendor = $data['vendor'] ?? $purchase['vendor'] ?? '';
            $stmt->bindParam(':tool_name', $toolName);
            $stmt->bindParam(':vendor', $vendor);
            
            $invoiceNo = $data['invoice_no'] ?? null;
            $stmt->bindParam(':invoice_no', $invoiceNo);
            $stmt->bindParam(':quantity', $data['quantity']);
            
            // Set defaults for financial fields
            $purchaseAmount = $data['purchase_amount'] ?? 0;
            $purchaseGst = $data['purchase_gst'] ?? 0;
            $totalPurchaseCost = $data['total_purchase_cost'] ?? 0;
            $sellingGst = $data['selling_gst'] ?? 0;
            $totalSellingPrice = $data['total_selling_price'] ?? 0;
            $netGstPaid = $data['net_gst_paid'] ?? 0;
            $margin = $data['margin'] ?? 0;
            
            $stmt->bindParam(':purchase_amount', $purchaseAmount);
            $stmt->bindParam(':purchase_gst', $purchaseGst);
            $stmt->bindParam(':total_purchase_cost', $totalPurchaseCost);
            $stmt->bindParam(':selling_amount', $data['selling_amount']);
            $stmt->bindParam(':selling_gst', $sellingGst);
            $stmt->bindParam(':total_selling_price', $totalSellingPrice);
            $stmt->bindParam(':net_gst_paid', $netGstPaid);
            $stmt->bindParam(':margin', $margin);
            
            $saleDate = $data['sale_date'] ?? date('Y-m-d');
            $stmt->bindParam(':sale_date', $saleDate);
            
            // Default expiry_date to purchase's expiration_date if not provided
            $expiryDate = $data['expiry_date'] ?? $purchase['expiration_date'] ?? null;
            $stmt->bindParam(':expiry_date', $expiryDate);
            
            error_log("Executing sale insert with data: ID=$saleId, Client={$data['client_id']}, Purchase={$data['purchase_id']}");
            $stmt->execute();
            
            $newQuantity = $purchase['quantity'] - $data['quantity'];
            $updatePurchaseSql = "UPDATE license_purchases SET quantity = :quantity, updated_at = NOW() WHERE id = :id";
            $updateStmt = $this->conn->prepare($updatePurchaseSql);
            $updateStmt->bindParam(':quantity', $newQuantity);
            $updateStmt->bindParam(':id', $data['purchase_id']);
            $updateStmt->execute();
            
            $this->conn->commit();
            
            Response::success(['id' => $saleId], 'Sale created successfully', 201);
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Create sale error: " . $e->getMessage());
            Response::error('Failed to create sale: ' . $e->getMessage());
        }
    }
    
    public function update($id) {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }

            $currentUser = Auth::getCurrentUser($this->conn);
            if (!PermissionHelper::hasPermission($currentUser['permissions'], 'licenses', 'update')) {
                Response::forbidden('You do not have permission to update sales');
                return;
            }
            
            $data = json_decode(file_get_contents("php://input"), true);
            
            $checkSql = "SELECT * FROM sales WHERE id = :id AND user_id = :user_id";
            $checkStmt = $this->conn->prepare($checkSql);
            $checkStmt->bindParam(':id', $id);
            $checkStmt->bindParam(':user_id', $userId);
            $checkStmt->execute();
            $sale = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$sale) {
                Response::notFound('Sale not found');
                return;
            }
            
            $fields = [];
            $params = [':id' => $id, ':user_id' => $userId];
            
            $allowedFields = ['client_id', 'invoice_no', 'selling_amount', 'selling_gst', 
                            'total_selling_price', 'net_gst_paid', 'margin', 'sale_date'];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                Response::error('No fields to update');
                return;
            }
            
            $fields[] = "updated_at = NOW()";
            
            $sql = "UPDATE sales SET " . implode(', ', $fields) . " WHERE id = :id AND user_id = :user_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            Response::success(null, 'Sale updated successfully');
        } catch (PDOException $e) {
            error_log("Update sale error: " . $e->getMessage());
            Response::error('Failed to update sale: ' . $e->getMessage());
        }
    }
    
    public function destroy($id) {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }

            $currentUser = Auth::getCurrentUser($this->conn);
            if (!PermissionHelper::hasPermission($currentUser['permissions'], 'licenses', 'delete')) {
                Response::forbidden('You do not have permission to delete sales');
                return;
            }
            
            $this->conn->beginTransaction();
            
            $getSaleSql = "SELECT * FROM sales WHERE id = :id AND user_id = :user_id";
            $getStmt = $this->conn->prepare($getSaleSql);
            $getStmt->bindParam(':id', $id);
            $getStmt->bindParam(':user_id', $userId);
            $getStmt->execute();
            $sale = $getStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$sale) {
                $this->conn->rollBack();
                Response::notFound('Sale not found');
                return;
            }
            
            $updatePurchaseSql = "UPDATE licenses SET quantity = quantity + :quantity, updated_at = NOW() WHERE id = :purchase_id";
            $updateStmt = $this->conn->prepare($updatePurchaseSql);
            $updateStmt->bindParam(':quantity', $sale['quantity']);
            $updateStmt->bindParam(':purchase_id', $sale['purchase_id']);
            $updateStmt->execute();
            
            $sql = "DELETE FROM sales WHERE id = :id AND user_id = :user_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            
            $this->conn->commit();
            
            Response::success(null, 'Sale deleted successfully');
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Delete sale error: " . $e->getMessage());
            Response::error('Failed to delete sale: ' . $e->getMessage());
        }
    }
    
    public function getNextInvoiceNumber() {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }
            
            $sql = "SELECT invoice_no FROM sales 
                    WHERE user_id = :user_id 
                    AND invoice_no LIKE 'CYB%' 
                    AND LENGTH(invoice_no) = 7
                    AND SUBSTRING(invoice_no, 4) REGEXP '^[0-9]+$'
                    ORDER BY CAST(SUBSTRING(invoice_no, 4) AS UNSIGNED) DESC 
                    LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            $lastInvoice = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($lastInvoice && $lastInvoice['invoice_no']) {
                $lastNumber = intval(substr($lastInvoice['invoice_no'], 3));
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }
            
            $nextInvoiceNo = 'CYB' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            
            Response::success(['invoice_no' => $nextInvoiceNo], 'Next invoice number generated successfully');
        } catch (PDOException $e) {
            error_log("Get next invoice number error: " . $e->getMessage());
            Response::error('Failed to generate invoice number: ' . $e->getMessage());
        }
    }
    
    private function generateUUID() {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
    
    public function importCSV() {
        try {
            $userId = Auth::getUserId();
            if (!$userId) {
                Response::unauthorized('Authentication required');
                return;
            }

            $currentUser = Auth::getCurrentUser($this->conn);
            if (!PermissionHelper::hasPermission($currentUser['permissions'], 'selling_licenses', 'import_csv')) {
                Response::forbidden('You do not have permission to import selling licenses');
                return;
            }

            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                Response::badRequest('CSV file is required');
                return;
            }

            $csvImporter = new CSVImporter();
            $rows = $csvImporter->parseCSV($_FILES['csv_file']['tmp_name']);
            
            if ($csvImporter->hasErrors()) {
                Response::badRequest(implode(', ', $csvImporter->getErrors()));
                return;
            }

            $imported = 0;
            $failed = 0;
            $errors = [];

            $this->conn->beginTransaction();

            foreach ($rows as $row) {
                try {
                    $lineNumber = $row['_line_number'];
                    
                    $quantity = isset($row['quantity']) ? intval($row['quantity']) : null;
                    $selling_amount = isset($row['selling_amount']) ? $csvImporter->parseNumber($row['selling_amount']) : null;
                    
                    if (!$quantity || !$selling_amount) {
                        $errors[] = "Line $lineNumber: Quantity and selling_amount are required";
                        $failed++;
                        continue;
                    }

                    $client_id = null;
                    if (isset($row['client_name']) && trim($row['client_name']) !== '') {
                        $clientName = trim($row['client_name']);
                        $clientStmt = $this->conn->prepare("SELECT id FROM clients WHERE name = ? AND user_id = ? LIMIT 1");
                        $clientStmt->execute([$clientName, $userId]);
                        $client = $clientStmt->fetch(PDO::FETCH_ASSOC);
                        if ($client) {
                            $client_id = $client['id'];
                        } else {
                            $errors[] = "Line $lineNumber: Client '$clientName' not found or not owned by you";
                            $failed++;
                            continue;
                        }
                    } else {
                        $errors[] = "Line $lineNumber: Client name is required";
                        $failed++;
                        continue;
                    }

                    $purchase_id = null;
                    if (isset($row['purchase_invoice_no']) && trim($row['purchase_invoice_no']) !== '') {
                        $invoiceNo = trim($row['purchase_invoice_no']);
                        $purchaseStmt = $this->conn->prepare("SELECT id, tool_name, vendor, quantity, expiration_date FROM license_purchases WHERE invoice_no = ? AND user_id = ? LIMIT 1");
                        $purchaseStmt->execute([$invoiceNo, $userId]);
                        $purchase = $purchaseStmt->fetch(PDO::FETCH_ASSOC);
                        if ($purchase) {
                            if ($purchase['quantity'] < $quantity) {
                                $errors[] = "Line $lineNumber: Insufficient quantity in purchase. Available: {$purchase['quantity']}, Required: $quantity";
                                $failed++;
                                continue;
                            }
                            $purchase_id = $purchase['id'];
                        } else {
                            $errors[] = "Line $lineNumber: Purchase with invoice '$invoiceNo' not found";
                            $failed++;
                            continue;
                        }
                    } else {
                        $errors[] = "Line $lineNumber: Purchase invoice number is required";
                        $failed++;
                        continue;
                    }

                    $saleId = $this->generateUUID();
                    $tool_name = isset($row['tool_name']) && trim($row['tool_name']) !== '' ? trim($row['tool_name']) : $purchase['tool_name'];
                    $vendor = isset($row['vendor']) && trim($row['vendor']) !== '' ? trim($row['vendor']) : ($purchase['vendor'] ?? '');
                    $invoice_no = isset($row['invoice_no']) && trim($row['invoice_no']) !== '' ? trim($row['invoice_no']) : null;
                    $selling_gst = isset($row['selling_gst']) ? $csvImporter->parseNumber($row['selling_gst']) : 0;
                    $sale_date = isset($row['sale_date']) ? $csvImporter->parseDate($row['sale_date']) : date('Y-m-d');
                    $expiry_date = isset($row['expiry_date']) ? $csvImporter->parseDate($row['expiry_date']) : ($purchase['expiration_date'] ?? null);
                    
                    $total_selling_price = $selling_amount + ($selling_amount * $selling_gst / 100);
                    
                    $purchase_amount = isset($row['purchase_amount']) ? $csvImporter->parseNumber($row['purchase_amount']) : 0;
                    $purchase_gst = isset($row['purchase_gst']) ? $csvImporter->parseNumber($row['purchase_gst']) : 0;
                    $total_purchase_cost = $purchase_amount + ($purchase_amount * $purchase_gst / 100);
                    $net_gst_paid = $selling_gst - $purchase_gst;
                    $margin = $total_selling_price - $total_purchase_cost;

                    $sql = "INSERT INTO sales (
                        id, user_id, client_id, purchase_id, tool_name, vendor, invoice_no,
                        quantity, purchase_amount, purchase_gst, total_purchase_cost,
                        selling_amount, selling_gst, total_selling_price, net_gst_paid,
                        margin, sale_date, expiry_date
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    
                    $stmt = $this->conn->prepare($sql);
                    $stmt->execute([
                        $saleId,
                        $userId,
                        $client_id,
                        $purchase_id,
                        $tool_name,
                        $vendor,
                        $invoice_no,
                        $quantity,
                        $purchase_amount,
                        $purchase_gst,
                        $total_purchase_cost,
                        $selling_amount,
                        $selling_gst,
                        $total_selling_price,
                        $net_gst_paid,
                        $margin,
                        $sale_date,
                        $expiry_date
                    ]);
                    
                    $updateStmt = $this->conn->prepare("UPDATE license_purchases SET quantity = quantity - ? WHERE id = ?");
                    $updateStmt->execute([$quantity, $purchase_id]);
                    
                    $imported++;
                } catch (Exception $e) {
                    $errors[] = "Line $lineNumber: " . $e->getMessage();
                    $failed++;
                }
            }

            $this->conn->commit();

            $result = [
                'imported' => $imported,
                'failed' => $failed,
                'total' => count($rows),
                'errors' => $errors,
                'warnings' => $csvImporter->getWarnings()
            ];

            if ($failed > 0) {
                Response::success($result, "Import completed with errors: $imported imported, $failed failed", 200);
            } else {
                Response::success($result, "Successfully imported $imported sales", 200);
            }
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Import CSV error: " . $e->getMessage());
            Response::error('Failed to import CSV: ' . $e->getMessage());
        }
    }
    
    public function downloadTemplate() {
        $columns = [
            'client_name',
            'purchase_invoice_no',
            'tool_name',
            'vendor',
            'invoice_no',
            'quantity',
            'selling_amount',
            'selling_gst',
            'purchase_amount',
            'purchase_gst',
            'sale_date',
            'expiry_date'
        ];
        
        $csvContent = CSVImporter::generateTemplate($columns);
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="sales_import_template.csv"');
        header('Cache-Control: max-age=0');
        
        echo $csvContent;
        exit;
    }
}
