<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!is_string($_SESSION['_login_csrf_token'] ?? null) || $_SESSION['_login_csrf_token'] === '') {
    $_SESSION['_login_csrf_token'] = bin2hex(random_bytes(32));
}

if(
    ($_SESSION['login'] ?? false) === true
    && is_string($_SESSION['role'] ?? null)
    && in_array(strtolower(trim($_SESSION['role'])), ['admin', 'kasir', 'dapur'], true)
){
    header('Location: ' . (strtolower(trim($_SESSION['role'])) === 'dapur' ? 'pesanan.php' : 'index.php'));
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login - Kedai Maung Boba</title>

<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Manrope',sans-serif;
}

body{
min-height:100vh;
background:#f8f6f3;
display:flex;
overflow-x:hidden;
}

/* =========================
   PANEL KIRI
========================= */

.login-left{
width:55%;
position:relative;

background:url('../assets/img/logo.png');
background-size:cover;
background-position:center;
background-repeat:no-repeat;
}

.overlay{
position:absolute;
inset:0;

background:
linear-gradient(180deg,rgba(25,16,11,.05) 20%,rgba(25,16,11,.82) 100%);
}

.login-brand{
position:absolute;
left:clamp(28px,6vw,88px);
right:clamp(28px,5vw,72px);
bottom:clamp(36px,7vh,80px);
z-index:1;
color:#fff;
}

.login-brand span{
display:inline-flex;
align-items:center;
gap:8px;
padding:8px 12px;
border:1px solid rgba(255,255,255,.25);
border-radius:999px;
background:rgba(255,255,255,.12);
font-size:11px;
font-weight:700;
letter-spacing:.08em;
text-transform:uppercase;
backdrop-filter:blur(8px);
}

.login-brand h1{
margin:18px 0 10px;
color:#fff;
font-size:clamp(32px,4vw,54px);
font-weight:800;
line-height:1.08;
letter-spacing:-1.5px;
}

.login-brand p{
max-width:400px;
margin:0;
color:rgba(255,255,255,.82);
font-size:15px;
line-height:1.7;
}

/* =========================
   PANEL KANAN
========================= */

.login-right{
width:45%;
display:flex;
justify-content:center;
align-items:center;
padding:40px;
background:#f8f6f3;
}

.login-card{
width:100%;
max-width:500px;

background:white;

padding:clamp(28px,4vw,46px);

border:1px solid rgba(92,56,34,.08);
border-radius:24px;

box-shadow:
0 24px 70px rgba(43,26,18,.12);
}

.login-card h2{
font-size:32px;
font-weight:700;
color:#222;
margin-bottom:10px;
}

.subtitle{
color:#777;
line-height:1.8;
margin-bottom:30px;
}

/* =========================
   FORM
========================= */

.form-group{
margin-bottom:20px;
}

.form-group label{
display:block;
margin-bottom:8px;
font-size:14px;
font-weight:700;
color:#333;
}

.input-box{
position:relative;
}

.left-icon{
position:absolute;
left:18px;
top:50%;
transform:translateY(-50%);
color:#999;
}

.toggle-pass{
position:absolute;
right:18px;
top:50%;
transform:translateY(-50%);
cursor:pointer;
color:#999;
}

.input-box input{
width:100%;
height:54px;

background:#fcfbfa;

border:1px solid #e8dfd8;

border-radius:12px;

padding-left:50px;
padding-right:50px;

font-size:15px;

outline:none;
transition:.3s;
}

.input-box input:focus{
border-color:#a66b42;

box-shadow:
0 0 0 4px rgba(166,107,66,.12);
}

.input-box input:focus-visible,
.btn-login:focus-visible{
outline:3px solid rgba(166,107,66,.32);
outline-offset:2px;
}

.login-options{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:25px;
font-size:14px;
}

.login-options label{
display:flex;
align-items:center;
gap:8px;
cursor:pointer;
}

.login-options a{
text-decoration:none;
font-weight:700;
color:#a66b42;
}

.login-options a:hover{
text-decoration:underline;
}

/* =========================
   BUTTON
========================= */

.btn-login{
width:100%;
height:54px;

border:none;
border-radius:12px;

background:
linear-gradient(
135deg,
#c58b54,
#8b5a34
);

color:white;

font-size:16px;
font-weight:700;

cursor:pointer;
transition:.3s;
}

.btn-login:hover{
transform:translateY(-2px);

box-shadow:
0 15px 35px rgba(139,90,52,.35);
}

/* =========================
   ERROR
========================= */

.error{
background:#ffeaea;
color:#d63031;
padding:14px;
border-radius:12px;
margin-bottom:20px;
}

.footer-login{
text-align:center;
margin-top:20px;
font-size:13px;
color:#999;
}

/* =========================
   TABLET
========================= */

@media(max-width:992px){

.login-left{
display:none;
}

.login-right{
width:100%;
padding:25px;
}

.login-card{
max-width:500px;
}

}

/* =========================
   MOBILE
========================= */

@media(max-width:576px){

body{
align-items:flex-start;
}

.login-right{
padding:15px;
min-height:100vh;
}

.login-card{
padding:25px;
border-radius:20px;
}

.login-card h2{
font-size:28px;
}

.subtitle{
font-size:14px;
}

.login-options{
flex-wrap:wrap;
gap:10px;
}

.login-brand{
left:24px;
right:24px;
bottom:30px;
}

.login-brand h1{
font-size:30px;
}

.login-brand p{
font-size:13px;
}

}

</style>
<link rel="stylesheet" href="../assets/css/admin-theme.css?v=6">

</head>

<body class="admin-login">

<div class="login-left">

<div class="overlay"></div>
<div class="login-brand">
    <span><i class="bi bi-cup-hot-fill"></i> Sistem Operasional</span>
    <h1>Kedai Maung Boba</h1>
    <p>Kelola pesanan, menu, stok, dan layanan pelanggan dalam satu tempat.</p>
</div>

</div>

<div class="login-right">

<div class="login-card">

<h2>Selamat datang</h2>

<p class="subtitle">
Masukkan username dan password untuk melanjutkan.
</p>

<?php if(isset($_GET['error'])){ ?>

<div class="error">
Username atau Password Salah
</div>

<?php } ?>

<form action="proses_login.php" method="POST">
<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars($_SESSION['_login_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

<div class="form-group">

<label for="username">Username</label>

<div class="input-box">

<i class="bi bi-person left-icon"></i>

<input
type="text"
id="username"
name="username"
placeholder="Masukkan username"
autocomplete="username"
required>

</div>

</div>

<div class="form-group">

<label for="password">Password</label>

<div class="input-box">

<i class="bi bi-lock left-icon"></i>

<input
type="password"
id="password"
name="password"
autocomplete="current-password"
placeholder="Masukkan password"
required>

<i
class="bi bi-eye toggle-pass"
onclick="togglePassword()"></i>

</div>

</div>

<button
type="submit"
class="btn-login">

Masuk ke Dashboard

</button>

<div class="footer-login">
© 2025 Kedai Maung Boba
</div>

</form>

</div>

</div>

<script>

function togglePassword(){

const pass =
document.getElementById('password');

if(pass.type === 'password'){
pass.type = 'text';
}else{
pass.type = 'password';
}

}

</script>

</body>
</html>
