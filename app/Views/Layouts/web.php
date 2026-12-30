<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>/* Todos los toast de SweetAlert2 llevan botón de cierre */(function(){if(!window.Swal||Swal.__toastClose)return;var f=Swal.fire.bind(Swal);Swal.fire=function(o){if(o&&typeof o==="object"&&o.toast&&o.showCloseButton===undefined){o=Object.assign({showCloseButton:true,closeButtonHtml:"&times;"},o);}return f.apply(Swal,arguments.length>1?arguments:[o]);};Swal.__toastClose=true;})();</script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <title><?= $title ?></title>
</head>
<body>
    <?= view('partials/_session') ?>  <!-- Contenido Toast -->
    <?= $this->renderSection('content') ?>
</body>
</html>