<?php
// Bật hiển thị lỗi
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 1. Phân tích URL
$request_uri = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$segments = explode('/', trim($request_uri, '/'));


// Gán giá trị mặc định
$resource = $segments[0] ?: 'home'; // Dùng 'home' làm mặc định
$action = $segments[1] ?? 'index';
$id = $segments[2] ?? null;
 
// 2. Xử lý trang chủ (route đặc biệt)
if ($resource == 'home') {
    include_once '../views/layouts/header.php';
    echo "<h1>Trang chủ</h1>";
    echo "<p>Chào mừng đến với trang quản trị VStudy.</p>";
    include_once '../views/layouts/footer.php';
    exit;
}

// 3. Định tuyến động (Dynamic Controller Resolution)

// QUY ƯỚC:
// URL 'kihoc'     -> File 'controllers/KihocController.php'     -> Class 'KihocController'
// URL 'truonghoc' -> File 'controllers/TruonghocController.php' -> Class 'TruonghocController'
// URL 'loaihoso'  -> File 'controllers/LoaihosoController.php'  -> Class 'LoaihosoController'
// ... (và cứ thế)

$controllerName = ucfirst($resource) . 'Controller';
$controllerFile = '../controllers/' . $controllerName . '.php';

// 4. Kiểm tra và khởi tạo Controller
if (!file_exists($controllerFile)) {
    http_response_code(404);
    echo "404 Not Found - Không tìm thấy file Controller: $controllerFile";
    exit;
}

include_once $controllerFile;

if (!class_exists($controllerName)) {
    http_response_code(500);
    echo "500 Server Error - Không tìm thấy Class: $controllerName trong file $controllerFile";
    exit;
}

$controller = new $controllerName();

// 5. Định tuyến hành động (Action Routing)
$method = $_SERVER['REQUEST_METHOD'];
$actionExists = method_exists($controller, $action);

try {
    if ($actionExists && $action == 'index' && $method == 'GET') {
        $controller->index();
    } elseif ($actionExists && $action == 'create' && $method == 'GET') {
        $controller->create();
    } elseif ($actionExists && $action == 'store' && $method == 'POST') {
        $controller->store();
    } elseif ($actionExists && $action == 'edit' && $id && $method == 'GET') {
        $controller->edit($id);
    } elseif ($actionExists && $action == 'update' && $method == 'POST') {
        $controller->update(); // Giả định 'update' tự lấy ID từ $_POST
    } elseif ($actionExists && $action == 'delete' && $id && $method == 'GET') {
        // CẢNH BÁO BẢO MẬT: Xem ghi chú bên dưới!
        $controller->delete($id);
    } else {
        // Fallback: Nếu action không tồn tại, hoặc method/id không khớp
        // -> quay về trang index() của controller đó
        if (method_exists($controller, 'index')) {
            $controller->index();
        } else {
            // Trường hợp controller không có cả hàm index()
            throw new Exception("Hành động mặc định 'index' không tồn tại trên $controllerName.");
        }
    }
} catch (Exception $e) {
    // Bắt các lỗi chung từ bên trong Controller (ví dụ: lỗi SQL)
    http_response_code(500);
    echo "Đã xảy ra lỗi: " . $e->getMessage();
    // (Trong thực tế, bạn nên ghi log lỗi thay vì echo)
}