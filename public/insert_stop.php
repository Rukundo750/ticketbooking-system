<?php
session_start();
// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
  header('Location: admin_login.php');
  exit;
}

// Include database connection
require '../config/database.php';

$message = '';

// Handle stop insertion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Get data from the form
  $name = trim($_POST['name'] ?? '');
  $location = trim($_POST['location'] ?? '');
  $latitude = trim($_POST['latitude'] ?? '');
  $longitude = trim($_POST['longitude'] ?? '');

  // Basic validation
  if ($name === '' || $location === '' || $latitude === '' || $longitude === '') {
    $message = 'Error: All fields are required.';
  } else {
    // Duplicate Check for Stop Name
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM stops WHERE name = ?");
    $stmt->execute([$name]);
    $count = (int)$stmt->fetchColumn();

    if ($count > 0) {
      $message = 'Error: A stop with this name already exists!';
    } else {
      // Insert stop
      $stmt = $pdo->prepare("INSERT INTO stops (name, location, latitude, longitude) VALUES (?, ?, ?, ?)");
      try {
        if ($stmt->execute([$name, $location, $latitude, $longitude])) {
          header('Location: view_stops.php');
          exit;
        } else {
          $message = 'Error inserting stop.';
        }
      } catch (PDOException $e) {
        $message = 'Error adding stop: ' . $e->getMessage();
        error_log('Insert Stop Error: ' . $e->getMessage());
      }
    }
  }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Insert Stop</title>
<link rel="stylesheet" href="../public/common.css" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    min-height: 100vh;
    padding: 20px;
    color: #1f2937;
  }

  .form-container {
    max-width: 620px;
    margin: 50px auto;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.25);
    animation: slideUp 0.6s ease-out;
  }
  @keyframes slideUp { from {opacity:0; transform: translateY(30px);} to {opacity:1; transform: translateY(0);} }

  .form-header { text-align: center; margin-bottom: 28px; }
  .form-header h1 {
    font-size: 2.1rem; font-weight: 800;
    background: linear-gradient(135deg, #4facfe, #00f2fe);
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
    display: inline-flex; align-items: center; gap: 12px;
  }
  .form-header p { margin-top: 6px; color: #64748b; }

  .alert {
    padding: 14px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 500;
    display: flex; align-items: center; gap: 10px; border: 1px solid transparent;
  }
  .alert-error { background: linear-gradient(135deg, #fef2f2, #fecaca); color: #991b1b; border-color: #f87171; }

  .form-group { position: relative; margin-bottom: 20px; }
  .input-wrapper { position: relative; }

  .input-wrapper i {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    color: #9ca3af; font-size: 1.05rem; transition: color .25s ease; z-index: 2;
  }

  .input-wrapper label {
    position: absolute; left: 50px; top: 17px; color: #9ca3af; font-weight: 400;
    transition: all .2s ease; pointer-events: none; background: #fff; padding: 0 8px; z-index: 3;
  }

  input[type="text"], input[type="number"] {
    width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
    padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
    transition: all .25s ease; outline: none; color: #111827;
  }
  input:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
  .input-wrapper.focused i { color: #4facfe; }

  /* Floating label for inputs */
  .input-wrapper.filled label,
  .input-wrapper.focused label {
    top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
  }

  .button-group { display: flex; gap: 14px; margin-top: 26px; justify-content: center; flex-wrap: wrap; }
  .btn {
    padding: 14px 28px; border: none; border-radius: 12px; font-weight: 700; font-size: 1rem;
    cursor: pointer; transition: all .25s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 10px;
    position: relative; z-index: 2;
  }
  .btn-primary {
    background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;
    box-shadow: 0 6px 18px rgba(79,172,254,0.35);
  }
  .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(79,172,254,0.45); }
  .btn-secondary { background: #f8fafc; color: #475569; border: 2px solid #e2e8f0; }
  .btn-secondary:hover { background: #eef2f7; transform: translateY(-2px); }

  @media (max-width: 768px) {
    .form-container { padding: 24px; margin: 20px auto; }
  }
</style>
</head>
<body>
  <div class="form-container">
    <div class="form-header">
      <h1><i class="fas fa-location-dot"></i> Insert Stop</h1>
      <p>Add a new stop with coordinates</p>
    </div>

    <?php if (!empty($message)): ?>
      <div class="alert alert-error" role="alert">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <?php echo htmlspecialchars($message); ?>
      </div>
    <?php endif; ?>

    <form id="insert-stop-form" action="" method="post" novalidate>
      <div class="form-group">
        <div class="input-wrapper">
          <input
            type="text"
            id="name"
            name="name"
            placeholder=" "
            required
            value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
          />
          <i class="fas fa-map-pin" aria-hidden="true"></i>
          <label for="name">Stop Name</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input
            type="text"
            id="location"
            name="location"
            placeholder=" "
            required
            value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>"
          />
          <i class="fas fa-location-arrow" aria-hidden="true"></i>
          <label for="location">Location</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input
            type="number"
            id="latitude"
            name="latitude"
            step="any"
            placeholder=" "
            required
            value="<?php echo isset($_POST['latitude']) ? htmlspecialchars($_POST['latitude']) : ''; ?>"
          />
          <i class="fas fa-location-crosshairs" aria-hidden="true"></i>
          <label for="latitude">Latitude</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input
            type="number"
            id="longitude"
            name="longitude"
            step="any"
            placeholder=" "
            required
            value="<?php echo isset($_POST['longitude']) ? htmlspecialchars($_POST['longitude']) : ''; ?>"
          />
          <i class="fas fa-compass" aria-hidden="true"></i>
          <label for="longitude">Longitude</label>
        </div>
      </div>

      <div class="button-group">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-plus" aria-hidden="true"></i>
          Insert
        </button>
        <a href="view_stops.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left" aria-hidden="true"></i>
          Back
        </a>
      </div>
    </form>
  </div>

  <script>
    // Floating label handling for inputs
    function updateFilledState(el) {
      const wrapper = el.closest('.input-wrapper');
      if (!wrapper) return;
      const hasValue = el.value && el.value.trim() !== '';
      wrapper.classList.toggle('filled', hasValue);
    }

    document.querySelectorAll('.input-wrapper input').forEach((el) => {
      updateFilledState(el); // initial state
      el.addEventListener('input', () => updateFilledState(el));
      el.addEventListener('change', () => updateFilledState(el));
      el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
      el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
    });
  </script>


</body>
</html>