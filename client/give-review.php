<?php
require_once('../config/db.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$client_id = $_SESSION['user_id'];
$booking_id = intval($_GET['booking_id'] ?? 0);

// Get booking details
$booking = $conn->query("
    SELECT b.*, u.name as artist_name, ap.artist_id
    FROM bookings b
    JOIN artist_profiles ap ON b.artist_id = ap.artist_id
    JOIN users u ON ap.user_id = u.user_id
    WHERE b.booking_id = $booking_id AND b.client_id = $client_id AND b.status = 'completed'
")->fetch_assoc();

if (!$booking) {
    redirect('my-bookings.php');
}

// Check if already reviewed
$existing_review = $conn->query("SELECT * FROM reviews WHERE booking_id = $booking_id")->fetch_assoc();
if ($existing_review) {
    redirect('my-bookings.php?message=Already reviewed');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $overall_rating = intval($_POST['overall_rating'] ?? 0);
    $professionalism = intval($_POST['professionalism'] ?? 0);
    $design_quality = intval($_POST['design_quality'] ?? 0);
    $punctuality = intval($_POST['punctuality'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');

    // Validation
    if ($overall_rating < 1 || $overall_rating > 5) {
        $error = "Please provide a valid overall rating!";
    } elseif (empty($comment)) {
        $error = "Please write a comment!";
    } else {
        $artist_id = $booking['artist_id'];

        // Insert review
        $sql = "INSERT INTO reviews (booking_id, client_id, artist_id, rating, professionalism_rating, design_quality_rating, punctuality_rating, comment) 
                VALUES ($booking_id, $client_id, $artist_id, $overall_rating, $professionalism, $design_quality, $punctuality, '$comment')";

        if ($conn->query($sql)) {
            // Update artist rating
            $reviews = $conn->query("SELECT AVG(rating) as avg_rating FROM reviews WHERE artist_id = $artist_id")->fetch_assoc();
            $avg_rating = $reviews['avg_rating'];

            $review_count = $conn->query("SELECT COUNT(*) as count FROM reviews WHERE artist_id = $artist_id")->fetch_assoc();
            $total_reviews = $review_count['count'];

            $conn->query("UPDATE artist_profiles SET rating = $avg_rating, total_reviews = $total_reviews WHERE artist_id = $artist_id");

            $success = "Review submitted successfully! Thank you for your feedback.";
            header("Refresh: 2; URL=my-bookings.php");
        } else {
            $error = "Failed to submit review: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Give Review - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .review-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            max-width: 600px;
            margin: 30px auto;
        }
        .artist-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .artist-avatar {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        .star-rating {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            font-size: 1.5rem;
        }
        .star {
            cursor: pointer;
            color: #ccc;
            transition: color 0.2s;
        }
        .star:hover,
        .star.active {
            color: #ffc107;
        }
        .rating-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
        </div>
    </nav>

    <div class="review-container">
        <h2 class="mb-4 text-center">✨ Share Your Experience</h2>

        <!-- Artist Info -->
        <div class="artist-info">
            <div class="artist-avatar">👩‍🎨</div>
            <h4><?php echo $booking['artist_name']; ?></h4>
            <p class="text-muted">
                Event Date: <?php echo date('d M Y', strtotime($booking['event_date'])); ?>
            </p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="reviewForm">
            <!-- Overall Rating -->
            <div class="form-group">
                <label class="rating-label">Overall Rating *</label>
                <div class="star-rating" id="overallRating">
                    <span class="star" data-value="1">★</span>
                    <span class="star" data-value="2">★</span>
                    <span class="star" data-value="3">★</span>
                    <span class="star" data-value="4">★</span>
                    <span class="star" data-value="5">★</span>
                </div>
                <input type="hidden" id="overall_rating" name="overall_rating" value="0">
                <small class="text-muted d-block mt-2" id="overallText">Please select a rating</small>
            </div>

            <hr>

            <!-- Detailed Ratings -->
            <div class="form-group">
                <label class="rating-label">Professionalism & Behavior</label>
                <div class="star-rating" id="professionalismRating">
                    <span class="star" data-value="1">★</span>
                    <span class="star" data-value="2">★</span>
                    <span class="star" data-value="3">★</span>
                    <span class="star" data-value="4">★</span>
                    <span class="star" data-value="5">★</span>
                </div>
                <input type="hidden" id="professionalism" name="professionalism" value="0">
            </div>

            <div class="form-group">
                <label class="rating-label">Design Quality & Creativity</label>
                <div class="star-rating" id="designQualityRating">
                    <span class="star" data-value="1">★</span>
                    <span class="star" data-value="2">★</span>
                    <span class="star" data-value="3">★</span>
                    <span class="star" data-value="4">★</span>
                    <span class="star" data-value="5">★</span>
                </div>
                <input type="hidden" id="design_quality" name="design_quality" value="0">
            </div>

            <div class="form-group">
                <label class="rating-label">Punctuality & Time Management</label>
                <div class="star-rating" id="punctualityRating">
                    <span class="star" data-value="1">★</span>
                    <span class="star" data-value="2">★</span>
                    <span class="star" data-value="3">★</span>
                    <span class="star" data-value="4">★</span>
                    <span class="star" data-value="5">★</span>
                </div>
                <input type="hidden" id="punctuality" name="punctuality" value="0">
            </div>

            <hr>

            <!-- Comment -->
            <div class="form-group">
                <label class="rating-label">Your Review *</label>
                <textarea class="form-control" name="comment" rows="5" placeholder="Share your experience with this artist..." required></textarea>
                <small class="text-muted">Minimum 10 characters</small>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-send"></i> Submit Review
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setupStarRating(containerId, inputId, textId) {
            const container = document.getElementById(containerId);
            const input = document.getElementById(inputId);
            const textElement = document.getElementById(textId);
            const stars = container.querySelectorAll('.star');

            stars.forEach(star => {
                star.addEventListener('click', () => {
                    const value = star.dataset.value;
                    input.value = value;

                    stars.forEach(s => {
                        if (s.dataset.value <= value) {
                            s.classList.add('active');
                        } else {
                            s.classList.remove('active');
                        }
                    });

                    if (textElement) {
                        const ratings = ['Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
                        textElement.textContent = ratings[value - 1];
                    }
                });

                star.addEventListener('mouseover', () => {
                    const value = star.dataset.value;
                    stars.forEach(s => {
                        if (s.dataset.value <= value) {
                            s.style.color = '#ffc107';
                        } else {
                            s.style.color = '#ccc';
                        }
                    });
                });
            });

            container.addEventListener('mouseout', () => {
                stars.forEach(star => {
                    if (star.classList.contains('active')) {
                        star.style.color = '#ffc107';
                    } else {
                        star.style.color = '#ccc';
                    }
                });
            });
        }

        setupStarRating('overallRating', 'overall_rating', 'overallText');
        setupStarRating('professionalismRating', 'professionalism');
        setupStarRating('designQualityRating', 'design_quality');
        setupStarRating('punctualityRating', 'punctuality');

        document.getElementById('reviewForm').addEventListener('submit', (e) => {
            const overall = document.getElementById('overall_rating').value;
            if (overall === '0') {
                e.preventDefault();
                alert('Please provide an overall rating!');
            }
        });
    </script>
</body>
</html>