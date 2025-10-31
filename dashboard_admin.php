<?php
session_start();
require_once 'conexion.php';
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if ($_SESSION['user']['role'] !== 'ADMIN') { die('Acceso denegado'); }

$mysqli = getConn();
$error = '';
$success = '';

function e($v){ return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// POST Logic
if ($_SERVER['REQUEST_METHOD']==='POST'){

    // Solicitudes
    if(isset($_POST['approve_request'])){
        $rid=intval($_POST['approve_request']);
        $stmt=$mysqli->prepare("SELECT r.*, p.stock FROM requests r JOIN products p ON r.product_id=p.id WHERE r.id=?");
        $stmt->bind_param("i",$rid); $stmt->execute(); $req=$stmt->get_result()->fetch_assoc();
        if(!$req) $error="Solicitud no encontrada";
        elseif($req['status']!=='PENDIENTE') $error="Ya procesada";
        elseif($req['quantity']>$req['stock']) $error="Stock insuficiente";
        else{
            $newstock=$req['stock']-$req['quantity'];
            $admin_id=$_SESSION['user']['id'];
            $mysqli->begin_transaction();
            $mysqli->query("UPDATE products SET stock=$newstock WHERE id=".$req['product_id']);
            $stmt2=$mysqli->prepare("UPDATE requests SET status='APROBADA', approved_by=?, approved_at=NOW() WHERE id=?");
            $stmt2->bind_param("ii",$admin_id,$rid); $stmt2->execute();
            $stmt3=$mysqli->prepare("INSERT INTO inventory_transactions (product_id,user_id,quantity,TYPE,note) VALUES (?,?,?,?,?)");
            $type='EXIT'; $note='Aprobado por Admin '.$admin_id;
            $stmt3->bind_param("iiiss",$req['product_id'],$req['user_id'],$req['quantity'],$type,$note); $stmt3->execute();
            $mysqli->commit();
            $success="Solicitud aprobada. Estado: PROCESADA";
        }
    }
    elseif(isset($_POST['reject_request'])){
        $rid=intval($_POST['reject_request']);
        $mysqli->query("UPDATE requests SET status='RECHAZADA' WHERE id=$rid");
        $success="Solicitud rechazada. Estado: PROCESADA";
    }

    // Usuarios
    elseif(isset($_POST['add_user'])){
        $name=trim($_POST['name']); $email=trim($_POST['email']); $pass=trim($_POST['password']); $role=$_POST['role'];
        if($name==''||$email==''||$pass=='') $error="Campos incompletos";
        else{
            $stmt=$mysqli->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss",$name,$email,$pass,$role); $stmt->execute(); $success="Usuario creado";
        }
    }
    elseif(isset($_POST['edit_user'])){
        $id=intval($_POST['edit_user']); $name=$_POST['name']; $email=$_POST['email']; $role=$_POST['role'];
        $stmt=$mysqli->prepare("UPDATE users SET name=?,email=?,role=? WHERE id=?"); $stmt->bind_param("sssi",$name,$email,$role,$id); $stmt->execute();
        $success="Usuario actualizado";
    }
    elseif(isset($_POST['delete_user'])){
        $id=intval($_POST['delete_user']); $mysqli->query("DELETE FROM users WHERE id=$id"); $success="Usuario eliminado";
    }

    // Productos
    elseif(isset($_POST['add_product'])){
        $sku=$_POST['sku']; $name=$_POST['pname']; $desc=$_POST['pdesc']; $stock=intval($_POST['pstock']); $min=intval($_POST['pmin']); $cat=$_POST['pcat']?:null;
        $stmt=$mysqli->prepare("INSERT INTO products (sku,name,description,stock,min_stock,category_id) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("sssiii",$sku,$name,$desc,$stock,$min,$cat); $stmt->execute(); $success="Producto agregado";
    }
    elseif(isset($_POST['edit_product'])){
        $id=intval($_POST['edit_product']); $sku=$_POST['sku']; $name=$_POST['pname']; $desc=$_POST['pdesc']; $stock=intval($_POST['pstock']); $min=intval($_POST['pmin']); $cat=$_POST['pcat']?:null;
        $stmt=$mysqli->prepare("UPDATE products SET sku=?,name=?,description=?,stock=?,min_stock=?,category_id=? WHERE id=?");
        $stmt->bind_param("sssiiii",$sku,$name,$desc,$stock,$min,$cat,$id); $stmt->execute(); $success="Producto actualizado";
    }
    elseif(isset($_POST['delete_product'])){
        $id=intval($_POST['delete_product']); $mysqli->query("DELETE FROM products WHERE id=$id"); $success="Producto eliminado";
    }

    // Categorías
    elseif(isset($_POST['add_category'])){
        $cname=trim($_POST['cname']); if($cname==='') $error="Nombre vacío"; else{$stmt=$mysqli->prepare("INSERT INTO categories (name) VALUES (?)"); $stmt->bind_param("s",$cname); $stmt->execute(); $success="Categoría creada";}
    }
    elseif(isset($_POST['edit_category'])){
        $id=intval($_POST['edit_category']); $cname=$_POST['cname'];
        $stmt=$mysqli->prepare("UPDATE categories SET name=? WHERE id=?"); $stmt->bind_param("si",$cname,$id); $stmt->execute(); $success="Categoría actualizada";
    }
    elseif(isset($_POST['delete_category'])){
        $id=intval($_POST['delete_category']); $mysqli->query("DELETE FROM categories WHERE id=$id"); $success="Categoría eliminada";
    }
}

// Consultas
$requests=$mysqli->query("SELECT r.*, p.name AS product_name, u.name AS requester, r.note FROM requests r JOIN products p ON r.product_id=p.id JOIN users u ON r.user_id=u.id ORDER BY r.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$users=$mysqli->query("SELECT * FROM users")->fetch_all(MYSQLI_ASSOC);
$products=$mysqli->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id")->fetch_all(MYSQLI_ASSOC);
$categories=$mysqli->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>AMACCS Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{background:#f8f9fa;} 
.nav-link.active{background:#0d6efd!important;color:#fff!important;}
.card-stats{margin-bottom:1rem;}
</style>
</head>
<body>
<nav class="navbar navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand">AMACCS Admin</a>
    <div><span class="text-white me-3"><?= e($_SESSION['user']['name']) ?></span>
    <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a></div>
  </div>
</nav>

<div class="container-fluid mt-3">
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<?php if($success):?><div class="alert alert-success"><?=e($success)?></div><?php endif;?>

<ul class="nav nav-tabs" role="tablist">
<li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#dash">Dashboard</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#reqs">Solicitudes</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#users">Usuarios</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#prods">Productos</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#cats">Categorías</button></li>
</ul>

<div class="tab-content mt-3">

<!-- DASHBOARD -->
<div class="tab-pane fade show active" id="dash">
  <div class="row g-3">
    <div class="col-lg-4 col-12"><div class="card card-stats p-3 shadow-sm text-center"><h6>Productos</h6><h3><?=count($products)?></h3></div></div>
    <div class="col-lg-4 col-12"><div class="card card-stats p-3 shadow-sm text-center"><h6>Usuarios</h6><h3><?=count($users)?></h3></div></div>
    <div class="col-lg-4 col-12"><div class="card card-stats p-3 shadow-sm text-center"><h6>Solicitudes</h6><h3><?=count($requests)?></h3></div></div>
  </div>
  <div class="row mt-3">
    <div class="col-lg-6 mb-3"><div class="card p-3 shadow-sm"><h6 class="text-center mb-2">📦 Stock por Producto</h6><canvas id="chartStock"></canvas></div></div>
    <div class="col-lg-6 mb-3"><div class="card p-3 shadow-sm"><h6 class="text-center mb-2">📋 Solicitudes por Estado</h6><canvas id="chartRequests"></canvas></div></div>
  </div>
</div>

<!-- SOLICITUDES -->
<div class="tab-pane fade" id="reqs">
<div class="table-responsive">
<table class="table table-bordered table-striped">
<thead><tr><th>ID</th><th>Producto</th><th>Solicitante</th><th>Cantidad</th><th>Nota</th><th>Estado</th><th>Acciones</th></tr></thead>
<tbody>
<?php foreach($requests as $r): ?>
<tr>
<td><?=e($r['id'])?></td>
<td><?=e($r['product_name'])?></td>
<td><?=e($r['requester'])?></td>
<td><?=e($r['quantity'])?></td>
<td><?=e($r['note'])?></td>
<td><?=e($r['status'])?></td>
<td>
<?php if($r['status']=='PENDIENTE'): ?>
<form method="post" class="d-inline"><button name="approve_request" value="<?=$r['id']?>" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Aprobar</button></form>
<form method="post" class="d-inline"><button name="reject_request" value="<?=$r['id']?>" class="btn btn-sm btn-danger"><i class="bi bi-x-lg"></i> Rechazar</button></form>
<?php else: ?>
<span class="text-secondary"><i class="bi bi-lock-fill"></i> Procesada</span>
<?php endif; ?>
</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>
</div>

<!-- USUARIOS -->
<div class="tab-pane fade" id="users">
<form method="post" class="mb-3 row g-2">
<div class="col"><input type="text" name="name" placeholder="Nombre" class="form-control" required></div>
<div class="col"><input type="email" name="email" placeholder="Email" class="form-control" required></div>
<div class="col"><input type="text" name="password" placeholder="Contraseña" class="form-control" required></div>
<div class="col"><select name="role" class="form-select"><option value="ADMIN">Admin</option><option value="TEACHER">Docente</option></select></div>
<div class="col"><button name="add_user" class="btn btn-primary">Agregar</button></div>
</form>
<table class="table table-bordered table-striped">
<thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Acciones</th></tr></thead>
<tbody>
<?php foreach($users as $u): ?>
<tr>
<td><?=e($u['id'])?></td>
<td><?=e($u['name'])?></td>
<td><?=e($u['email'])?></td>
<td><?=e($u['role'])?></td>
<td>
<!-- Editar -->
<button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editUser<?=$u['id']?>"><i class="bi bi-pencil"></i> Editar</button>
<form method="post" class="d-inline"><button name="delete_user" value="<?=$u['id']?>" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Eliminar</button></form>

<!-- Modal Editar -->
<div class="modal fade" id="editUser<?=$u['id']?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">Editar Usuario</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<form method="post">
<input type="hidden" name="edit_user" value="<?=$u['id']?>">
<div class="mb-2"><input type="text" name="name" value="<?=e($u['name'])?>" class="form-control" required></div>
<div class="mb-2"><input type="email" name="email" value="<?=e($u['email'])?>" class="form-control" required></div>
<div class="mb-2"><select name="role" class="form-select">
<option value="ADMIN" <?=($u['role']=='ADMIN'?'selected':'')?>>Admin</option>
<option value="TEACHER" <?=($u['role']=='TEACHER'?'selected':'')?>>Docente</option>
</select></div>
<button class="btn btn-primary">Guardar</button>
</form>
</div></div></div></div>
</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>

<!-- PRODUCTOS -->
<div class="tab-pane fade" id="prods">
<form method="post" class="mb-3 row g-2">
<div class="col"><input type="text" name="sku" placeholder="SKU" class="form-control" required></div>
<div class="col"><input type="text" name="pname" placeholder="Nombre" class="form-control" required></div>
<div class="col"><input type="text" name="pdesc" placeholder="Descripción" class="form-control"></div>
<div class="col"><input type="number" name="pstock" placeholder="Stock" class="form-control" required></div>
<div class="col"><input type="number" name="pmin" placeholder="Stock mínimo" class="form-control"></div>
<div class="col"><select name="pcat" class="form-select"><option value="">-- Categoría --</option>
<?php foreach($categories as $c): ?><option value="<?=$c['id']?>"><?=e($c['name'])?></option><?php endforeach;?>
</select></div>
<div class="col"><button name="add_product" class="btn btn-primary">Agregar</button></div>
</form>
<table class="table table-bordered table-striped">
<thead><tr><th>ID</th><th>SKU</th><th>Nombre</th><th>Stock</th><th>Categoría</th><th>Acciones</th></tr></thead>
<tbody>
<?php foreach($products as $p): ?>
<tr>
<td><?=e($p['id'])?></td>
<td><?=e($p['sku'])?></td>
<td><?=e($p['name'])?></td>
<td><?=e($p['stock'])?></td>
<td><?=e($p['category_name'])?></td>
<td>
<button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editProd<?=$p['id']?>"><i class="bi bi-pencil"></i> Editar</button>
<form method="post" class="d-inline"><button name="delete_product" value="<?=$p['id']?>" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Eliminar</button></form>

<!-- Modal Editar -->
<div class="modal fade" id="editProd<?=$p['id']?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">Editar Producto</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<form method="post">
<input type="hidden" name="edit_product" value="<?=$p['id']?>">
<div class="mb-2"><input type="text" name="sku" value="<?=e($p['sku'])?>" class="form-control" required></div>
<div class="mb-2"><input type="text" name="pname" value="<?=e($p['name'])?>" class="form-control" required></div>
<div class="mb-2"><input type="text" name="pdesc" value="<?=e($p['description'])?>" class="form-control"></div>
<div class="mb-2"><input type="number" name="pstock" value="<?=e($p['stock'])?>" class="form-control" required></div>
<div class="mb-2"><input type="number" name="pmin" value="<?=e($p['min_stock'])?>" class="form-control"></div>
<div class="mb-2"><select name="pcat" class="form-select">
<option value="">-- Categoría --</option>
<?php foreach($categories as $c): ?><option value="<?=$c['id']?>" <?=($p['category_id']==$c['id']?'selected':'')?>><?=e($c['name'])?></option><?php endforeach;?>
</select></div>
<button class="btn btn-primary">Guardar</button>
</form>
</div></div></div></div>
</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>

<!-- CATEGORÍAS -->
<div class="tab-pane fade" id="cats">
<form method="post" class="mb-3 row g-2">
<div class="col"><input type="text" name="cname" placeholder="Nombre categoría" class="form-control" required></div>
<div class="col"><button name="add_category" class="btn btn-primary">Agregar</button></div>
</form>
<table class="table table-bordered table-striped">
<thead><tr><th>ID</th><th>Nombre</th><th>Acciones</th></tr></thead>
<tbody>
<?php foreach($categories as $c): ?>
<tr>
<td><?=e($c['id'])?></td>
<td><?=e($c['name'])?></td>
<td>
<button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCat<?=$c['id']?>"><i class="bi bi-pencil"></i> Editar</button>
<form method="post" class="d-inline"><button name="delete_category" value="<?=$c['id']?>" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Eliminar</button></form>

<!-- Modal Editar -->
<div class="modal fade" id="editCat<?=$c['id']?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">Editar Categoría</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<form method="post">
<input type="hidden" name="edit_category" value="<?=$c['id']?>">
<div class="mb-2"><input type="text" name="cname" value="<?=e($c['name'])?>" class="form-control" required></div>
<button class="btn btn-primary">Guardar</button>
</form>
</div></div></div></div>
</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const productLabels = <?= json_encode(array_column($products,'name')) ?>;
const productStocks = <?= json_encode(array_column($products,'stock')) ?>;
const reqStatuses = <?= json_encode(array_column($requests,'status')) ?>;
const reqStatusCount = {
  'PENDIENTE': reqStatuses.filter(s=>s==='PENDIENTE').length,
  'APROBADA': reqStatuses.filter(s=>s==='APROBADA').length,
  'RECHAZADA': reqStatuses.filter(s=>s==='RECHAZADA').length
};

new Chart(document.getElementById('chartStock'),{
  type:'bar',
  data:{labels:productLabels,datasets:[{label:'Stock',data:productStocks,backgroundColor:'#0d6efd99'}]},
  options:{responsive:true,scales:{y:{beginAtZero:true}}}
});

new Chart(document.getElementById('chartRequests'),{
  type:'doughnut',
  data:{labels:Object.keys(reqStatusCount),datasets:[{data:Object.values(reqStatusCount),backgroundColor:['#6c757d','#198754','#dc3545']}]},
  options:{responsive:true,plugins:{legend:{position:'bottom'}}}
});
</script>
</body>
</html>
