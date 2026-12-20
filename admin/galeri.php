<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: ../backend.php');
    exit;
}

$uploadDir = __DIR__ . '/../storage/gallery/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$htaccess = $uploadDir . '.htaccess';

if (!file_exists($htaccess)) {
    file_put_contents(
        $htaccess,
        "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php[0-9]*)$\">\nRequire all denied\n</FilesMatch>\n"
    );
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(csrfToken(), $token)
    ) {
        http_response_code(403);
        exit('Token keamanan tidak valid.');
    }
}

function redirectGallery() {
    header('Location: gallery.php');
    exit;
}

$categories = [
    'photography',
    'videography',
    'wedding',
    'commercial'
];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // TAMBAH / EDIT GALERI
    if (isset($_POST['save_gallery'])) {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = $_POST['category'] ?? 'photography';
        $published = isset($_POST['is_published']) ? 1 : 0;

        try {
            if ($title === '' || mb_strlen($title) > 255) {
                throw new Exception('Judul wajib diisi maksimal 255 karakter.');
            }

            if (!in_array($category, $categories, true)) {
                throw new Exception('Kategori tidak valid.');
            }

            $existing = null;

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    "SELECT * FROM gallery WHERE id = ?"
                );
                $stmt->execute([$id]);
                $existing = $stmt->fetch();

                if (!$existing) {
                    throw new Exception('Data galeri tidak ditemukan.');
                }
            }

            $newFile = null;

            if (
                isset($_FILES['media']) &&
                $_FILES['media']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['media'];

                if (
                    $file['error'] !== UPLOAD_ERR_OK ||
                    !is_uploaded_file($file['tmp_name']) ||
                    $file['size'] <= 0
                ) {
                    throw new Exception('Upload file gagal.');
                }

                $originalName = basename($file['name']);
                $extension = strtolower(
                    pathinfo($originalName, PATHINFO_EXTENSION)
                );

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $imageTypes = [
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif'
                ];

                $videoTypes = [
                    'mp4' => 'video/mp4',
                    'webm' => 'video/webm'
                ];

                if (
                    isset($imageTypes[$extension]) &&
                    $mime === $imageTypes[$extension]
                ) {
                    if (
                        $file['size'] > 10 * 1024 * 1024 ||
                        getimagesize($file['tmp_name']) === false
                    ) {
                        throw new Exception('Gambar maksimal 10 MB.');
                    }

                    $mediaType = 'image';

                } elseif (
                    isset($videoTypes[$extension]) &&
                    $mime === $videoTypes[$extension]
                ) {
                    if ($file['size'] > 100 * 1024 * 1024) {
                        throw new Exception('Video maksimal 100 MB.');
                    }

                    $mediaType = 'video';

                } else {
                    throw new Exception(
                        'Format tidak didukung. Gunakan JPG, PNG, WEBP, GIF, MP4, atau WEBM.'
                    );
                }

                $storedName = bin2hex(random_bytes(20)) . '.' . $extension;
                $destination = $uploadDir . $storedName;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new Exception('Gagal menyimpan file.');
                }

                $newFile = [
                    'stored' => $storedName,
                    'original' => $originalName,
                    'mime' => $mime,
                    'size' => $file['size'],
                    'type' => $mediaType
                ];
            }

            if ($existing && !$newFile) {
                $stmt = $pdo->prepare("
                    UPDATE gallery
                    SET title = ?,
                        description = ?,
                        category = ?,
                        is_published = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $category,
                    $published,
                    $id
                ]);

            } elseif ($existing && $newFile) {
                $stmt = $pdo->prepare("
                    UPDATE gallery
                    SET title = ?,
                        description = ?,
                        category = ?,
                        media_type = ?,
                        file_name = ?,
                        original_name = ?,
                        mime_type = ?,
                        file_size = ?,
                        is_published = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $category,
                    $newFile['type'],
                    $newFile['stored'],
                    $newFile['original'],
                    $newFile['mime'],
                    $newFile['size'],
                    $published,
                    $id
                ]);

                if (is_file($uploadDir . $existing['file_name'])) {
                    unlink($uploadDir . $existing['file_name']);
                }

            } elseif ($newFile) {
                $stmt = $pdo->prepare("
                    INSERT INTO gallery (
                        title,
                        description,
                        category,
                        media_type,
                        file_name,
                        original_name,
                        mime_type,
                        file_size,
                        is_published
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $category,
                    $newFile['type'],
                    $newFile['stored'],
                    $newFile['original'],
                    $newFile['mime'],
                    $newFile['size'],
                    $published
                ]);
            } else {
                throw new Exception('Silakan pilih file untuk karya baru.');
            }

            $_SESSION['gallery_message'] = 'Galeri berhasil disimpan.';

        } catch (Throwable $ex) {
            if (
                isset($newFile['stored']) &&
                is_file($uploadDir . $newFile['stored'])
            ) {
                unlink($uploadDir . $newFile['stored']);
            }

            $_SESSION['gallery_error'] = $ex->getMessage();
        }

        redirectGallery();
    }

    // HAPUS GALERI
    if (isset($_POST['delete_gallery'])) {
        $id = (int)$_POST['delete_gallery'];

        $stmt = $pdo->prepare(
            "SELECT file_name FROM gallery WHERE id = ?"
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();

        if ($item) {
            $stmt = $pdo->prepare(
                "DELETE FROM gallery WHERE id = ?"
            );
            $stmt->execute([$id]);

            $path = $uploadDir . $item['file_name'];

            if (is_file($path)) {
                unlink($path);
            }

            $_SESSION['gallery_message'] = 'Galeri berhasil dihapus.';
        }

        redirectGallery();
    }

    // PUBLIKASI / SEMBUNYIKAN
    if (isset($_POST['toggle_gallery'])) {
        $id = (int)$_POST['toggle_gallery'];

        $stmt = $pdo->prepare("
            UPDATE gallery
            SET is_published = 1 - is_published
            WHERE id = ?
        ");

        $stmt->execute([$id]);

        $_SESSION['gallery_message'] = 'Status publikasi diperbarui.';

        redirectGallery();
    }
}

// DATA EDIT
$editItem = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare(
        "SELECT * FROM gallery WHERE id = ?"
    );

    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

// DATA GALERI
$items = $pdo->query("
    SELECT *
    FROM gallery
    ORDER BY created_at DESC
")->fetchAll();

$message = $_SESSION['gallery_message'] ?? '';
$error = $_SESSION['gallery_error'] ?? '';

unset(
    $_SESSION['gallery_message'],
    $_SESSION['gallery_error']
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Kelola Galeri | ZAMRI STUDIO</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #101010;
    color: white;
    font-family: Arial, sans-serif;
}

header {
    padding: 20px 5%;
    background: #191919;
    border-bottom: 1px solid #333;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

header h2 {
    margin: 0;
}

header span {
    color: #c6a47e;
}

.container {
    width: 90%;
    max-width: 1150px;
    margin: 35px auto;
}

.panel {
    background: #1b1b1b;
    border: 1px solid #333;
    padding: 25px;
    margin-bottom: 30px;
}

input,
textarea,
select {
    width: 100%;
    padding: 13px;
    margin: 8px 0 17px;
    background: #292929;
    border: 1px solid #444;
    color: white;
}

textarea {
    min-height: 90px;
}

label {
    display: block;
}

button,
.btn {
    display: inline-block;
    padding: 11px 16px;
    border: none;
    background: #c6a47e;
    color: #111;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
}

.danger {
    background: #a94444;
    color: white;
}

.secondary {
    background: #333;
    color: white;
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 18px;
}

.gallery-card {
    padding: 12px;
    background: #1c1c1c;
    border: 1px solid #333;
    min-width: 0;
}

.gallery-card img,
.gallery-card video {
    width: 100%;
    height: 170px;
    object-fit: cover;
    background: #080808;
}

.gallery-card h3 {
    overflow-wrap: anywhere;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.actions form {
    margin: 0;
}

.alert {
    padding: 14px;
    margin-bottom: 20px;
}

.success {
    background: #234b35;
}

.error {
    background: #602e2e;
}

.muted {
    color: #aaa;
    font-size: 13px;
}

.checkbox {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.checkbox input {
    width: auto;
    margin: 0;
}

@media(max-width:600px) {
    .container {
        width: 94%;
    }
}
</style>
</head>

<body>

<header>
    <h2>ZAMRI<span>STUDIO.</span> / GALERI</h2>

    <div>
        <a href="../backend.php" class="btn secondary">
            Document Manager
        </a>

        <a href="../index.php" class="btn secondary" target="_blank">
            Lihat Website
        </a>
    </div>
</header>

<main class="container">

    <h1>Manajemen Galeri</h1>

    <p class="muted">
        Kelola foto dan video portfolio ZAMRI STUDIO.
    </p>

    <?php if ($message): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="panel" id="form">

        <h2>
            <?= $editItem ? 'Edit Karya' : 'Tambah Karya Baru' ?>
        </h2>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int)($editItem['id'] ?? 0) ?>"
            >

            <label>Judul Karya</label>

            <input
                type="text"
                name="title"
                maxlength="255"
                required
                placeholder="Contoh: Wedding Session"
                value="<?= e($editItem['title'] ?? '') ?>"
            >

            <label>Kategori</label>

            <select name="category" required>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= e($category) ?>"
                        <?= ($editItem['category'] ?? 'photography') === $category ? 'selected' : '' ?>
                    >
                        <?= e(ucfirst($category)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>File Foto / Video</label>

            <input
                type="file"
                name="media"
                accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm"
                <?= $editItem ? '' : 'required' ?>
            >

            <p class="muted">
                Foto maksimal 10 MB. Video maksimal 100 MB.
            </p>

            <label>Deskripsi</label>

            <textarea
                name="description"
                placeholder="Deskripsi karya..."
            ><?= e($editItem['description'] ?? '') ?></textarea>

            <label class="checkbox">
                <input
                    type="checkbox"
                    name="is_published"
                    value="1"
                    <?= !isset($editItem['is_published']) || $editItem['is_published'] ? 'checked' : '' ?>
                >
                Tampilkan di website
            </label>

            <button type="submit" name="save_gallery">
                Simpan Galeri
            </button>

            <?php if ($editItem): ?>
                <a href="gallery.php" class="btn secondary">
                    Batal
                </a>
            <?php endif; ?>

        </form>

    </section>

    <h2>Daftar Galeri (<?= count($items) ?>)</h2>

    <section class="gallery-grid">

        <?php if (!$items): ?>
            <p class="muted">Belum ada karya.</p>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>

            <article class="gallery-card">

                <?php if ($item['media_type'] === 'video'): ?>

                    <video controls preload="metadata">
                        <source
                            src="../storage/gallery/<?= rawurlencode($item['file_name']) ?>"
                            type="<?= e($item['mime_type']) ?>"
                        >
                    </video>

                <?php else: ?>

                    <img
                        src="../storage/gallery/<?= rawurlencode($item['file_name']) ?>"
                        alt="<?= e($item['title']) ?>"
                    >

                <?php endif; ?>

                <h3><?= e($item['title']) ?></h3>

                <p class="muted">
                    <?= e($item['category']) ?> |
                    <?= e($item['media_type']) ?>
                </p>

                <p>
                    <?= $item['is_published'] ? 'Dipublikasikan' : 'Disembunyikan' ?>
                </p>

                <div class="actions">

                    <a
                        class="btn"
                        href="gallery.php?edit=<?= (int)$item['id'] ?>#form"
                    >
                        Edit
                    </a>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                        <button
                            class="danger"
                            name="delete_gallery"
                            value="<?= (int)$item['id'] ?>"
                            onclick="return confirm('Hapus karya ini?')"
                        >
                            Hapus
                        </button>
                    </form>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                        <button
                            class="secondary"
                            name="toggle_gallery"
                            value="<?= (int)$item['id'] ?>"
                        >
                            <?= $item['is_published'] ? 'Sembunyikan' : 'Publikasikan' ?>
                        </button>
                    </form>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

</main>

</body>
</html>