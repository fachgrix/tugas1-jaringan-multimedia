<?php

include 'koneksi.php';

$message = "";

// ==============================
// PROSES UPLOAD FILE
// ==============================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['media_file'])) {

    $title = trim($_POST['title']);
    $file = $_FILES['media_file'];

    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];

    // Ekstensi file yang diizinkan
    $allowedImage = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedAudio = ['mp3', 'wav', 'ogg'];

    // Mengambil ekstensi file
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // Mengecek error upload
    if ($fileError === 0) {

        // Mengecek format file
        if (in_array($fileExt, array_merge($allowedImage, $allowedAudio))) {

            // Batas ukuran maksimal 5 MB
            if ($fileSize <= 5 * 1024 * 1024) {

                // Membuat nama file unik
                $newFileName = uniqid('media_', true) . '.' . $fileExt;

                // Folder penyimpanan
                $uploadDir = 'uploads/';

                // Membuat folder jika belum ada
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                // Lokasi file tujuan
                $fileDestination = $uploadDir . $newFileName;

                // Memindahkan file ke folder uploads
                if (move_uploaded_file($fileTmpName, $fileDestination)) {

                    // Menyimpan informasi file ke database
                    $stmt = $pdo->prepare("
                        INSERT INTO assets 
                        (title, file_name, file_type, file_size) 
                        VALUES (?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $title,
                        $newFileName,
                        $fileExt,
                        $fileSize
                    ]);

                    $message = "
                        <div class='alert success'>
                            <span class='alert-icon'>✓</span>
                            <div>
                                <strong>Upload berhasil!</strong>
                                <p>Aset multimedia berhasil diunggah ke server.</p>
                            </div>
                        </div>
                    ";

                } else {

                    $message = "
                        <div class='alert error'>
                            <span class='alert-icon'>!</span>
                            <div>
                                <strong>Upload gagal</strong>
                                <p>Gagal memindahkan file ke direktori server.</p>
                            </div>
                        </div>
                    ";
                }

            } else {

                $message = "
                    <div class='alert error'>
                        <span class='alert-icon'>!</span>
                        <div>
                            <strong>Ukuran file terlalu besar</strong>
                            <p>Maksimal ukuran file adalah 5MB.</p>
                        </div>
                    </div>
                ";
            }

        } else {

            $message = "
                <div class='alert error'>
                    <span class='alert-icon'>!</span>
                    <div>
                        <strong>Format file tidak didukung</strong>
                        <p>Gunakan Gambar (JPG/PNG) atau Audio (MP3/WAV/OGG).</p>
                    </div>
                </div>
            ";
        }

    } else {

        $message = "
            <div class='alert error'>
                <span class='alert-icon'>!</span>
                <div>
                    <strong>Terjadi kesalahan</strong>
                    <p>Terjadi kesalahan saat upload file.</p>
                </div>
            </div>
        ";
    }
}


// ==============================
// MENGAMBIL DATA ASET
// ==============================
$stmt = $pdo->query("
    SELECT * 
    FROM assets 
    ORDER BY upload_date DESC
");

$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Aset Multimedia</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(circle at top left, rgba(99, 102, 241, 0.15), transparent 35%),
                radial-gradient(circle at bottom right, rgba(139, 92, 246, 0.12), transparent 35%),
                #f5f7fb;
            color: #1f2937;
        }

        /* =========================
           CONTAINER
        ========================= */

        .container {
            width: 92%;
            max-width: 1100px;
            margin: 45px auto;
        }

        /* =========================
           HEADER
        ========================= */

        .header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            padding: 32px;
            border-radius: 18px;
            margin-bottom: 22px;
            box-shadow: 0 12px 30px rgba(79, 70, 229, 0.22);
            position: relative;
            overflow: hidden;
        }

        .header::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            right: -60px;
            top: -80px;
        }

        .header h1 {
            margin: 0 0 8px;
            font-size: 28px;
            position: relative;
            z-index: 1;
        }

        .header p {
            margin: 0;
            opacity: 0.88;
            font-size: 14px;
            position: relative;
            z-index: 1;
        }

        /* =========================
           CARD
        ========================= */

        .card {
            background: #ffffff;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 22px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, 0.07);
            border: 1px solid #eef0f5;
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .card-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 20px;
        }

        .card-title h2 {
            margin: 0;
            font-size: 19px;
            color: #111827;
        }

        .card-title p {
            margin: 4px 0 0;
            font-size: 13px;
            color: #6b7280;
        }

        /* =========================
           ALERT
        ========================= */

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-icon {
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: bold;
            flex-shrink: 0;
        }

        .alert strong {
            display: block;
            margin-bottom: 3px;
        }

        .alert p {
            margin: 0;
        }

        .alert.success {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .alert.success .alert-icon {
            background: #10b981;
            color: white;
        }

        .alert.error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .alert.error .alert-icon {
            background: #ef4444;
            color: white;
        }

        /* =========================
           FORM
        ========================= */

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
            color: #374151;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d9dee8;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            transition: 0.2s;
            background: #fafbfc;
        }

        input[type="text"]:focus {
            border-color: #6366f1;
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px dashed #c7cbd6;
            border-radius: 9px;
            background: #fafbfc;
            font-size: 13px;
            cursor: pointer;
        }

        input[type="file"]:hover {
            border-color: #6366f1;
            background: #f8f8ff;
        }

        .form-info {
            margin-top: 7px;
            font-size: 12px;
            color: #6b7280;
        }

        /* =========================
           BUTTON
        ========================= */

        button {
            border: none;
            padding: 12px 20px;
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: white;
            font-size: 14px;
            font-weight: bold;
            border-radius: 9px;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 5px 12px rgba(79, 70, 229, 0.2);
        }

        button:hover {
            transform: translateY(-1px);
            box-shadow: 0 7px 16px rgba(79, 70, 229, 0.28);
        }

        /* =========================
           TABLE HEADER
        ========================= */

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .table-header h2 {
            margin: 0;
            font-size: 19px;
            color: #111827;
        }

        .asset-count {
            background: #eef2ff;
            color: #4f46e5;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        /* =========================
           TABLE
        ========================= */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e5e7eb;
            border-radius: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th,
        td {
            padding: 13px 14px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            font-size: 13px;
        }

        th {
            background: #f8fafc;
            color: #4b5563;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        tbody tr {
            transition: 0.15s;
        }

        tbody tr:hover {
            background: #fafbff;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        /* =========================
           MEDIA PREVIEW
        ========================= */

        img.preview {
            width: 62px;
            height: 62px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #e5e7eb;
            display: block;
        }

        audio {
            vertical-align: middle;
        }

        /* =========================
           BADGE TIPE FILE
        ========================= */

        .type-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 6px;
            background: #f3f4f6;
            color: #4b5563;
            font-size: 11px;
            font-weight: bold;
        }

        /* =========================
           ACTION
        ========================= */

        .open-btn {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 7px;
            background: #eef2ff;
            color: #4f46e5;
            text-decoration: none;
            font-weight: bold;
            font-size: 12px;
            transition: 0.2s;
        }

        .open-btn:hover {
            background: #4f46e5;
            color: white;
        }

        /* =========================
           EMPTY STATE
        ========================= */

        .empty-state {
            text-align: center !important;
            padding: 40px !important;
            color: #9ca3af;
        }

        .empty-icon {
            font-size: 35px;
            margin-bottom: 8px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 600px) {

            .container {
                width: 94%;
                margin: 20px auto;
            }

            .header {
                padding: 24px;
            }

            .header h1 {
                font-size: 22px;
            }

            .card {
                padding: 18px;
            }

            .table-header {
                align-items: flex-start;
                gap: 10px;
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <!-- HEADER -->
    <div class="header">

        <h1>🎮 Manajemen Aset Multimedia</h1>

        <p>
            Kelola dan simpan aset gambar maupun audio untuk kebutuhan web.
        </p>

    </div>


    <!-- FORM UPLOAD -->
    <div class="card">

        <div class="card-title">

            <div class="card-icon">
                ⬆
            </div>

            <div>

                <h2>Upload Aset Baru</h2>

                <p>
                    Tambahkan file multimedia ke dalam server.
                </p>

            </div>

        </div>


        <?= $message; ?>


        <form action="" method="POST" enctype="multipart/form-data">

            <div class="form-group">

                <label>Judul / Nama Aset</label>

                <input
                    type="text"
                    name="title"
                    required
                    placeholder="Contoh: Background Musik / Karakter Sprite"
                >

            </div>


            <div class="form-group">

                <label>Pilih File</label>

                <input
                    type="file"
                    name="media_file"
                    required
                >

                <div class="form-info">
                    Format yang didukung: JPG, JPEG, PNG, GIF, WEBP, MP3, WAV, OGG
                    • Maksimal 5 MB
                </div>

            </div>


            <button type="submit">
                ⬆ Upload Aset
            </button>

        </form>

    </div>


    <!-- DAFTAR ASET -->
    <div class="card">

        <div class="table-header">

            <div>

                <h2>📁 Daftar Aset</h2>

            </div>

            <div class="asset-count">
                <?= count($assets); ?> Aset
            </div>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>No</th>

                        <th>Preview / Media</th>

                        <th>Judul</th>

                        <th>Tipe</th>

                        <th>Ukuran</th>

                        <th>Aksi</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (empty($assets)): ?>

                        <tr>

                            <td colspan="6" class="empty-state">

                                <div class="empty-icon">
                                    📂
                                </div>

                                Belum ada aset yang diunggah.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php $no = 1; ?>

                        <?php foreach ($assets as $asset): ?>

                            <tr>

                                <td>
                                    <?= $no++; ?>
                                </td>


                                <td>

                                    <?php

                                    $ext = strtolower($asset['file_type']);

                                    $filePath = 'uploads/' . $asset['file_name'];

                                    // Preview gambar
                                    if (
                                        in_array(
                                            $ext,
                                            ['jpg', 'jpeg', 'png', 'gif', 'webp']
                                        )
                                    ) {

                                        echo "
                                            <img 
                                                src='$filePath' 
                                                class='preview'
                                            >
                                        ";

                                    // Player audio
                                    } elseif (
                                        in_array(
                                            $ext,
                                            ['mp3', 'wav', 'ogg']
                                        )
                                    ) {

                                        echo "
                                            <audio controls style='width: 150px;'>
                                                <source 
                                                    src='$filePath' 
                                                    type='audio/$ext'
                                                >
                                            </audio>
                                        ";
                                    }

                                    ?>

                                </td>


                                <td>
                                    <?= htmlspecialchars($asset['title']); ?>
                                </td>


                                <td>

                                    <span class="type-badge">
                                        <?= strtoupper($asset['file_type']); ?>
                                    </span>

                                </td>


                                <td>
                                    <?= number_format(
                                        $asset['file_size'] / 1024,
                                        2
                                    ); ?>
                                    KB
                                </td>


                                <td>

                                    <a
                                        href="<?= $filePath; ?>"
                                        target="_blank"
                                        class="open-btn"
                                    >
                                        Buka File
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
</body>
</html>