<?php
session_start();
require_once 'conexion.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $message = 'Complete ambos campos';
    } else {
        $conn = getConn();
        $stmt = $conn->prepare('SELECT id,name,email,password,role FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($user = $res->fetch_assoc()) {
            if ($password === $user['password']) {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
                $stmt->close(); 
                $conn->close();
                if ($user['role'] === 'ADMIN') header('Location: dashboard_admin.php');
                else header('Location: dashboard_docente.php');
                exit;
            } else {
                $message = 'Contraseña incorrecta';
            }
        } else {
            $message = 'Usuario no encontrado';
        }

        $stmt->close();
        $conn->close();
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Portal Estudiantil - ITCA Fepade</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap');

* {
  font-family: 'Poppins', sans-serif;
  box-sizing: border-box;
}

body {
  margin: 0;
  height: 100vh;
  display: flex;
  background-color: #fff;
}

/* Mitad izquierda */
.left-section {
  flex: 1;
  background: url('assets/img/banner_itca.png') center center/cover no-repeat;
}

/* Mitad derecha con formulario centrado */
.right-section {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: center;
  background-color: #fff;
  padding: 2rem;
}

.form-container {
  width: 100%;
  max-width: 380px;
  text-align: center;
}

.form-container img {
  width: 160px;
  margin-bottom: 1rem;
}

.form-container h3 {
  color: #a6192e;
  margin-bottom: 1.5rem;
  font-weight: 600;
}

.form-control {
  border-radius: 10px;
  margin-bottom: 1rem;
  padding: 0.75rem;
  border: 1px solid #ccc;
}

.btn-primary {
  width: 100%;
  border-radius: 10px;
  background-color: #a6192e;
  border: none;
  padding: 0.75rem;
  font-weight: 500;
}

.btn-primary:hover {
  background-color: #8c1527;
}

.alert {
  background-color: rgba(255,0,0,0.1);
  border: none;
  color: #a6192e;
  border-radius: 10px;
  padding: 0.5rem;
  margin-bottom: 1rem;
}

a {
  text-decoration: none;
  color: #a6192e;
  font-size: 0.9rem;
}

a:hover {
  text-decoration: underline;
}

@media (max-width: 768px) {
  body {
    flex-direction: column;
  }
  .left-section {
    height: 200px;
  }
  .right-section {
    padding: 2rem;
  }
}
</style>
</head>
<body>

  <!-- Sección izquierda con imagen -->
  <div class="left-section">
      <img src="assets\img\banner.png" alt="Logo ITCA Fepade">
  </div>

  <!-- Sección derecha centrada -->
  <div class="right-section">
    <div class="form-container">
      <img src="https://apps.itca.edu.sv/portalestudiantil/img/Logo_nuevo.png" alt="Logo ITCA Fepade">
      <h3>Educación Continua</h3>

      <?php if ($message): ?>
        <div class="alert"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <form method="post">
        <input type="email" name="email" class="form-control" placeholder="Correo institucional" required>
        <input type="password" name="password" class="form-control" placeholder="Contraseña" required>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión
        </button>
      </form>

      <div class="mt-3">
        <a href="#">¿Olvidó su contraseña?</a>
      </div>
    </div>
  </div>

</body>
</html>
