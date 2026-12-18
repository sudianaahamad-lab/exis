<?php
declare(strict_types=1);
require __DIR__ . '/functions.php';

$id = isset($_GET['id']) ? (string) $_GET['id'] : '';
$detail = $id !== '' ? find_entry($id) : null;
$semua = $id === '' ? array_reverse(load_all()) : [];
$notFound = $id !== '' && $detail === null;
if ($notFound) {
    http_response_code(404);
}

function foto_html(array $m): string
{
    if (!empty($m['foto']) && is_file(UPLOAD_DIR . $m['foto'])) {
        return '<img class="foto" src="uploads/' . e($m['foto']) . '" alt="Foto ' . e($m['nama']) . '">';
    }
    return '<div class="foto inisial" aria-hidden="true">' . e(initials($m['nama'])) . '</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $detail ? e($detail['nama']) . ' · Portofolio' : 'Daftar portofolio mahasiswa' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php">Portofolio Kampus</a>
  <nav>
    <a href="portofolio.php">Semua portofolio</a>
    <a href="index.php">Buat portofolio</a>
  </nav>
</header>

<main class="wrap">
<?php if ($notFound): ?>

  <section class="kosong">
    <h1>Portofolio tidak ditemukan</h1>
    <p>Tautan ini mungkin salah atau datanya sudah dihapus.</p>
    <a class="btn" href="portofolio.php">Lihat semua portofolio</a>
  </section>

<?php elseif ($detail): ?>

  <?php if (isset($_GET['baru'])): ?>
    <p class="notice" role="status">Portofolio tersimpan. Bagikan tautan halaman ini ke dosen atau recruiter.</p>
  <?php endif; ?>

  <article class="sheet">
    <header class="idcard">
      <?= foto_html($detail) ?>
      <div>
        <h1><?= e($detail['nama']) ?></h1>
        <p class="prodi"><?= e($detail['prodi']) ?>, semester <?= (int) $detail['semester'] ?></p>
        <p class="kampus"><?= e($detail['kampus']) ?></p>
      </div>
      <dl class="nim">
        <dt>NIM</dt>
        <dd><?= e($detail['nim']) ?></dd>
      </dl>
    </header>

    <section>
      <h2>Tentang saya</h2>
      <p class="isi"><?= nl2br(e($detail['tentang'])) ?></p>
    </section>

    <?php if (!empty($detail['keahlian'])): ?>
    <section>
      <h2>Keahlian</h2>
      <ul class="chips">
        <?php foreach ($detail['keahlian'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php if (!empty($detail['proyek'])): ?>
    <section>
      <h2>Proyek</h2>
      <div class="proyek-list">
        <?php foreach ($detail['proyek'] as $p): ?>
        <div class="proyek-item">
          <h3><?= e($p['judul']) ?></h3>
          <?php if ($p['deskripsi'] !== ''): ?><p><?= nl2br(e($p['deskripsi'])) ?></p><?php endif; ?>
          <?php if ($p['link'] !== ''): ?><a href="<?= e($p['link']) ?>" target="_blank" rel="noopener noreferrer">Buka proyek</a><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section>
      <h2>Kontak</h2>
      <ul class="kontak">
        <li><a href="mailto:<?= e($detail['email']) ?>"><?= e($detail['email']) ?></a></li>
        <?php if ($detail['telepon'] !== ''): ?><li><?= e($detail['telepon']) ?></li><?php endif; ?>
        <?php if ($detail['github'] !== ''): ?><li><a href="<?= e($detail['github']) ?>" target="_blank" rel="noopener noreferrer">GitHub</a></li><?php endif; ?>
        <?php if ($detail['linkedin'] !== ''): ?><li><a href="<?= e($detail['linkedin']) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a></li><?php endif; ?>
      </ul>
    </section>
  </article>

<?php else: ?>

  <h1 class="judul-halaman">Portofolio mahasiswa</h1>
  <?php if (!$semua): ?>
    <section class="kosong">
      <p>Belum ada portofolio. Jadilah yang pertama.</p>
      <a class="btn" href="index.php">Buat portofolio</a>
    </section>
  <?php else: ?>
    <div class="kartu-grid">
      <?php foreach ($semua as $m): ?>
      <a class="kartu" href="portofolio.php?id=<?= e($m['id']) ?>">
        <?= foto_html($m) ?>
        <div>
          <h2><?= e($m['nama']) ?></h2>
          <p><?= e($m['prodi']) ?>, <?= e($m['kampus']) ?></p>
          <?php if (!empty($m['keahlian'])): ?>
          <ul class="chips kecil">
            <?php foreach (array_slice($m['keahlian'], 0, 3) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php endif; ?>
</main>
</body>
</html>
