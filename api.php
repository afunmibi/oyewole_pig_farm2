<?php
// CORS: echo back Origin when present and allow credentials for cross-origin requests from Live Server
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$allowed_local_origins = [
    'http://127.0.0.1:5500',
    'http://localhost:5500',
    'http://127.0.0.1',
    'http://localhost'
];
if ($origin && in_array($origin, $allowed_local_origins)) {
    header("Access-Control-Allow-Origin: $origin");
} else {
    header("Access-Control-Allow-Origin: http://localhost");
}
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Origin, Content-Type, Accept, Authorization, X-Requested-With");

// Respond to OPTIONS preflight and exit
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session so we can check admin login status for non-GET operations
if (session_status() === PHP_SESSION_NONE) session_start();

// Helper: standardized JSON response
function respond($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data);
    exit();
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "oyewole_farms2";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    respond(["success" => false, "message" => "Connection failed: " . $conn->connect_error], 500);
}

// File upload configuration
$uploadDir = 'uploads/';
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

// Create uploads directory if it doesn't exist
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Support method override: allow sending a POST with _method=PUT (useful for FormData uploads)
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && isset($_POST['_method']) && strtoupper($_POST['_method']) === 'PUT') {
    $method = 'PUT';
}

// Require authentication for mutating requests
if (!in_array($method, ['GET', 'OPTIONS'])) {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        respond(["success" => false, "message" => "Authentication required"], 401);
    }
}

// Handle file upload function
function handleFileUpload($existingImage = null) {
    global $uploadDir, $allowedTypes, $maxFileSize;

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        return $existingImage;
    }

    $file = $_FILES['image'];

    // Validate file size
    if ($file['size'] > $maxFileSize) {
        throw new Exception('File size too large. Maximum size is 5MB.');
    }

    // Validate extension
    $originalName = $file['name'];
    $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg','jpeg','png','gif','webp'];
    if (!in_array($fileExtension, $allowedExtensions)) {
        throw new Exception('Invalid file extension. Allowed: ' . implode(', ', $allowedExtensions));
    }

    // Validate MIME type
    $fileType = mime_content_type($file['tmp_name']);
    if (!in_array($fileType, $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.');
    }

    // Sanitize original name and generate safe unique filename
    $base = pathinfo($originalName, PATHINFO_FILENAME);
    $base = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base);
    $fileName = $base . '_' . uniqid() . '.' . $fileExtension;
    $filePath = rtrim($uploadDir, '/') . '/' . $fileName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Failed to move uploaded file.');
    }

    // Set safe permissions
    @chmod($filePath, 0644);

    // Delete old image if it exists and is within uploads directory
    if ($existingImage && file_exists($existingImage) && strpos($existingImage, $uploadDir) !== false) {
        @unlink($existingImage);
    }

    return $filePath;
}

// Handle PUT request - FIXED VERSION
if ($method == 'PUT') {
    try {
        // If PHP has already parsed form data (client sent POST with _method=PUT), use $_POST/$_FILES
        if (isset($_POST['id'])) {
            // Validate required fields
            if (empty($_POST['name'])) {
                throw new Exception('Product name is required');
            }

            $id = intval($_POST['id']);

            // Get existing image path
            $existingImage = null;
            $check_sql = "SELECT image FROM products WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $existingProduct = $check_result->fetch_assoc();
                $existingImage = $existingProduct['image'];
            } else {
                throw new Exception('Product not found');
            }
            $check_stmt->close();

            // Handle file upload
            $imagePath = $existingImage;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imagePath = handleFileUpload($existingImage);
            }

            // Handle explicit remove image request
            if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
                if ($existingImage && file_exists($existingImage) && strpos($existingImage, $uploadDir) !== false) {
                    @unlink($existingImage);
                }
                $imagePath = null;
            }

            // Extract data from form
            $name = $conn->real_escape_string($_POST['name']);
            $description = isset($_POST['description']) ? $conn->real_escape_string($_POST['description']) : null;
            $price = isset($_POST['price']) && $_POST['price'] !== '' ? floatval($_POST['price']) : null;
            $qty = isset($_POST['qty']) && $_POST['qty'] !== '' ? intval($_POST['qty']) : null;
            $available = isset($_POST['available']) ? $conn->real_escape_string($_POST['available']) : 'available';

            // Prepare SQL statement
            $sql = "UPDATE products SET name = ?, description = ?, price = ?, qty = ?, available = ?, image = ? \n                    WHERE id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdissi", $name, $description, $price, $qty, $available, $imagePath, $id);

            // Execute query
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    respond(["success" => true, "message" => "Product updated successfully", "image_path" => $imagePath], 200);
                } else {
                    respond(["success" => false, "message" => "Product not found or no changes made"], 404);
                }
            } else {
                throw new Exception('Error updating product: ' . $stmt->error);
            }

            $stmt->close();
            exit();
        }

        // Check if it's form data with file upload
        $isFormData = false;

        // Check Content-Type to determine if it's form data
        $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';

        if (strpos($contentType, 'multipart/form-data') !== false) {
            $isFormData = true;
        }

        if ($isFormData) {
            // Parse multipart form data for PUT
            $putData = [];
            $putFiles = [];
            
            // Get the raw input
            $input = file_get_contents('php://input');
            
            // Parse the multipart data manually
            $boundary = substr($contentType, strpos($contentType, 'boundary=') + 9);
            $parts = explode("--$boundary", $input);
            
            foreach ($parts as $part) {
                if (empty($part)) continue;
                
                // Check if this part contains a file
                if (strpos($part, 'filename=') !== false) {
                    // File upload
                    preg_match('/name="([^"]+)"; filename="([^"]+)"/', $part, $matches);
                    if (count($matches) === 3) {
                        $fieldName = $matches[1];
                        $fileName = $matches[2];
                        
                        // Extract file content
                        $fileContent = substr($part, strpos($part, "\r\n\r\n") + 4);
                        $fileContent = substr($fileContent, 0, -2); // Remove trailing \r\n
                        
                        // Create temporary file
                        $tmpFilePath = tempnam(sys_get_temp_dir(), 'put_upload_');
                        file_put_contents($tmpFilePath, $fileContent);
                        
                        $putFiles[$fieldName] = [
                            'name' => $fileName,
                            'type' => mime_content_type($tmpFilePath),
                            'tmp_name' => $tmpFilePath,
                            'error' => 0,
                            'size' => filesize($tmpFilePath)
                        ];
                    }
                } else {
                    // Regular form field
                    preg_match('/name="([^"]+)"\r\n\r\n(.*)/s', $part, $matches);
                    if (count($matches) === 3) {
                        $fieldName = $matches[1];
                        $fieldValue = rtrim($matches[2], "\r\n");
                        $putData[$fieldName] = $fieldValue;
                    }
                }
            }
            
            // Validate required fields
            if (!isset($putData['id']) || !isset($putData['name']) || empty($putData['name'])) {
                throw new Exception('Product ID and name are required');
            }
            
            $id = intval($putData['id']);
            
            // Get existing image path
            $existingImage = null;
            $check_sql = "SELECT image FROM products WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $existingProduct = $check_result->fetch_assoc();
                $existingImage = $existingProduct['image'];
            } else {
                throw new Exception('Product not found');
            }
            $check_stmt->close();
            
            // Handle file upload if new file provided
            $imagePath = $existingImage;
            if (isset($putFiles['image'])) {
                // Simulate $_FILES for the handleFileUpload function
                $_FILES['image'] = $putFiles['image'];
                $imagePath = handleFileUpload($existingImage);
            }

            // Support remove_image flag when parsing multipart PUT
            if (isset($putData['remove_image']) && $putData['remove_image'] == '1') {
                if ($existingImage && file_exists($existingImage) && strpos($existingImage, $uploadDir) !== false) {
                    @unlink($existingImage);
                }
                $imagePath = null;
            }
            
            // Extract data
            $name = $conn->real_escape_string($putData['name']);
            $description = isset($putData['description']) ? $conn->real_escape_string($putData['description']) : null;
            $price = isset($putData['price']) && $putData['price'] !== '' ? floatval($putData['price']) : null;
            $qty = isset($putData['qty']) && $putData['qty'] !== '' ? intval($putData['qty']) : null;
            $available = isset($putData['available']) ? $conn->real_escape_string($putData['available']) : 'available';
            
        } else {
            // Handle JSON request (for backward compatibility)
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['id']) || !isset($input['name']) || empty($input['name'])) {
                respond(["success" => false, "message" => "Product ID and name are required"], 400);
            }
            
            // Extract data from JSON
            $id = intval($input['id']);
            $name = $conn->real_escape_string($input['name']);
            $description = isset($input['description']) ? $conn->real_escape_string($input['description']) : null;
            $price = isset($input['price']) ? floatval($input['price']) : null;
            $qty = isset($input['qty']) ? intval($input['qty']) : null;
            $available = isset($input['available']) ? $conn->real_escape_string($input['available']) : 'available';
            $image = isset($input['image']) ? $conn->real_escape_string($input['image']) : null;
            
            $imagePath = $image;

            // If JSON request asks to remove image, delete existing file and clear imagePath
            if (isset($input['remove_image']) && $input['remove_image']) {
                // fetch existing image
                $check_sql = "SELECT image FROM products WHERE id = ?";
                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->bind_param("i", $id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                if ($check_result && $check_result->num_rows > 0) {
                    $existingProduct = $check_result->fetch_assoc();
                    $existingImg = $existingProduct['image'];
                    if ($existingImg && file_exists($existingImg) && strpos($existingImg, $uploadDir) !== false) {
                        @unlink($existingImg);
                    }
                }
                if (isset($check_stmt)) $check_stmt->close();
                $imagePath = null;
            }
        }
        
        // Prepare SQL statement
        $sql = "UPDATE products SET name = ?, description = ?, price = ?, qty = ?, available = ?, image = ? 
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdissi", $name, $description, $price, $qty, $available, $imagePath, $id);
        
        // Execute query
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                respond(["success" => true, "message" => "Product updated successfully", "image_path" => $imagePath], 200);
            } else {
                respond(["success" => false, "message" => "Product not found or no changes made"], 404);
            }
        } else {
            throw new Exception('Error updating product: ' . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        respond(["success" => false, "message" => $e->getMessage()], 400);
    }
    exit();
}

// Handle POST request with file upload (Add Product)
if ($method == 'POST') {
    try {
        // Check if it's form data with file upload
        if (isset($_POST['name'])) {
            // Validate required fields
            if (empty($_POST['name'])) {
                throw new Exception('Product name is required');
            }
            
            // Handle file upload
            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imagePath = handleFileUpload();
            }
            
            // Extract data from form
            $name = $conn->real_escape_string($_POST['name']);
            $description = isset($_POST['description']) ? $conn->real_escape_string($_POST['description']) : null;
            $price = isset($_POST['price']) && $_POST['price'] !== '' ? floatval($_POST['price']) : null;
            $qty = isset($_POST['qty']) && $_POST['qty'] !== '' ? intval($_POST['qty']) : null;
            $available = isset($_POST['available']) ? $conn->real_escape_string($_POST['available']) : 'available';
            
            // Prepare SQL statement
            $sql = "INSERT INTO products (name, description, price, qty, available, image) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdiss", $name, $description, $price, $qty, $available, $imagePath);
            
            // Execute query
            if ($stmt->execute()) {
                respond(["success" => true, "message" => "Product added successfully", "product_id" => $stmt->insert_id, "image_path" => $imagePath], 201);
            } else {
                throw new Exception('Error adding product: ' . $stmt->error);
            }
            
            $stmt->close();
            
        } else {
            // Handle JSON request (for backward compatibility)
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['name']) || empty($input['name'])) {
                http_response_code(400);
                echo json_encode(["message" => "Product name is required"]);
                exit();
            }
            
            // Extract data from JSON
            $name = $conn->real_escape_string($input['name']);
            $description = isset($input['description']) ? $conn->real_escape_string($input['description']) : null;
            $price = isset($input['price']) ? floatval($input['price']) : null;
            $qty = isset($input['qty']) ? intval($input['qty']) : null;
            $available = isset($input['available']) ? $conn->real_escape_string($input['available']) : 'available';
            $image = isset($input['image']) ? $conn->real_escape_string($input['image']) : null;
            
            // Prepare SQL statement
            $sql = "INSERT INTO products (name, description, price, qty, available, image) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdiss", $name, $description, $price, $qty, $available, $image);
            
            // Execute query
            if ($stmt->execute()) {
                respond(["success" => true, "message" => "Product added successfully", "product_id" => $stmt->insert_id], 201);
            } else {
                respond(["success" => false, "message" => "Error adding product: " . $stmt->error], 500);
            }
            
            $stmt->close();
        }
        
    } catch (Exception $e) {
        respond(["success" => false, "message" => $e->getMessage()], 400);
    }
    exit();
}

// Handle GET request to fetch product by ID
elseif ($method == 'GET' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    
    $sql = "SELECT id, name, description, price, qty, available, image, created_on 
            FROM products WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        respond(["success" => true, "product" => $product], 200);
    } else {
        respond(["success" => false, "message" => "Product not found"], 404);
    }
    
    $stmt->close();
}

// Handle GET request to fetch all products
elseif ($method == 'GET' && !isset($_GET['id'])) {
    $sql = "SELECT id, name, description, price, qty, available, image, created_on 
            FROM products ORDER BY created_on DESC";
    $result = $conn->query($sql);
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    respond(["success" => true, "products" => $products], 200);
}

// Handle DELETE request
elseif ($method == 'DELETE' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    
    // First get the image path to delete the file
    $check_sql = "SELECT image FROM products WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        respond(["success" => false, "message" => "Product not found"], 404);
    }
    
    $product = $check_result->fetch_assoc();
    $imagePath = $product['image'];
    $check_stmt->close();
    
    // Delete product from database
    $sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    
    if ($stmt->execute()) {
        // Delete image file if it exists
        if ($imagePath && file_exists($imagePath)) {
            unlink($imagePath);
        }
        
        respond(["success" => true, "message" => "Product deleted successfully"], 200);
    } else {
        respond(["success" => false, "message" => "Error deleting product: " . $stmt->error], 500);
    }
    
    $stmt->close();
}

else {
    respond(["success" => false, "message" => "Method not allowed"], 405);
}

$conn->close();
?>