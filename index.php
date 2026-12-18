<?php
declare(strict_types=1);
require __DIR__ . '/functions.php';

$errors = [];
$old = [
    'nama' => '', 'nim' => '', 'prodi' => '', 'kampus' => '', 'semester' => '',
    'email' => '', 'telepon' => '', 'tentang' => '', 'keahlian' => '',
    'github' => '', 'linkedin' => '',
    'proyek' => [['judul' => '', 'deskripsi' => '', 'link' => '']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors['umum'] = 'Sesi form sudah kedaluwarsa. Muat ulang halaman, lalu kirim lagi.';
    }

    foreach (['nama', 'nim', 'prodi', 'kampus', 'semester', 'email', 'telepon', 'tentang', 'keahlian', 'github', 'linkedin'] as $k) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    // --- Proyek (baris dinamis) ---
    $jd = is_array($_POST['proyek_judul'] ?? null) ? $_POST['proyek_judul'] : [];
    $ds = is_array($_POST['proyek_deskripsi'] ?? null) ? $_POST['proyek_deskripsi'] : [];
    $lk = is_array($_POST['proyek_link'] ?? null) ? $_POST['proyek_link'] : [];
    $proyek = [];
    foreach (array_slice(array_keys($jd), 0, 6) as $i) {
        $p = [
            'judul'     => trim((string) ($jd[$i] ?? '')),
            'deskripsi' => trim((string) ($ds[$i] ?? '')),
            'link'      => trim((string) ($lk[$i] ?? '')),
        ];
        if ($p['judul'] === '' && $p['deskripsi'] === '' && $p['link'] === '') {
            continue;
        }
        $proyek[] = $p;
    }
    $old['proyek'] = $proyek ?: $old['proyek'];

    // --- Validasi ---
    if ($old['nama'] === '' || mb_strlen($old['nama']) > 100) {
        $errors['nama'] = 'Isi nama lengkap (maksimal 100 karakter).';
    }
    if (!preg_match('/^[0-9A-Za-z.\-]{5,20}$/', $old['nim'])) {
        $errors['nim'] = 'NIM harus 5–20 karakter: huruf, angka, titik, atau strip.';
    }
    if ($old['prodi'] === '' || mb_strlen($old['prodi']) > 80) {
        $errors['prodi'] = 'Isi program studi.';
    }
    if ($old['kampus'] === '' || mb_strlen($old['kampus']) > 100) {
        $errors['kampus'] = 'Isi nama universitas atau kampus.';
    }
    $sem = filter_var($old['semester'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);
    if ($sem === false) {
        $errors['semester'] = 'Semester harus angka 1–14.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email belum benar, contoh: nama@kampus.ac.id.';
    }
    if ($old['telepon'] !== '' && !preg_match('/^[0-9+\s\-]{8,16}$/', $old['telepon'])) {
        $errors['telepon'] = 'Nomor telepon hanya boleh angka, spasi, + dan strip (8–16 karakter).';
    }
    $len = mb_strlen($old['tentang']);
    if ($len < 30 || $len > 600) {
        $errors['tentang'] = "Ceritakan diri Anda dalam 30–600 karakter (sekarang $len).";
    }

    $skills = array_values(array_unique(array_filter(array_map('trim', explode(',', $old['keahlian'])))));
    if (count($skills) > 15) {
        $errors['keahlian'] = 'Maksimal 15 keahlian.';
    } else {
        foreach ($skills as $s) {
            if (mb_strlen($s) > 30) {
                $errors['keahlian'] = 'Tiap keahlian maksimal 30 karakter.';
                break;
            }
        }
    }

    foreach (['github', 'linkedin'] as $k) {
        if ($old[$k] !== '' && !valid_url($old[$k])) {
            $errors[$k] = 'Tautan harus diawali http:// atau https://.';
        }
    }

    foreach ($proyek as $p) {
        if ($p['judul'] === '' || mb_strlen($p['judul']) > 80) {
            $errors['proyek'] = 'Setiap proyek perlu judul (maksimal 80 karakter).';
            break;
        }
        if (mb_strlen($p['deskripsi']) > 400) {
            $errors['proyek'] = 'Deskripsi proyek maksimal 400 karakter.';
            break;
        }
        if ($p['link'] !== '' && !valid_url($p['link'])) {
            $errors['proyek'] = 'Tautan proyek harus diawali http:// atau https://.';
            break;
        }
    }

    $foto = null;
    if (!$errors) {
        $foto = handle_foto($_FILES['foto'] ?? [], $errors);
    }

    if (!$errors) {
        $id = bin2hex(random_bytes(6));
        save_entry([
            'id'         => $id,
            'dibuat'     => date('c'),
            'nama'       => $old['nama'],
            'nim'        => $old['nim'],
            'prodi'      => $old['prodi'],
            'kampus'     => $old['kampus'],
            'semester'   => $sem,
            'email'      => $old['email'],
            'telepon'    => $old['telepon'],
            'tentang'    => $old['tentang'],
            'keahlian'   => $skills,
            'github'     => $old['github'],
            'linkedin'   => $old['linkedin'],
            'proyek'     => $proyek,
            'foto'       => $foto,
        ]);
        unset($_SESSION['csrf']);
        header('Location: portofolio.php?id=' . $id . '&baru=1');
        exit;
    }
}

function err(string $k): string
{
    global $errors;
    return isset($errors[$k]) ? '<p class="error" role="alert">' . e($errors[$k]) . '</p>' : '';
}
function inv(string $k): string
{
    global $errors;
    return isset($errors[$k]) ? ' aria-invalid="true"' : '';
}
function proyek_fields(array $p): void
{ ?>
    <fieldset class="proyek">
      <div class="proyek-head">
        <span class="proyek-judul"></span>
        <button type="button" class="link-btn hapus">Hapus proyek</button>
      </div>
      <label>Judul proyek
        <input name="proyek_judul[]" maxlength="80" value="<?= e($p['judul']) ?>">
      </label>
      <label>Deskripsi singkat
        <textarea name="proyek_deskripsi[]" rows="3" maxlength="400"><?= e($p['deskripsi']) ?></textarea>
      </label>
      <label>Tautan proyek <span class="opsional">(opsional)</span>
        <input type="url" name="proyek_link[]" placeholder="https://" value="<?= e($p['link']) ?>">
      </label>
    </fieldset>
<?php }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Buat portofolio mahasiswa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php">Portofolio Kampus</a>
  <nav><a href="portofolio.php">Lihat semua portofolio</a></nav>
</header>

<main class="layout">
  <aside class="intro">
    <h1>Buat portofolio mahasiswa</h1>
    <p>Isi data diri, keahlian, dan proyek Anda. Setelah disimpan, portofolio langsung punya halaman sendiri yang bisa dibagikan.</p>
    <ul class="tips">
      <li>Foto bersifat opsional: JPG, PNG, atau WebP, maksimal 2 MB.</li>
      <li>Pisahkan keahlian dengan koma.</li>
      <li>Tambahkan sampai 6 proyek.</li>
    </ul>
  </aside>

  <form class="panel" method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php if (isset($errors['umum'])): ?><p class="error banner" role="alert"><?= e($errors['umum']) ?></p><?php endif; ?>
    <?php if ($errors && !isset($errors['umum'])): ?><p class="error banner" role="alert">Ada isian yang perlu diperbaiki. Cek pesan merah di bawah.</p><?php endif; ?>

    <fieldset>
      <legend>Data diri</legend>
      <div class="grid2">
        <label>Nama lengkap
          <input name="nama" maxlength="100" required value="<?= e($old['nama']) ?>"<?= inv('nama') ?>>
          <?= err('nama') ?>
        </label>
        <label>NIM
          <input name="nim" maxlength="20" required value="<?= e($old['nim']) ?>"<?= inv('nim') ?>>
          <?= err('nim') ?>
        </label>
        <label>Program studi
          <input name="prodi" maxlength="80" required value="<?= e($old['prodi']) ?>" placeholder="Teknik Informatika"<?= inv('prodi') ?>>
          <?= err('prodi') ?>
        </label>
        <label>Semester
          <input type="number" name="semester" min="1" max="14" required value="<?= e($old['semester']) ?>"<?= inv('semester') ?>>
          <?= err('semester') ?>
        </label>
      </div>
      <label>Universitas
        <input name="kampus" maxlength="100" required value="<?= e($old['kampus']) ?>"<?= inv('kampus') ?>>
        <?= err('kampus') ?>
      </label>
      <label>Foto <span class="opsional">(opsional)</span>
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"<?= inv('foto') ?>>
        <?= err('foto') ?>
      </label>
    </fieldset>

    <fieldset>
      <legend>Kontak</legend>
      <div class="grid2">
        <label>Email
          <input type="email" name="email" required value="<?= e($old['email']) ?>"<?= inv('email') ?>>
          <?= err('email') ?>
        </label>
        <label>Telepon <span class="opsional">(opsional)</span>
          <input type="tel" name="telepon" value="<?= e($old['telepon']) ?>"<?= inv('telepon') ?>>
          <?= err('telepon') ?>
        </label>
        <label>GitHub <span class="opsional">(opsional)</span>
          <input type="url" name="github" placeholder="https://github.com/username" value="<?= e($old['github']) ?>"<?= inv('github') ?>>
          <?= err('github') ?>
        </label>
        <label>LinkedIn <span class="opsional">(opsional)</span>
          <input type="url" name="linkedin" placeholder="https://linkedin.com/in/username" value="<?= e($old['linkedin']) ?>"<?= inv('linkedin') ?>>
          <?= err('linkedin') ?>
        </label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Tentang Anda</legend>
      <label>Perkenalan singkat
        <textarea name="tentang" rows="5" maxlength="600" required<?= inv('tentang') ?>><?= e($old['tentang']) ?></textarea>
        <?= err('tentang') ?>
      </label>
      <label>Keahlian
        <input name="keahlian" placeholder="PHP, MySQL, Figma, Public speaking" value="<?= e($old['keahlian']) ?>"<?= inv('keahlian') ?>>
        <?= err('keahlian') ?>
      </label>
    </fieldset>

    <fieldset>
      <legend>Proyek</legend>
      <?= err('proyek') ?>
      <div id="daftar-proyek">
        <?php foreach ($old['proyek'] as $p) { proyek_fields($p); } ?>
      </div>
      <button type="button" class="btn-sekunder" id="tambah-proyek">Tambah proyek</button>
    </fieldset>

    <div class="aksi">
      <button type="submit" class="btn">Simpan portofolio</button>
    </div>
  </form>
</main>

<template id="tpl-proyek">
  <?php proyek_fields(['judul' => '', 'deskripsi' => '', 'link' => '']); ?>
</template>

<script>
(function () {
  var daftar = document.getElementById('daftar-proyek');
  var tpl = document.getElementById('tpl-proyek');
  var tambah = document.getElementById('tambah-proyek');
  var MAKS = 6;

  function perbarui() {
    var baris = daftar.querySelectorAll('.proyek');
    baris.forEach(function (el, i) {
      el.querySelector('.proyek-judul').textContent = 'Proyek ' + (i + 1);
      el.querySelector('.hapus').hidden = baris.length === 1;
    });
    tambah.disabled = baris.length >= MAKS;
  }

  tambah.addEventListener('click', function () {
    if (daftar.querySelectorAll('.proyek').length >= MAKS) return;
    daftar.appendChild(tpl.content.cloneNode(true));
    perbarui();
    var semua = daftar.querySelectorAll('.proyek');
    semua[semua.length - 1].querySelector('input').focus();
  });

  daftar.addEventListener('click', function (ev) {
    if (!ev.target.classList.contains('hapus')) return;
    ev.target.closest('.proyek').remove();
    perbarui();
  });

  perbarui();
})();
</script>
</body>
</html>
