<?php
require_once 'config.php';
session_start();


if ($_SERVER['REQUEST_METHOD'] == 'GET') {
  
    if (isset($_GET['all'])) {
        $sql = "SELECT * FROM products";
        $result = $conn->query($sql);
        $products = $result->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($products);
    }
    
    
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $sql = "SELECT * FROM products WHERE id=$id";
        $result = $conn->query($sql);
        $product = $result->fetch(PDO::FETCH_ASSOC);
        echo json_encode($product);
    }
    
  
    if (isset($_GET['gender'])) {
        $gender = $_GET['gender'];
        $sql = "SELECT * FROM products WHERE gender='$gender'";
        $result = $conn->query($sql);
        $products = $result->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($products);
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
   
    if ($_SESSION['user_role'] != 'admin') {
        echo "Unauthorized!";
        exit;
    }
    
    $name = $_POST['name'];
    $category = $_POST['category'];
    $gender = $_POST['gender'];
    $brand = $_POST['brand'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    
    $sql = "INSERT INTO products (name, category, gender, brand, price, quantity) 
            VALUES ('$name', '$category', '$gender', '$brand', '$price', '$quantity')";
    
    if ($conn->query($sql)) {
        echo "Product added successfully!";
    } else {
        echo "Error: " . $conn->error;
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    parse_str(file_get_contents("php://input"), $_PUT);
    
    $id = $_PUT['id'];
    $name = $_PUT['name'];
    $price = $_PUT['price'];
    
    $sql = "UPDATE products SET name='$name', price='$price' WHERE id=$id";
    
    if ($conn->query($sql)) {
        echo "Product updated!";
    } else {
        echo "Error: " . $conn->error;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
    parse_str(file_get_contents("php://input"), $_DELETE);
    
    $id = $_DELETE['id'];
    $sql = "DELETE FROM products WHERE id=$id";
    
    if ($conn->query($sql)) {
        echo "Product deleted!";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
