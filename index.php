<?php
session_start();


if(!isset($_SESSION['products'])){
    $_SESSION['products'] = [
        ["id"=>1,"name"=>"Laptop","description"=>"Powerful gaming laptop","price"=>1200.99,"category"=>"Electronics","image"=>""],
        ["id"=>2,"name"=>"Headphones","description"=>"Noise-cancelling wireless headphones","price"=>199.5,"category"=>"Accessories","image"=>""]
    ];
}

$categories = ["Electronics"=>"Electronics","Accessories"=>"Accessories","Clothes"=>"Clothes","Food"=>"Food"];

$submitted = ["name"=>"","description"=>"","price"=>"","category"=>"","image"=>""];
$errors = [];
$editing = false;
$edit_id = null;

function find_index($id){
    foreach($_SESSION['products'] as $i=>$p){
        if($p['id']==$id) return $i;
    }
    return null;
}

// Handle POST actions
if($_SERVER['REQUEST_METHOD']=="POST"){
    $action = $_POST['action'] ?? 'add';
    if($action=="delete"){
        $del_id = intval($_POST['delete_id']);
        $idx = find_index($del_id);
        if($idx!==null) array_splice($_SESSION['products'],$idx,1);
        header("Location: ".$_SERVER['PHP_SELF']); exit;
    } else {
        $submitted["name"] = trim($_POST['name']);
        $submitted["description"] = trim($_POST['description']);
        $submitted["price"] = trim($_POST['price']);
        $submitted["category"] = trim($_POST['category']);
        $submitted["image"] = trim($_POST['image'] ?? "");

        if($submitted["name"]=="") $errors['name']="Name required";
        if($submitted["description"]=="") $errors['description']="Description required";
        if($submitted["price"]=="" || !is_numeric($submitted["price"]) || floatval($submitted["price"])<=0) $errors['price']="Price must be positive number";
        if($submitted["category"]=="" || !array_key_exists($submitted["category"],$categories)) $errors['category']="Select category";

        $isUpdate = ($action=="update");
        if($isUpdate){
            $edit_id = intval($_POST['edit_id']);
            $idx = find_index($edit_id);
            if($idx===null) $errors['general']="Product not found for update";
        }

        if(empty($errors)){
            if($isUpdate){
                $_SESSION['products'][$idx] = [
                    "id"=>$edit_id,
                    "name"=>$submitted["name"],
                    "description"=>$submitted["description"],
                    "price"=>floatval($submitted["price"]),
                    "category"=>$submitted["category"],
                    "image"=>$submitted["image"]
                ];
            } else {
                $new_id = 1;
                foreach($_SESSION['products'] as $p) if($p['id']>=$new_id) $new_id=$p['id']+1;
                $_SESSION['products'][] = [
                    "id"=>$new_id,
                    "name"=>$submitted["name"],
                    "description"=>$submitted["description"],
                    "price"=>floatval($submitted["price"]),
                    "category"=>$submitted["category"],
                    "image"=>$submitted["image"]
                ];
            }
            $submitted = ["name"=>"","description"=>"","price"=>"","category"=>"","image"=>""];
            header("Location: ".$_SERVER['PHP_SELF']); exit;
        }
    }
}

// Handle GET edit
if($_SERVER['REQUEST_METHOD']=="GET" && isset($_GET['edit_id'])){
    $edit_id = intval($_GET['edit_id']);
    $idx = find_index($edit_id);
    if($idx!==null){
        $submitted = $_SESSION['products'][$idx];
        $editing = true;
    } else {
        header("Location: ".$_SERVER['PHP_SELF']); exit;
    }
}

$products = $_SESSION['products'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Product Inventory</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>.thumb{max-width:80px;}</style>
</head>
<body class="bg-light">
<div class="container my-5">
<h2 class="mb-4">Product Inventory</h2>

<div class="row">
<div class="col-md-4">
    <div class="card p-3 mb-4">
        <h5><?= $editing ? "Edit Product" : "Add Product" ?></h5>
        <?php if(isset($errors['general'])): ?>
            <div class="alert alert-danger"><?= $errors['general'] ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="<?= $editing ? "update":"add" ?>">
            <?php if($editing): ?><input type="hidden" name="edit_id" value="<?= $edit_id ?>"><?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input class="form-control <?= isset($errors['name'])?"is-invalid":"" ?>" name="name" value="<?= htmlspecialchars($submitted['name']) ?>">
                <?php if(isset($errors['name'])): ?><div class="invalid-feedback"><?= $errors['name'] ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <input class="form-control <?= isset($errors['description'])?"is-invalid":"" ?>" name="description" value="<?= htmlspecialchars($submitted['description']) ?>">
                <?php if(isset($errors['description'])): ?><div class="invalid-feedback"><?= $errors['description'] ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Price</label>
                <input class="form-control <?= isset($errors['price'])?"is-invalid":"" ?>" name="price" value="<?= htmlspecialchars($submitted['price']) ?>">
                <?php if(isset($errors['price'])): ?><div class="invalid-feedback"><?= $errors['price'] ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Category</label>
                <select class="form-select <?= isset($errors['category'])?"is-invalid":"" ?>" name="category">
                    <option value="">Select</option>
                    <?php foreach($categories as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= ($submitted['category']==$k)?"selected":"" ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if(isset($errors['category'])): ?><div class="invalid-feedback"><?= $errors['category'] ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Image URL</label>
                <input class="form-control" name="image" value="<?= htmlspecialchars($submitted['image']) ?>">
            </div>
            <button class="btn <?= $editing?"btn-success":"btn-primary" ?>"><?= $editing ? "Update":"Add" ?></button>
            <?php if($editing): ?><a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary">Cancel</a><?php endif; ?>
        </form>
    </div>
</div>

<div class="col-md-8">
    <div class="card p-3">
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-dark">
                <tr><th>ID</th><th>Image</th><th>Name</th><th>Description</th><th>Price</th><th>Category</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach($products as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><?php if($p['image']!=""): ?><img src="<?= htmlspecialchars($p['image']) ?>" class="thumb"><?php else: ?>—<?php endif;?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['description']) ?></td>
                    <td><?= number_format($p['price'],2) ?></td>
                    <td><?= htmlspecialchars($p['category']) ?></td>
                    <td>
                        <a href="?edit_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Confirm delete?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
