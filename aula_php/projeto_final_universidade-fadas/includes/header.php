<?php /* Antes de incluir: defina $raiz ('' ou '../') e $titulo */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= e($titulo ?? 'Lunaris Universidade de Magia e Fadas') ?> — Lunaris</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Quicksand:wght@400;600&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= $raiz ?>assets/css/estilo.css">
</head>

<body>

<header class="topo">

  <a class="marca" href="<?= $raiz ?>index.php">

    <img
      src="<?= $raiz ?>assets/img/logo_universidade_lunaris.png"
      alt="Logo da Universidade Lunaris"
      class="logo"
    >

    <span>
      Lunaris<br>
      <small>Universidade de Magia e Fadas</small>
    </span>

  </a>

  <nav class="menu">

    <a href="<?= $raiz ?>index.php">Início</a>

    <a href="<?= $raiz ?>dashboard.php">Dashboard</a>

    <a href="<?= $raiz ?>instituicao.php">Nossa História</a>

    <a href="<?= $raiz ?>cursos/listar.php">Cursos de Poções</a>

    <a href="<?= $raiz ?>alunos/listar.php">Alunos</a>

  </nav>

</header>

<main class="conteudo">