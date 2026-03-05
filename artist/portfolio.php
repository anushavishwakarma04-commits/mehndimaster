<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$artist = getArtistByUserId($user_id);
$artist_id = $artist['artist_id'];

$success = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['portfolio_image'])) {
    $title = sanitize($_POST['title'] ?? '');
    $design_type = sanitize($_POST['design_type'] ?? '');

    if (empty($title)) {
        $error = "Please provide a title for the image!";
    } elseif ($_FILES['portfolio_image']['error'] !== UPLOAD_ERR_OK) {
        $error = "File upload error!";
    } else {
        $file = $_FILES['portfolio_image'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowed_types)) {
            $error = "Only JPEG, PNG, GIF, and WebP images are allowed!";
        } elseif ($file['size'] > $max_size) {
            $error = "File size must not exceed 5MB!";
        } else {
            // Create directory if not exists
            $upload_dir = '../uploads/portfolio/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $filename = 'portfolio_' . $artist_id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
            $filepath = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $image_url = 'uploads/portfolio/' . $filename;
                $sql = "INSERT INTO portfolio (artist_id, image_url, design_type, title) 
                        VALUES ($artist_id, '$image_url', '$design_type', '$title')";

                if ($conn->query($sql)) {
                    $success = "Image uploaded successfully!";
                } else {
                    unlink($filepath);
                    $error = "Database error: " . $conn->error;
                }
            } else {
                $error = "Failed to upload file!";
            }
        }
    }
}

// Handle image deletion
if (isset($_GET['delete'])) {
    $portfolio_id = intval($_GET['delete']);
    $portfolio = $conn->query("SELECT image_url FROM portfolio WHERE portfolio_id = $portfolio_id AND artist_id = $artist_id")->fetch_assoc();

    if ($portfolio) {
        $file_path = '../' . $portfolio['image_url'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $conn->query("DELETE FROM portfolio WHERE portfolio_id = $portfolio_id");
        $success = "Image deleted successfully!";
    }
}

// Get portfolio images
$portfolio = $conn->query("SELECT * FROM portfolio WHERE artist_id = $artist_id ORDER BY uploaded_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .upload-area {
            border: 2px dashed #667eea;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            background-color: #f8f9ff;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover {
            background-color: #eef0ff;
            border-color: #764ba2;
        }
        .upload-area.dragging {
            background-color: #e3f2fd;
            border-color: #667eea;
        }
        .portfolio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .portfolio-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            aspect-ratio: 1;
        }
        .portfolio-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .portfolio-item:hover img {
            transform: scale(1.05);
        }
        .portfolio-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 15px;
            color: white;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .portfolio-item:hover .portfolio-overlay {
            opacity: 1;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            display: inline-block;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎨 MehndiMaster</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pricing.php">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="availability.php">Availability</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h2 class="mb-4"><i class="bi bi-images"></i> Portfolio Gallery</h2>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <div class="card mb-4">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-cloud-upload"></i> Upload Design Images</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="upload-area" id="uploadArea">
                                <i class="bi bi-cloud-upload" style="font-size: 2rem; color: #667eea;"></i>
                                <p class="mt-3 mb-1"><strong>Drag and drop your image here</strong></p>
                                <p class="text-muted">or click to select file</p>
                                <input type="file" id="fileInput" name="portfolio_image" accept="image/*" style="display: none;">
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Design Title *</label>
                                    <input type="text" class="form-control" name="title" placeholder="e.g., Bridal Mehndi Design 1" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Design Type</label>
                                    <select class="form-select" name="design_type">
                                        <option value="">Select Type</option>
                                        <option value="simple">Simple Design</option>
                                        <option value="bridal">Bridal Design</option>
                                        <option value="heavy">Heavy Design</option>
                                        <option value="custom">Custom Design</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-cloud-upload"></i> Upload Image
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Portfolio Gallery -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-images"></i> Your Designs (<?php echo $portfolio->num_rows; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($portfolio->num_rows > 0): ?>
                            <div class="portfolio-grid">
                                <?php while ($item = $portfolio->fetch_assoc()): ?>
                                    <div class="portfolio-item">
                                        <img src="<?php echo $item['image_url']; ?>" alt="<?php echo $item['title']; ?>">
                                        <div class="portfolio-overlay">
                                            <p class="mb-2"><strong><?php echo $item['title']; ?></strong></p>
                                            <small class="text-muted mb-2"><?php echo ucfirst($item['design_type']); ?></small>
                                            <a href="?delete=<?php echo $item['portfolio_id']; ?>" class="btn-delete" onclick="return confirm('Delete this image?');">
                                                <i class="bi bi-trash"></i> Delete
                                            </a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> No images uploaded yet. Upload your first design!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');

        // Click to upload
        uploadArea.addEventListener('click', () => fileInput.click());

        // Drag and drop
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragging');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragging');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragging');
            fileInput.files = e.dataTransfer.files;
        });

        // Show selected file
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                uploadArea.innerHTML = `<strong>Selected: ${fileInput.files[0].name}</strong>`;
            }
        });
    </script>
</body>
</html>