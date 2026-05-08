<?php
session_start();

// Data Structure & Initialization
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ['id' => 1, 'title' => 'The Great Gatsby', 'author' => 'F. Scott Fitzgerald', 'genre' => 'Fiction', 'year' => 1925, 'pages' => 180, 'image_url' => 'https://covers.openlibrary.org/b/id/8236390-L.jpg'],
        ['id' => 2, 'title' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'genre' => 'Science', 'year' => 1988, 'pages' => 256, 'image_url' => 'https://covers.openlibrary.org/b/id/8229471-L.jpg'],
        ['id' => 3, 'title' => 'The Innovators', 'author' => 'Walter Isaacson', 'genre' => 'Technology', 'year' => 2014, 'pages' => 544, 'image_url' => 'https://covers.openlibrary.org/b/id/8228543-L.jpg'],
    ];
}
$books = &$_SESSION['books'];

function getNextId($booksArray) {
    $maxId = 0;
    foreach ($booksArray as $book) {
        if ($book['id'] > $maxId) {
            $maxId = $book['id'];
        }
    }
    return $maxId + 1;
}

function isValidImageUrl($url) {
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $extension = strtolower(pathinfo($url, PATHINFO_EXTENSION));
    return in_array($extension, $allowedExtensions);
}

// Initialize variables
$submittedData = [];
$errors = [];

// Edit a book
$isEditMode = false;
$editId = null;

if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $isEditMode = true;
    foreach ($books as $book) {
        if ($book['id'] == $editId) {
            $submittedData = $book;
            break;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Delete a book
    if (isset($_POST['delete_id'])) {
        $deleteId = (int)$_POST['delete_id'];
        $_SESSION['books'] = array_values(array_filter($_SESSION['books'], function($book) use ($deleteId) {
            return $book['id'] !== $deleteId;
        }));
        $_SESSION['success'] = "Book deleted successfully.";
        header("Location: index.php");
        exit;
    }
    
    // Add/Update Book
    $errors = [];
    
    // Sanitizing the inputs 
    $title     = isset($_POST['title'])     ? htmlspecialchars(trim($_POST['title']))     : '';
    $author    = isset($_POST['author'])    ? htmlspecialchars(trim($_POST['author']))    : '';
    $genre     = isset($_POST['genre'])     ? htmlspecialchars(trim($_POST['genre']))     : '';
    $year      = isset($_POST['year'])      ? trim($_POST['year'])                        : '';
    $pages     = isset($_POST['pages'])     ? trim($_POST['pages'])                       : '';
    $image_url = isset($_POST['image_url']) ? htmlspecialchars(trim($_POST['image_url'])) : '';
    
    $submittedData = [
        'title'     => $title,
        'author'    => $author,
        'genre'     => $genre,
        'year'      => $year,
        'pages'     => $pages,
        'image_url' => $image_url
    ];
    
    // Validation Rules
    
    // Title: 3-120 characters
    if (empty($title)) {
        $errors['title'] = "Title is required.";
    } elseif (strlen($title) < 3 || strlen($title) > 120) {
        $errors['title'] = "Title must be between 3 and 120 characters.";
    }
    
    // Author: Must contain at least two words (first and last name)
    if (empty($author)) {
        $errors['author'] = "Author is required.";
    } elseif (str_word_count($author) < 2) {
        $errors['author'] = "Author must contain at least first and last name (two words).";
    }
    
    // Genre: Must exist in $genres array
    if (empty($genre)) {
        $errors['genre'] = "Genre is required.";
    } elseif (!in_array($genre, $genres)) {
        $errors['genre'] = "Please select a valid genre from the list.";
    }
    
    // Year: 4-digit integer between 1000 and current year
    $currentYear = (int)date("Y");
    if (empty($year)) {
        $errors['year'] = "Year is required.";
    } elseif (!ctype_digit($year) || strlen($year) != 4) {
        $errors['year'] = "Year must be a 4-digit number.";
    } else {
        $yearInt = (int)$year;
        if ($yearInt < 1000 || $yearInt > $currentYear) {
            $errors['year'] = "Year must be between 1000 and $currentYear.";
        }
    }
    
    // Pages: Positive integer greater than 0
    if (empty($pages)) {
        $errors['pages'] = "Number of pages is required.";
    } elseif (!ctype_digit($pages) || (int)$pages <= 0) {
        $errors['pages'] = "Pages must be a positive integer greater than 0.";
    }
    
    // Image URL
    if (!empty($image_url) && !isValidImageUrl($image_url)) {
        $errors['image_url'] = "Image URL must end with .jpg, .jpeg, .png, or .gif";
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
            // Update existing book
            $updateId = (int)$_POST['edit_id'];
            foreach ($_SESSION['books'] as $key => $book) {
                if ($book['id'] == $updateId) {
                    $_SESSION['books'][$key] = [
                        'id'        => $updateId,
                        'title'     => $title,
                        'author'    => $author,
                        'genre'     => $genre,
                        'year'      => (int)$year,
                        'pages'     => (int)$pages,
                        'image_url' => $image_url
                    ];
                    break;
                }
            }
            $_SESSION['success'] = "Book updated successfully.";
        } else {
            // Add new book with generated ID
            $newId = getNextId($_SESSION['books']);
            $_SESSION['books'][] = [
                'id'        => $newId,
                'title'     => $title,
                'author'    => $author,
                'genre'     => $genre,
                'year'      => (int)$year,
                'pages'     => (int)$pages,
                'image_url' => $image_url
            ];
            $_SESSION['success'] = "Book added successfully.";
        }
        
        // Clear form data and redirect
        $submittedData = [];
        header("Location: index.php");
        exit;
    }
}

// Search / Filter
$searchTerm = '';
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $searchTerm = htmlspecialchars(trim($_GET['search']));
    $filteredBooks = array_filter($books, function($book) use ($searchTerm) {
        return stripos($book['title'], $searchTerm) !== false || stripos($book['author'], $searchTerm) !== false;
    });
    $displayBooks = $filteredBooks;
} else {
    $displayBooks = $books;
}

// Sorting the table
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : '';
$sortOrder  = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'desc' : 'asc';
if ($sortColumn && in_array($sortColumn, ['title', 'author', 'genre', 'year', 'pages'])) {
    $displayBooks = array_values($displayBooks);
    usort($displayBooks, function($a, $b) use ($sortColumn, $sortOrder) {
        $valA = $a[$sortColumn];
        $valB = $b[$sortColumn];
        if ($sortColumn === 'year' || $sortColumn === 'pages') {
            $valA = (int)$valA;
            $valB = (int)$valB;
        }
        if ($valA == $valB) return 0;
        $result = ($valA < $valB) ? -1 : 1;
        return $sortOrder === 'asc' ? $result : -$result;
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Book Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .book-thumbnail {
            width: 50px;
            height: 70px;
            object-fit: cover;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .table th a {
            text-decoration: none;
            color: white;
        }
        .cover-preview {
            max-width: 80px;
            max-height: 100px;
            margin-top: 5px;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <h1 class="text-center mb-4">Personal Book Library</h1>

        <!-- Success Alert -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="row">
            <!-- Left Column: Add/Edit Book Form -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><?= $isEditMode ? 'Edit Book' : 'Add New Book' ?></h5>
                    </div>
                    <div class="card-body">

                        <!-- Error Alert -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <strong>Please fix the following errors:</strong>
                                <ul class="mb-0 mt-1">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= htmlspecialchars($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <?php if ($isEditMode): ?>
                                <input type="hidden" name="edit_id" value="<?= $editId ?>">
                            <?php endif; ?>

                            <!-- Title Field -->
                            <div class="mb-3">
                                <label for="title" class="form-label">Title *</label>
                                <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                                       id="title" name="title" value="<?= htmlspecialchars($submittedData['title'] ?? '') ?>">
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Author Field -->
                            <div class="mb-3">
                                <label for="author" class="form-label">Author *</label>
                                <input type="text" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>"
                                       id="author" name="author" value="<?= htmlspecialchars($submittedData['author'] ?? '') ?>">
                                <?php if (isset($errors['author'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['author']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Genre Field -->
                            <div class="mb-3">
                                <label for="genre" class="form-label">Genre *</label>
                                <select class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>" id="genre" name="genre">
                                    <option value="">-- Select Genre --</option>
                                    <?php foreach ($genres as $g): ?>
                                        <option value="<?= htmlspecialchars($g) ?>"
                                            <?= (isset($submittedData['genre']) && $submittedData['genre'] == $g) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($g) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['genre'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['genre']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Year Field -->
                            <div class="mb-3">
                                <label for="year" class="form-label">Year *</label>
                                <input type="number" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>"
                                       id="year" name="year" value="<?= htmlspecialchars($submittedData['year'] ?? '') ?>">
                                <?php if (isset($errors['year'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['year']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Pages Field -->
                            <div class="mb-3">
                                <label for="pages" class="form-label">Pages *</label>
                                <input type="number" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>"
                                       id="pages" name="pages" value="<?= htmlspecialchars($submittedData['pages'] ?? '') ?>">
                                <?php if (isset($errors['pages'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['pages']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Cover Image URL Field -->
                            <div class="mb-3">
                                <label for="image_url" class="form-label">Cover Image URL</label>
                                <input type="url" class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>"
                                       id="image_url" name="image_url" placeholder="https://example.com/cover.jpg"
                                       value="<?= htmlspecialchars($submittedData['image_url'] ?? '') ?>">
                                <div class="form-text">Optional: URL ending with .jpg, .jpeg, .png, or .gif</div>
                                <?php if (isset($errors['image_url'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['image_url']) ?></div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <?= $isEditMode ? 'Update Book' : 'Add Book' ?>
                            </button>
                            
                            <?php if ($isEditMode): ?>
                                <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column: Book Collection Table -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="mb-0">Book Collection</h5>
                            </div>
                            <div class="col-md-6">
                                <!-- Search Bar -->
                                <form method="GET" action="" class="d-flex">
                                    <input type="text" class="form-control me-2" name="search"
                                           placeholder="Search by title or author..."
                                           value="<?= htmlspecialchars($searchTerm) ?>">
                                    <button type="submit" class="btn btn-outline-primary">Search</button>
                                    <?php if ($searchTerm !== ''): ?>
                                        <a href="index.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <!-- Bootstrap table with striped, hover, bordered classes -->
                            <table class="table table-striped table-hover table-bordered mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Cover</th>
                                        <th>
                                            <a href="?sort=title&order=<?= ($sortColumn == 'title' && $sortOrder == 'asc') ? 'desc' : 'asc' ?><?= $searchTerm ? '&search='.urlencode($searchTerm) : '' ?>" class="text-white text-decoration-none">
                                                Title <?= ($sortColumn == 'title') ? ($sortOrder == 'asc' ? '↑' : '↓') : '' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=author&order=<?= ($sortColumn == 'author' && $sortOrder == 'asc') ? 'desc' : 'asc' ?><?= $searchTerm ? '&search='.urlencode($searchTerm) : '' ?>" class="text-white text-decoration-none">
                                                Author <?= ($sortColumn == 'author') ? ($sortOrder == 'asc' ? '↑' : '↓') : '' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=genre&order=<?= ($sortColumn == 'genre' && $sortOrder == 'asc') ? 'desc' : 'asc' ?><?= $searchTerm ? '&search='.urlencode($searchTerm) : '' ?>" class="text-white text-decoration-none">
                                                Genre <?= ($sortColumn == 'genre') ? ($sortOrder == 'asc' ? '↑' : '↓') : '' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=year&order=<?= ($sortColumn == 'year' && $sortOrder == 'asc') ? 'desc' : 'asc' ?><?= $searchTerm ? '&search='.urlencode($searchTerm) : '' ?>" class="text-white text-decoration-none">
                                                Year <?= ($sortColumn == 'year') ? ($sortOrder == 'asc' ? '↑' : '↓') : '' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=pages&order=<?= ($sortColumn == 'pages' && $sortOrder == 'asc') ? 'desc' : 'asc' ?><?= $searchTerm ? '&search='.urlencode($searchTerm) : '' ?>" class="text-white text-decoration-none">
                                                Pages <?= ($sortColumn == 'pages') ? ($sortOrder == 'asc' ? '↑' : '↓') : '' ?>
                                            </a>
                                        </th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($displayBooks) === 0): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No books found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php $counter = 1; ?>
                                        <?php foreach ($displayBooks as $book): ?>
                                            <tr>
                                                <td><?= $counter++ ?></td>
                                                <td>
                                                    <?php if (!empty($book['image_url']) && isValidImageUrl($book['image_url'])): ?>
                                                        <img src="<?= htmlspecialchars($book['image_url']) ?>"
                                                             alt="<?= htmlspecialchars($book['title']) ?> cover"
                                                             class="book-thumbnail"
                                                             onerror="this.src='https://placehold.co/50x70?text=No+Cover'">
                                                    <?php else: ?>
                                                        <img src="https://placehold.co/50x70?text=No+Cover"
                                                             alt="No cover"
                                                             class="book-thumbnail">
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($book['title']) ?></td>
                                                <td><?= htmlspecialchars($book['author']) ?></td>
                                                <td><?= htmlspecialchars($book['genre']) ?></td>
                                                <td><?= (int)$book['year'] ?></td>
                                                <td><?= (int)$book['pages'] ?></td>
                                                <td>
                                                    <!-- Edit Button -->
                                                    <a href="?edit_id=<?= $book['id'] ?>" class="btn btn-sm btn-warning">Edit</a>

                                                    <button type="button" class="btn btn-sm btn-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#deleteModal<?= $book['id'] ?>">
                                                        Delete
                                                    </button>

                                                    <div class="modal fade" id="deleteModal<?= $book['id'] ?>" tabindex="-1"
                                                         aria-labelledby="deleteModalLabel<?= $book['id'] ?>" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title" id="deleteModalLabel<?= $book['id'] ?>">Confirm Delete</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    Are you sure you want to delete
                                                                    <strong><?= htmlspecialchars($book['title']) ?></strong>
                                                                    by <?= htmlspecialchars($book['author']) ?>?
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <form method="POST" style="display:inline-block;">
                                                                        <input type="hidden" name="delete_id" value="<?= $book['id'] ?>">
                                                                        <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
