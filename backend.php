<?php
session_start();

require_once __DIR__ . '/config/database.php';

// =================================
// CONFIGURATION
// =================================

define('UPLOAD_DIR', __DIR__ . '/storage/documents/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);

define('GALLERY_DIR', __DIR__ . '/storage/gallery/');
define('MAX_IMAGE_SIZE', 10 * 1024 * 1024);
define('MAX_VIDEO_SIZE', 100 * 1024 * 1024);

if (!is_dir(GALLERY_DIR)) {
    mkdir(GALLERY_DIR, 0755, true);
}

// Lindungi folder galeri dari eksekusi file PHP.
$galleryHtaccess = GALLERY_DIR . '.htaccess';

if (!file_exists($galleryHtaccess)) {
    file_put_contents(
        $galleryHtaccess,
        "<FilesMatch \"\\.(php|php[0-9]?|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\n"
    );
}

$allowedTypes = [
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    'xls'  => ['application/vnd.ms-excel'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'ppt'  => ['application/vnd.ms-powerpoint'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation']
];

// =================================
// INITIALIZE STORAGE
// =================================

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0750, true);
}

// Apache protection
$htaccess = UPLOAD_DIR . '.htaccess';

if (!file_exists($htaccess)) {
    file_put_contents(
        $htaccess,
        "Require all denied\n"
    );
}

// =================================
// HELPER FUNCTIONS
// =================================

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function redirect() {
    header('Location: backend.php');
    exit;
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
        exit('Invalid security token.');
    }
}

function flash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function showFlash() {
    if (empty($_SESSION['flash'])) {
        return;
    }

    $data = $_SESSION['flash'];

    echo '<div class="alert ' . e($data['type']) . '">'
        . e($data['message']) .
        '</div>';

    unset($_SESSION['flash']);
}

function formatSize($size) {
    function galleryStoreUpload($file, $directory) {
    if (
        !isset($file['error']) ||
        $file['error'] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        throw new RuntimeException('File gagal diupload.');
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowed = [
        'jpg'  => ['image/jpeg', 'image'],
        'jpeg' => ['image/jpeg', 'image'],
        'png'  => ['image/png', 'image'],
        'webp' => ['image/webp', 'image'],
        'gif'  => ['image/gif', 'image'],
        'mp4'  => ['video/mp4', 'video'],
        'webm' => ['video/webm', 'video']
    ];

    if (!isset($allowed[$extension])) {
        throw new RuntimeException('Format file tidak didukung.');
    }

    $maxSize = $allowed[$extension][1] === 'image'
        ? 10 * 1024 * 1024
        : 100 * 1024 * 1024;

    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        throw new RuntimeException('Ukuran file melebihi batas.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if ($mime !== $allowed[$extension][0]) {
        throw new RuntimeException('Tipe file tidak valid.');
    }

    $mediaType = $allowed[$extension][1];

    if (
        $mediaType === 'image' &&
        getimagesize($file['tmp_name']) === false
    ) {
        throw new RuntimeException('File bukan gambar yang valid.');
    }

    $fileName = bin2hex(random_bytes(20)) . '.' . $extension;
    $destination = $directory . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal menyimpan file ke server.');
    }

    return [
        'file_name' => $fileName,
        'original_name' => $originalName,
        'mime_type' => $mime,
        'file_size' => (int)$file['size'],
        'media_type' => $mediaType
    ];
}

    if ($size >= 1024 * 1024) {
        return round($size / 1024 / 1024, 2) . ' MB';
    }

    return round($size / 1024, 2) . ' KB';
}

// =================================
// LOGIN
// =================================

if (isset($_POST['login'])) {

    verifyCsrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT * FROM admins WHERE username = :username LIMIT 1"
    );

    $stmt->execute([
        'username' => $username
    ]);

    $admin = $stmt->fetch();

    if (
        $admin &&
        password_verify($password, $admin['password'])
    ) {
        session_regenerate_id(true);

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        redirect();

    } else {
        $error = 'Username atau password salah!';
    }
}

// =================================
// LOGOUT
// =================================

if (isset($_POST['logout'])) {

    verifyCsrf();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    redirect();
}

// =================================
// AUTHENTICATION
// =================================

$isLoggedIn = !empty($_SESSION['admin_logged_in']);
// =================================
// GALLERY STORAGE
// =================================

$galleryUploadDir = __DIR__ . '/storage/gallery/';

if (!is_dir($galleryUploadDir)) {
    mkdir($galleryUploadDir, 0755, true);
}

// File galeri hanya menerima media yang sudah divalidasi.
$galleryHtaccess = $galleryUploadDir . '.htaccess';

if (!file_exists($galleryHtaccess)) {
    file_put_contents($galleryHtaccess, <<<'HTACCESS'
Options -Indexes -ExecCGI
<FilesMatch "\.(php|phtml|phar|php[0-9]*)$">
    Require all denied
</FilesMatch>
HTACCESS
    );
}

// =================================
// DOWNLOAD DOCUMENT
// =================================

if (isset($_GET['download'])) {

    if (!$isLoggedIn) {
        http_response_code(403);
        exit('Unauthorized');
    }

    $id = filter_var($_GET['download'], FILTER_VALIDATE_INT);

    if (!$id) {
        http_response_code(400);
        exit('Invalid document ID');
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM documents WHERE id = :id LIMIT 1"
    );

    $stmt->execute(['id' => $id]);

    $document = $stmt->fetch();

    if (!$document) {
        http_response_code(404);
        exit('Document not found');
    }

    $path = UPLOAD_DIR . $document['stored_name'];

    if (!is_file($path)) {
        http_response_code(404);
        exit('File not found');
    }

    header('Content-Type: application/octet-stream');

    header(
        'Content-Disposition: attachment; filename="' .
        rawurlencode($document['original_name']) . '"'
    );

    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');

    readfile($path);
    exit;
}

// =================================
// ADMIN ACTIONS
// =================================

if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // =================================
    // GALLERY: UPLOAD FOTO / VIDEO
    // =================================

    if (isset($_POST['gallery_upload'])) {

        $title = trim($_POST['gallery_title'] ?? '');
        $description = trim($_POST['gallery_description'] ?? '');
        $category = $_POST['gallery_category'] ?? 'photography';
        $isPublished = isset($_POST['gallery_published']) ? 1 : 0;

        $allowedCategories = [
            'photography',
            'videography',
            'wedding',
            'commercial'
        ];

        if ($title === '' || !in_array($category, $allowedCategories, true)) {
            flash('Judul atau kategori tidak valid.', 'error');
            redirect();
        }

        if (
            !isset($_FILES['gallery_file']) ||
            $_FILES['gallery_file']['error'] !== UPLOAD_ERR_OK
        ) {
            flash('Pilih foto atau video terlebih dahulu.', 'error');
            redirect();
        }

        $file = $_FILES['gallery_file'];

        if (!is_uploaded_file($file['tmp_name']) || $file['size'] <= 0) {
            flash('File upload tidak valid.', 'error');
            redirect();
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $allowedImages = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif'
        ];

        $allowedVideos = [
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/ogg' => 'ogv'
        ];

        if (isset($allowedImages[$mime])) {

            $mediaType = 'image';
            $extension = $allowedImages[$mime];
            $maxSize = MAX_IMAGE_SIZE;

            if (!getimagesize($file['tmp_name'])) {
                flash('File gambar tidak valid.', 'error');
                redirect();
            }

        } elseif (isset($allowedVideos[$mime])) {

            $mediaType = 'video';
            $extension = $allowedVideos[$mime];
            $maxSize = MAX_VIDEO_SIZE;

        } else {
            flash('Format tidak didukung. Gunakan JPG, PNG, WEBP, GIF, MP4, WEBM, atau OGG.', 'error');
            redirect();
        }

        if ($file['size'] > $maxSize) {
            flash(
                $mediaType === 'image'
                    ? 'Ukuran foto maksimal 10 MB.'
                    : 'Ukuran video maksimal 100 MB.',
                'error'
            );
            redirect();
        }

        $storedName = bin2hex(random_bytes(20)) . '.' . $extension;
        $destination = GALLERY_DIR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            flash('Gagal menyimpan file galeri.', 'error');
            redirect();
        }

        try {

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
                ) VALUES (
                    :title,
                    :description,
                    :category,
                    :media_type,
                    :file_name,
                    :original_name,
                    :mime_type,
                    :file_size,
                    :is_published
                )
            ");

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'media_type' => $mediaType,
                'file_name' => $storedName,
                'original_name' => basename($file['name']),
                'mime_type' => $mime,
                'file_size' => $file['size'],
                'is_published' => $isPublished
            ]);

            flash('Foto/video berhasil ditambahkan ke galeri!');

        } catch (PDOException $e) {

            if (is_file($destination)) {
                unlink($destination);
            }

            error_log($e->getMessage());
            flash('Gagal menyimpan data galeri.', 'error');
        }

        redirect();
    }

    // =================================
    // GALLERY: UPDATE DATA
    // =================================

    if (isset($_POST['gallery_update'])) {

        $id = filter_var($_POST['gallery_id'] ?? null, FILTER_VALIDATE_INT);
        $title = trim($_POST['gallery_title'] ?? '');
        $description = trim($_POST['gallery_description'] ?? '');
        $category = $_POST['gallery_category'] ?? '';
        $isPublished = isset($_POST['gallery_published']) ? 1 : 0;

        $allowedCategories = [
            'photography',
            'videography',
            'wedding',
            'commercial'
        ];

        if (
            !$id ||
            $title === '' ||
            !in_array($category, $allowedCategories, true)
        ) {
            flash('Data galeri tidak valid.', 'error');
            redirect();
        }

        $stmt = $pdo->prepare("SELECT * FROM gallery WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();

        if (!$item) {
            flash('Data galeri tidak ditemukan.', 'error');
            redirect();
        }

        $newFileName = $item['file_name'];
        $newOriginalName = $item['original_name'];
        $newMime = $item['mime_type'];
        $newSize = $item['file_size'];
        $newMediaType = $item['media_type'];
        $newDestination = null;

        // File pengganti bersifat opsional.
        if (
            isset($_FILES['gallery_file']) &&
            $_FILES['gallery_file']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['gallery_file'];

            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                flash('Upload file pengganti gagal.', 'error');
                redirect();
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedImages = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif'
            ];

            $allowedVideos = [
                'video/mp4' => 'mp4',
                'video/webm' => 'webm',
                'video/ogg' => 'ogv'
            ];

            if (isset($allowedImages[$mime])) {
                $newMediaType = 'image';
                $extension = $allowedImages[$mime];
                $maxSize = MAX_IMAGE_SIZE;

                if (!getimagesize($file['tmp_name'])) {
                    flash('File gambar pengganti tidak valid.', 'error');
                    redirect();
                }

            } elseif (isset($allowedVideos[$mime])) {
                $newMediaType = 'video';
                $extension = $allowedVideos[$mime];
                $maxSize = MAX_VIDEO_SIZE;

            } else {
                flash('Format file pengganti tidak didukung.', 'error');
                redirect();
            }

            if ($file['size'] <= 0 || $file['size'] > $maxSize) {
                flash('Ukuran file pengganti melebihi batas.', 'error');
                redirect();
            }

            $newFileName = bin2hex(random_bytes(20)) . '.' . $extension;
            $newDestination = GALLERY_DIR . $newFileName;

            if (!move_uploaded_file($file['tmp_name'], $newDestination)) {
                flash('Gagal menyimpan file pengganti.', 'error');
                redirect();
            }

            $newOriginalName = basename($file['name']);
            $newMime = $mime;
            $newSize = $file['size'];
        }

        try {

            $stmt = $pdo->prepare("
                UPDATE gallery SET
                    title = :title,
                    description = :description,
                    category = :category,
                    media_type = :media_type,
                    file_name = :file_name,
                    original_name = :original_name,
                    mime_type = :mime_type,
                    file_size = :file_size,
                    is_published = :is_published
                WHERE id = :id
            ");

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'media_type' => $newMediaType,
                'file_name' => $newFileName,
                'original_name' => $newOriginalName,
                'mime_type' => $newMime,
                'file_size' => $newSize,
                'is_published' => $isPublished,
                'id' => $id
            ]);

            // Hapus file lama hanya setelah update database berhasil.
            if ($newDestination !== null) {
                $oldPath = GALLERY_DIR . basename($item['file_name']);

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            flash('Data galeri berhasil diperbarui!');

        } catch (PDOException $e) {

            if ($newDestination !== null && is_file($newDestination)) {
                unlink($newDestination);
            }

            error_log($e->getMessage());
            flash('Gagal memperbarui data galeri.', 'error');
        }

        redirect();
    }

    // =================================
    // GALLERY: DELETE
    // =================================

    if (isset($_POST['gallery_delete'])) {

        $id = filter_var($_POST['gallery_delete'], FILTER_VALIDATE_INT);

        if (!$id) {
            flash('ID galeri tidak valid.', 'error');
            redirect();
        }

        $stmt = $pdo->prepare("SELECT * FROM gallery WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();

        if (!$item) {
            flash('Foto/video tidak ditemukan.', 'error');
            redirect();
        }

        try {

            $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = :id");
            $stmt->execute(['id' => $id]);

            $path = GALLERY_DIR . basename($item['file_name']);

            if (is_file($path)) {
                unlink($path);
            }

            flash('Foto/video berhasil dihapus!');

        } catch (PDOException $e) {

            error_log($e->getMessage());
            flash('Gagal menghapus foto/video.', 'error');
        }

        redirect();
    }
    verifyCsrf();

        // =================================
    // GALLERY: UPLOAD
    // =================================

    if (isset($_POST['gallery_upload'])) {
        $title = trim($_POST['gallery_title'] ?? '');
        $description = trim($_POST['gallery_description'] ?? '');
        $category = $_POST['gallery_category'] ?? '';

        $categories = [
            'photography',
            'videography',
            'wedding',
            'commercial'
        ];

        if (
            $title === '' ||
            strlen($title) > 255 ||
            !in_array($category, $categories, true)
        ) {
            flash('Judul atau kategori tidak valid.', 'error');
            redirect();
        }

        $uploadedPath = null;

        try {
            $media = galleryStoreUpload(
                $_FILES['gallery_file'] ?? [],
                $galleryUploadDir
            );

            $uploadedPath = $galleryUploadDir . $media['file_name'];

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
                ) VALUES (
                    :title,
                    :description,
                    :category,
                    :media_type,
                    :file_name,
                    :original_name,
                    :mime_type,
                    :file_size,
                    1
                )
            ");

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'media_type' => $media['media_type'],
                'file_name' => $media['file_name'],
                'original_name' => $media['original_name'],
                'mime_type' => $media['mime_type'],
                'file_size' => $media['file_size']
            ]);

            flash('Foto/video berhasil ditambahkan!');

        } catch (Throwable $e) {
            if ($uploadedPath && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log($e->getMessage());
            flash($e->getMessage(), 'error');
        }

        redirect();
    }

    // =================================
    // GALLERY: EDIT
    // =================================

    if (isset($_POST['gallery_edit'])) {
        $id = filter_var($_POST['gallery_edit'], FILTER_VALIDATE_INT);
        $title = trim($_POST['gallery_title'] ?? '');
        $description = trim($_POST['gallery_description'] ?? '');
        $category = $_POST['gallery_category'] ?? '';

        $categories = [
            'photography',
            'videography',
            'wedding',
            'commercial'
        ];

        if (
            !$id ||
            $title === '' ||
            strlen($title) > 255 ||
            !in_array($category, $categories, true)
        ) {
            flash('Data galeri tidak valid.', 'error');
            redirect();
        }

        $stmt = $pdo->prepare(
            "SELECT * FROM gallery WHERE id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $oldMedia = $stmt->fetch();

        if (!$oldMedia) {
            flash('Data galeri tidak ditemukan.', 'error');
            redirect();
        }

        $newMedia = null;
        $newPath = null;

        try {
            $sql = "
                UPDATE gallery
                SET title = :title,
                    description = :description,
                    category = :category
            ";

            $params = [
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'id' => $id
            ];

            if (
                isset($_FILES['gallery_file']) &&
                $_FILES['gallery_file']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $newMedia = galleryStoreUpload(
                    $_FILES['gallery_file'],
                    $galleryUploadDir
                );

                $newPath = $galleryUploadDir . $newMedia['file_name'];

                $sql .= ",
                    media_type = :media_type,
                    file_name = :file_name,
                    original_name = :original_name,
                    mime_type = :mime_type,
                    file_size = :file_size
                ";

                $params['media_type'] = $newMedia['media_type'];
                $params['file_name'] = $newMedia['file_name'];
                $params['original_name'] = $newMedia['original_name'];
                $params['mime_type'] = $newMedia['mime_type'];
                $params['file_size'] = $newMedia['file_size'];
            }

            $sql .= " WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($newMedia) {
                $oldPath = $galleryUploadDir . $oldMedia['file_name'];

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            flash('Data galeri berhasil diperbarui!');

        } catch (Throwable $e) {
            if ($newPath && is_file($newPath)) {
                unlink($newPath);
            }

            error_log($e->getMessage());
            flash('Gagal memperbarui galeri: ' . $e->getMessage(), 'error');
        }

        redirect();
    }

    // =================================
    // GALLERY: PUBLISH / HIDE
    // =================================

    if (isset($_POST['gallery_toggle'])) {
        $id = filter_var($_POST['gallery_toggle'], FILTER_VALIDATE_INT);

        if (!$id) {
            flash('ID galeri tidak valid.', 'error');
            redirect();
        }

        $stmt = $pdo->prepare("
            UPDATE gallery
            SET is_published = IF(is_published = 1, 0, 1)
            WHERE id = :id
        ");

        $stmt->execute(['id' => $id]);

        flash('Status publikasi berhasil diubah.');
        redirect();
    }

    // =================================
    // GALLERY: DELETE
    // =================================

    if (isset($_POST['gallery_delete'])) {
        $id = filter_var($_POST['gallery_delete'], FILTER_VALIDATE_INT);

        if (!$id) {
            flash('ID galeri tidak valid.', 'error');
            redirect();
        }

        $stmt = $pdo->prepare(
            "SELECT file_name FROM gallery WHERE id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $media = $stmt->fetch();

        if (!$media) {
            flash('Media tidak ditemukan.', 'error');
            redirect();
        }

        try {
            $stmt = $pdo->prepare(
                "DELETE FROM gallery WHERE id = :id"
            );
            $stmt->execute(['id' => $id]);

            $path = $galleryUploadDir . $media['file_name'];

            if (is_file($path)) {
                unlink($path);
            }

            flash('Media berhasil dihapus!');

        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('Gagal menghapus media.', 'error');
        }

        redirect();
    }

    // =================================
    // UPLOAD DOCUMENT
    // =================================

    if (isset($_POST['upload'])) {

        if (
            !isset($_FILES['document']) ||
            $_FILES['document']['error'] !== UPLOAD_ERR_OK
        ) {
            flash('Upload gagal. Periksa file yang dipilih.', 'error');
            redirect();
        }

        $file = $_FILES['document'];

        if (
            !is_uploaded_file($file['tmp_name']) ||
            $file['size'] <= 0 ||
            $file['size'] > MAX_FILE_SIZE
        ) {
            flash('Ukuran file tidak valid. Maksimal 10 MB.', 'error');
            redirect();
        }

        $originalName = basename($file['name']);
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (
            !isset($allowedTypes[$extension]) ||
            !in_array($mime, $allowedTypes[$extension], true)
        ) {
            flash('Format file tidak diizinkan.', 'error');
            redirect();
        }

        $storedName = bin2hex(random_bytes(20)) . '.' . $extension;

        $destination = UPLOAD_DIR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            flash('Gagal menyimpan file.', 'error');
            redirect();
        }

        try {

            $stmt = $pdo->prepare("
                INSERT INTO documents (
                    original_name,
                    stored_name,
                    file_extension,
                    mime_type,
                    file_size
                ) VALUES (
                    :original_name,
                    :stored_name,
                    :extension,
                    :mime,
                    :size
                )
            ");

            $stmt->execute([
                'original_name' => $originalName,
                'stored_name' => $storedName,
                'extension' => $extension,
                'mime' => $mime,
                'size' => $file['size']
            ]);

            flash('Dokumen berhasil diupload!');

        } catch (PDOException $e) {

            if (is_file($destination)) {
                unlink($destination);
            }

            error_log($e->getMessage());

            flash('Gagal menyimpan data ke database.', 'error');
        }

        redirect();
    }

    // =================================
    // DELETE DOCUMENT
    // =================================

    if (isset($_POST['delete'])) {

        $id = filter_var(
            $_POST['delete'],
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            flash('ID dokumen tidak valid.', 'error');
            redirect();
        }

        $stmt = $pdo->prepare(
            "SELECT * FROM documents WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        $document = $stmt->fetch();

        if (!$document) {
            flash('Dokumen tidak ditemukan.', 'error');
            redirect();
        }

        try {

            $stmt = $pdo->prepare(
                "DELETE FROM documents WHERE id = :id"
            );

            $stmt->execute(['id' => $id]);

            $path = UPLOAD_DIR . $document['stored_name'];

            if (is_file($path)) {
                unlink($path);
            }

            flash('Dokumen berhasil dihapus!');

        } catch (PDOException $e) {

            error_log($e->getMessage());

            flash('Gagal menghapus dokumen.', 'error');
        }

        redirect();
    }
}

// =================================
// LOGIN PAGE
// =================================

if (!$isLoggedIn):
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | FRAMESTUDIO</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #101010;
            color: white;
            font-family: Arial, sans-serif;
        }

        .login-box {
            width: 90%;
            max-width: 400px;
            background: #1b1b1b;
            padding: 40px;
            border: 1px solid #333;
        }

        h2 span { color: #c6a47e; }

        input {
            width: 100%;
            padding: 14px;
            margin: 10px 0;
            background: #292929;
            border: 1px solid #444;
            color: white;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #c6a47e;
            border: 0;
            font-weight: bold;
            cursor: pointer;
        }

        .error { color: #ff7777; }
    </style>
</head>

<body>

<div class="login-box">

    <h2>FRAME<span>STUDIO.</span></h2>
    <p>Administrator Login</p>

    <?php if (!empty($error)): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= e(csrfToken()) ?>">

        <input type="text"
               name="username"
               placeholder="Username"
               autocomplete="username"
               required>

        <input type="password"
               name="password"
               placeholder="Password"
               autocomplete="current-password"
               required>

        <button type="submit" name="login">
            LOGIN ADMIN
        </button>

    </form>

</div>

</body>
</html>

<?php
exit;
endif;

// =================================
// DASHBOARD DATA
// =================================

$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $pdo->prepare("
        SELECT * FROM documents
        WHERE original_name LIKE :search
        ORDER BY uploaded_at DESC
    ");

    $stmt->execute([
        'search' => '%' . $search . '%'
    ]);

} else {

    $stmt = $pdo->query("
        SELECT * FROM documents
        ORDER BY uploaded_at DESC
    ");

}

$documents = $stmt->fetchAll();


// =================================
// GALLERY DATA
// =================================

$galleryStmt = $pdo->query("
    SELECT *
    FROM gallery
    ORDER BY created_at DESC
");

$galleryItems = $galleryStmt->fetchAll();

$totalGallery = count($galleryItems);
$totalPublished = count(array_filter(
    $galleryItems,
    static function ($item) {
        return !empty($item['is_published']);
    }
));

// Statistics

$totalDocuments = (int)$pdo->query(
    "SELECT COUNT(*) FROM documents"
)->fetchColumn();

$totalSize = (int)$pdo->query(
    "SELECT COALESCE(SUM(file_size), 0) FROM documents"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Document Manager | FRAMESTUDIO</title>

    <style>

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #101010;
            color: white;
            font-family: Arial, sans-serif;
        }

        header {
            background: #191919;
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #333;
        }

        header h2 { margin: 0; }
        header span { color: #c6a47e; }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .card, .upload-box {
            background: #1c1c1c;
            padding: 25px;
            border: 1px solid #333;
        }

        .card h3 {
            color: #c6a47e;
            font-size: 28px;
        }

        input {
            padding: 13px;
            background: #292929;
            color: white;
            border: 1px solid #444;
        }

        input[type=file] { width: 100%; margin: 15px 0; }

        button, .download {
            display: inline-block;
            padding: 11px 16px;
            border: none;
            cursor: pointer;
            background: #c6a47e;
            color: #111;
            font-weight: bold;
            text-decoration: none;
        }

        .danger { background: #a94444; color: white; }
        .logout { background: #333; color: white; }

        .search-form {
            display: flex;
            gap: 10px;
            margin: 25px 0;
        }

        .search-form input { flex: 1; min-width: 0; }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #1c1c1c;
        }

        th, td {
            padding: 15px;
            border-bottom: 1px solid #333;
            text-align: left;
            font-size: 13px;
        }

        th { color: #c6a47e; }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
        }

        .success { background: #234b35; }
        .error { background: #602e2e; }

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .actions form { margin: 0; }

        @media(max-width: 700px) {
            .stats { grid-template-columns: 1fr; }
            .table-wrapper { overflow-x: auto; }
            table { min-width: 650px; }
            .container { width: 94%; }
        }

        /* =================================
   GALLERY MANAGER
================================= */

.gallery-manager {
    margin: 45px 0;
    padding: 25px;
    background: #191919;
    border: 1px solid #333;
}

.gallery-manager h2 {
    color: #c6a47e;
    margin-top: 0;
}

.section-description,
.help-text {
    color: #999;
    font-size: 13px;
}

.gallery-stats {
    display: flex;
    gap: 15px;
    margin: 25px 0;
}

.gallery-stat {
    flex: 1;
    padding: 20px;
    background: #252525;
    border: 1px solid #383838;
}

.gallery-stat span {
    display: block;
    color: #aaa;
    font-size: 13px;
}

.gallery-stat strong {
    display: block;
    color: #c6a47e;
    font-size: 28px;
    margin-top: 8px;
}

.gallery-upload {
    padding: 25px;
    background: #222;
    border: 1px solid #383838;
    margin-bottom: 35px;
}

.gallery-upload h3,
.gallery-list-title {
    color: #c6a47e;
}

.gallery-upload label,
.gallery-edit-form label {
    display: block;
    margin: 15px 0 7px;
    color: #ccc;
    font-size: 13px;
}

.gallery-upload input:not([type="checkbox"]),
.gallery-upload textarea,
.gallery-upload select,
.gallery-edit-form input:not([type="checkbox"]),
.gallery-edit-form textarea,
.gallery-edit-form select {
    display: block;
    width: 100%;
    padding: 12px;
    background: #292929;
    border: 1px solid #444;
    color: white;
    margin-bottom: 10px;
}

.gallery-upload textarea,
.gallery-edit-form textarea {
    min-height: 75px;
    resize: vertical;
}

.publish-label {
    display: flex !important;
    align-items: center;
    gap: 8px;
}

.publish-label input {
    width: auto !important;
    margin: 0;
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.gallery-card {
    min-width: 0;
    background: #222;
    border: 1px solid #383838;
    overflow: hidden;
}

.gallery-preview {
    width: 100%;
    height: 220px;
    background: #080808;
}

.gallery-preview img,
.gallery-preview video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.gallery-card-content {
    padding: 18px;
}

.gallery-card-content h4 {
    margin: 10px 0;
}

.gallery-card-content p {
    color: #aaa;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.gallery-category {
    color: #c6a47e;
    font-size: 12px;
    text-transform: uppercase;
}

.gallery-status {
    display: inline-block;
    padding: 5px 10px;
    font-size: 11px;
    margin: 8px 0;
}

.gallery-status.published {
    background: #234b35;
}

.gallery-status.draft {
    background: #60452e;
}

.gallery-edit-form {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #444;
}

.gallery-edit-form button {
    width: 100%;
    margin-top: 10px;
}

.gallery-delete-form {
    margin-top: 10px;
}

.gallery-delete-form button {
    width: 100%;
}

.gallery-empty {
    grid-column: 1 / -1;
    padding: 30px;
    text-align: center;
    color: #aaa;
    background: #222;
}

@media (max-width: 700px) {
    .gallery-grid {
        grid-template-columns: 1fr;
    }

    .gallery-stats {
        flex-direction: column;
    }

    .gallery-manager {
        padding: 15px;
    }
}

    </style>

</head>

<body>

<header>

    <h2>FRAME<span>STUDIO.</span></h2>

    <form method="POST">
        <input type="hidden"
               name="csrf_token"
               value="<?= e(csrfToken()) ?>">

        <button type="submit"
                name="logout"
                class="logout">
            Logout
        </button>
    </form>

</header>

<main class="container">

    <h1>Document Manager</h1>

    <p style="color:#aaa">
        Kelola seluruh dokumen FRAMESTUDIO.
    </p>

    <?php showFlash(); ?>

    <!-- STATISTICS -->

    <div class="stats">

        <div class="card">
            Total Dokumen
            <h3><?= $totalDocuments ?></h3>
        </div>

        <div class="card">
            Total Penyimpanan
            <h3><?= formatSize($totalSize) ?></h3>
        </div>

        <div class="card">
            Status
            <h3 style="font-size:20px">Online</h3>
        </div>

    </div>

    <!-- ================================= -->
<!-- GALLERY MANAGER -->
<!-- ================================= -->

<section class="gallery-manager">

    <h2>Gallery Manager</h2>

    <p class="section-description">
        Kelola foto dan video yang ditampilkan pada halaman portfolio.
    </p>

    <div class="gallery-stats">

        <div class="gallery-stat">
            <span>Total Media</span>
            <strong><?= $totalGallery ?></strong>
        </div>

        <div class="gallery-stat">
            <span>Dipublikasikan</span>
            <strong><?= $totalPublished ?></strong>
        </div>

    </div>

    <!-- UPLOAD GALLERY -->

    <div class="gallery-upload">

        <h3>+ Tambahkan Foto / Video</h3>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrfToken()) ?>">

            <label>Judul Media</label>

            <input type="text"
                   name="gallery_title"
                   placeholder="Contoh: Wedding Photography"
                   required>

            <label>Deskripsi</label>

            <textarea name="gallery_description"
                      placeholder="Tuliskan deskripsi media..."></textarea>

            <label>Kategori</label>

            <select name="gallery_category" required>
                <option value="photography">Photography</option>
                <option value="videography">Videography</option>
                <option value="wedding">Wedding</option>
                <option value="commercial">Commercial</option>
            </select>

            <label>Pilih Foto atau Video</label>

            <input type="file"
                   name="gallery_file"
                   accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg"
                   required>

            <label class="publish-label">
                <input type="checkbox"
                       name="gallery_published"
                       value="1"
                       checked>
                Publikasikan langsung
            </label>

            <button type="submit" name="gallery_upload">
                Upload ke Galeri
            </button>

            <p class="help-text">
                Foto maksimal 10 MB. Video maksimal 100 MB.
                Format: JPG, PNG, WEBP, GIF, MP4, WEBM, OGG.
            </p>

        </form>

    </div>

    <!-- GALLERY LIST -->

    <h3 class="gallery-list-title">Daftar Galeri</h3>

    <div class="gallery-grid">

        <?php if (empty($galleryItems)): ?>

            <div class="gallery-empty">
                Belum ada foto atau video. Silakan upload media pertama.
            </div>

        <?php else: ?>

            <?php foreach ($galleryItems as $item): ?>

                <article class="gallery-card">

                    <div class="gallery-preview">

                        <?php if ($item['media_type'] === 'video'): ?>

                            <video controls preload="metadata">
                                <source
                                    src="storage/gallery/<?= rawurlencode($item['file_name']) ?>"
                                    type="<?= e($item['mime_type']) ?>">
                            </video>

                        <?php else: ?>

                            <img
                                src="storage/gallery/<?= rawurlencode($item['file_name']) ?>"
                                alt="<?= e($item['title']) ?>">

                        <?php endif; ?>

                    </div>

                    <div class="gallery-card-content">

                        <span class="gallery-category">
                            <?= e(ucfirst($item['category'])) ?>
                        </span>

                        <h4><?= e($item['title']) ?></h4>

                        <p><?= e($item['description'] ?? '') ?></p>

                        <span class="gallery-status <?= $item['is_published'] ? 'published' : 'draft' ?>">
                            <?= $item['is_published'] ? 'Published' : 'Draft' ?>
                        </span>

                        <form method="POST"
                              enctype="multipart/form-data"
                              class="gallery-edit-form">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e(csrfToken()) ?>">

                            <input type="hidden"
                                   name="gallery_id"
                                   value="<?= (int)$item['id'] ?>">

                            <label>Ubah Judul</label>

                            <input type="text"
                                   name="gallery_title"
                                   value="<?= e($item['title']) ?>"
                                   required>

                            <label>Ubah Deskripsi</label>

                            <textarea name="gallery_description"><?= e($item['description'] ?? '') ?></textarea>

                            <label>Kategori</label>

                            <select name="gallery_category">

                                <?php
                                $categories = [
                                    'photography' => 'Photography',
                                    'videography' => 'Videography',
                                    'wedding' => 'Wedding',
                                    'commercial' => 'Commercial'
                                ];
                                ?>

                                <?php foreach ($categories as $value => $label): ?>

                                    <option value="<?= e($value) ?>"
                                        <?= $item['category'] === $value ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <label>Ganti File (opsional)</label>

                            <input type="file"
                                   name="gallery_file"
                                   accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg">

                            <label class="publish-label">
                                <input type="checkbox"
                                       name="gallery_published"
                                       value="1"
                                       <?= $item['is_published'] ? 'checked' : '' ?>>
                                Tampilkan di website
                            </label>

                            <button type="submit" name="gallery_update">
                                Simpan Perubahan
                            </button>

                        </form>

                        <form method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus media ini?')"
                              class="gallery-delete-form">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e(csrfToken()) ?>">

                            <button type="submit"
                                    name="gallery_delete"
                                    value="<?= (int)$item['id'] ?>"
                                    class="danger">
                                Hapus Media
                            </button>

                        </form>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>

    <!-- UPLOAD -->

    <div class="upload-box">

        <h3>Upload Dokumen Baru</h3>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrfToken()) ?>">

            <input
                type="file"
                name="document"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                required
            >

            <button type="submit" name="upload">
                + Upload Document
            </button>

        </form>

        <p style="color:#999;font-size:12px">
            PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX. Maksimal 10 MB.
        </p>

    </div>

    <!-- SEARCH -->

    <form method="GET" class="search-form">

        <input
            type="text"
            name="search"
            placeholder="Cari dokumen..."
            value="<?= e($search) ?>"
        >

        <button type="submit">Search</button>

        <?php if ($search !== ''): ?>
            <a href="backend.php" class="download">Reset</a>
        <?php endif; ?>

    </form>

    <!-- DOCUMENT TABLE -->

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Dokumen</th>
                    <th>Format</th>
                    <th>Ukuran</th>
                    <th>Tanggal Upload</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($documents)): ?>

                    <tr>
                        <td colspan="6" style="text-align:center">
                            Belum ada dokumen.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($documents as $index => $document): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= e($document['original_name']) ?>
                            </td>

                            <td>
                                <?= strtoupper(e($document['file_extension'])) ?>
                            </td>

                            <td>
                                <?= formatSize($document['file_size']) ?>
                            </td>

                            <td>
                                <?= e($document['uploaded_at']) ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="download"
                                        href="backend.php?download=<?= (int)$document['id'] ?>"
                                    >
                                        Download
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus dokumen ini?')">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrfToken()) ?>">

                                        <button
                                            type="submit"
                                            name="delete"
                                            value="<?= (int)$document['id'] ?>"
                                            class="danger"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
