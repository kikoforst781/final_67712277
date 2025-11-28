<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

// รองรับ PUT method override สำหรับ FormData
if ($method === 'POST' && isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
    $method = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'];
}

switch($method) {
    case 'GET':
        getEmployees($db);
        break;
    case 'POST':
        // ตรวจสอบว่ามีการอัพโหลดไฟล์หรือไม่
        if (isset($_FILES['image'])) {
            uploadEmployee($db);
        } else {
            addEmployee($db);
        }
        break;
    case 'PUT':
        updateEmployee($db);
        break;
    case 'DELETE':
        deleteEmployee($db);
        break;
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Method not allowed"));
        break;
}

// ดึงข้อมูลพนักงานทั้งหมด
function getEmployees($db) {
    $query = "SELECT * FROM employees ORDER BY emp_id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($employees);
}

// เพิ่มพนักงานใหม่ (พร้อมอัพโหลดรูป)
function uploadEmployee($db) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    
    if(empty($first_name) || empty($last_name)) {
        http_response_code(400);
        echo json_encode(array("message" => "กรุณากรอกชื่อและนามสกุล"));
        return;
    }
    
    // จัดการอัพโหลดรูปภาพ
    $imageName = 'default-avatar.png';
    if(isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'JPG', 'JPEG', 'PNG', 'GIF'];
        $filename = $_FILES['image']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array($ext, $allowed)) {
            $imageName = time() . '_' . basename($filename);
            $uploadPath = __DIR__ . '/uploads/' . $imageName;
            
            if(!move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                http_response_code(500);
                echo json_encode(array("message" => "ไม่สามารถอัพโหลดรูปภาพได้"));
                return;
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "รองรับเฉพาะไฟล์ jpg, jpeg, png, gif เท่านั้น"));
            return;
        }
    }
    
    // บันทึกข้อมูลลงฐานข้อมูล
    $query = "INSERT INTO employees (first_name, last_name, address, phone, image) 
              VALUES (:first_name, :last_name, :address, :phone, :image)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":first_name", $first_name);
    $stmt->bindParam(":last_name", $last_name);
    $stmt->bindParam(":address", $address);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":image", $imageName);
    
    if($stmt->execute()) {
        http_response_code(201);
        echo json_encode(array(
            "message" => "เพิ่มพนักงานสำเร็จ",
            "id" => $db->lastInsertId(),
            "image" => $imageName
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "ไม่สามารถเพิ่มพนักงานได้"));
    }
}

// เพิ่มพนักงานใหม่ (แบบ JSON - สำหรับกรณีไม่มีรูป)
function addEmployee($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->first_name) && !empty($data->last_name)) {
        $image = $data->image ?? 'default-avatar.png';
        
        $query = "INSERT INTO employees (first_name, last_name, address, phone, image) 
                  VALUES (:first_name, :last_name, :address, :phone, :image)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":first_name", $data->first_name);
        $stmt->bindParam(":last_name", $data->last_name);
        $stmt->bindParam(":address", $data->address);
        $stmt->bindParam(":phone", $data->phone);
        $stmt->bindParam(":image", $image);
        
        if($stmt->execute()) {
            http_response_code(201);
            echo json_encode(array("message" => "เพิ่มพนักงานสำเร็จ", "id" => $db->lastInsertId()));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "ไม่สามารถเพิ่มพนักงานได้"));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "กรุณากรอกข้อมูลให้ครบถ้วน"));
    }
}

// แก้ไขข้อมูลพนักงาน
function updateEmployee($db) {
    // ตรวจสอบว่ามีการอัพโหลดรูปใหม่หรือไม่
    if (isset($_FILES['image'])) {
        updateEmployeeWithImage($db);
    } else {
        updateEmployeeJSON($db);
    }
}

// แก้ไขพนักงาน (พร้อมอัพโหลดรูปใหม่)
function updateEmployeeWithImage($db) {
    $emp_id = $_POST['emp_id'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $old_image = $_POST['old_image'] ?? '';
    
    if(empty($emp_id) || empty($first_name) || empty($last_name)) {
        http_response_code(400);
        echo json_encode(array("message" => "กรุณากรอกข้อมูลให้ครบถ้วน"));
        return;
    }
    
    $imageName = $old_image;
    
    // จัดการอัพโหลดรูปภาพใหม่
    if(isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'JPG', 'JPEG', 'PNG', 'GIF'];
        $filename = $_FILES['image']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array($ext, $allowed)) {
            $imageName = time() . '_' . basename($filename);
            $uploadPath = __DIR__ . '/uploads/' . $imageName;
            
            if(move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                // ลบรูปเก่า (ถ้าไม่ใช่ default)
                if($old_image && $old_image !== 'default-avatar.png' && file_exists(__DIR__ . '/uploads/' . $old_image)) {
                    unlink(__DIR__ . '/uploads/' . $old_image);
                }
            }
        }
    }
    
    $query = "UPDATE employees 
              SET first_name = :first_name, 
                  last_name = :last_name, 
                  address = :address, 
                  phone = :phone, 
                  image = :image 
              WHERE emp_id = :emp_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":emp_id", $emp_id);
    $stmt->bindParam(":first_name", $first_name);
    $stmt->bindParam(":last_name", $last_name);
    $stmt->bindParam(":address", $address);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":image", $imageName);
    
    if($stmt->execute()) {
        http_response_code(200);
        echo json_encode(array(
            "message" => "แก้ไขข้อมูลสำเร็จ",
            "image" => $imageName
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "ไม่สามารถแก้ไขข้อมูลได้"));
    }
}

// แก้ไขพนักงาน (แบบ JSON - ไม่มีรูปใหม่)
function updateEmployeeJSON($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->emp_id) && !empty($data->first_name) && !empty($data->last_name)) {
        $query = "UPDATE employees 
                  SET first_name = :first_name, 
                      last_name = :last_name, 
                      address = :address, 
                      phone = :phone, 
                      image = :image 
                  WHERE emp_id = :emp_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":emp_id", $data->emp_id);
        $stmt->bindParam(":first_name", $data->first_name);
        $stmt->bindParam(":last_name", $data->last_name);
        $stmt->bindParam(":address", $data->address);
        $stmt->bindParam(":phone", $data->phone);
        $stmt->bindParam(":image", $data->image);
        
        if($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "แก้ไขข้อมูลสำเร็จ"));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "ไม่สามารถแก้ไขข้อมูลได้"));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "กรุณากรอกข้อมูลให้ครบถ้วน"));
    }
}

// ลบพนักงาน
function deleteEmployee($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->emp_id)) {
        // ดึงข้อมูลรูปภาพก่อนลบ
        $query = "SELECT image FROM employees WHERE emp_id = :emp_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":emp_id", $data->emp_id);
        $stmt->execute();
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // ลบข้อมูลในฐานข้อมูล
        $query = "DELETE FROM employees WHERE emp_id = :emp_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":emp_id", $data->emp_id);
        
        if($stmt->execute()) {
            // ลบรูปภาพ (ถ้าไม่ใช่ default)
            if($employee && $employee['image'] !== 'default-avatar.png') {
                $imagePath = __DIR__ . '/uploads/' . $employee['image'];
                if(file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }
            
            http_response_code(200);
            echo json_encode(array("message" => "ลบพนักงานสำเร็จ"));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "ไม่สามารถลบพนักงานได้"));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "ไม่พบรหัสพนักงาน"));
    }
}
?>