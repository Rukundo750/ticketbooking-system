<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
require '../config/database.php';

// Fetch cars for dropdown (plate_number, name)
$cars_for_dropdown = [];
try {
    $stmt_cars = $pdo->prepare("SELECT plate_number, name FROM cars ORDER BY plate_number");
    $stmt_cars->execute();
    $cars_for_dropdown = $stmt_cars->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching cars: " . $e->getMessage());
}

$error_message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $license_number = $_POST['license_number'] ?? '';
    $category = $_POST['category'] ?? '';
    $plate_number = $_POST['plate_number'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Duplicate check
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM drivers WHERE license_number = ? OR email = ?");
    $check_stmt->execute([$license_number, $email]);
    $count = (int) $check_stmt->fetchColumn();

    if ($count > 0) {
        $error_message = "A driver with this license number or email already exists.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert (no car_name, matching your schema)
        $insert_stmt = $pdo->prepare(
            "INSERT INTO drivers (name, license_number, category, plate_number, phone, email, password)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        try {
            if ($insert_stmt->execute([$name, $license_number, $category, $plate_number, $phone, $email, $hashed_password])) {
                header('Location: view_drivers.php');
                exit;
            } else {
                $error_message = "Error inserting driver.";
            }
        } catch (PDOException $e) {
            $error_message = "DB Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Insert Driver</title>
  <link rel="stylesheet" href="../public/common.css" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
  <style>
    /* Reset / base */
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      min-height: 100vh;
      padding: 20px;
      color: #1f2937;
    }

    /* Card container */
    .form-container {
      max-width: 560px;
      margin: 50px auto;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(20px);
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.25);
      position: relative;
      overflow: hidden;
      animation: slideUp 0.6s ease-out;
    }
    @keyframes slideUp { from {opacity:0; transform: translateY(30px);} to {opacity:1; transform: translateY(0);} }

    /* Header */
    .form-header { text-align: center; margin-bottom: 36px; }
    .form-header h1 {
      font-size: 2.25rem; font-weight: 800;
      background: linear-gradient(135deg, #4facfe, #00f2fe);
      -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
      display: inline-flex; align-items: center; gap: 12px;
    }
    .form-header p { margin-top: 8px; color: #64748b; }

    /* Alerts */
    .alert {
      padding: 14px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 500;
      display: flex; align-items: center; gap: 10px; border: 1px solid transparent;
    }
    .alert-error {
      background: linear-gradient(135deg, #fef2f2, #fecaca);
      color: #991b1b; border-color: #f87171;
    }

    /* Form layout */
    .form-group { position: relative; margin-bottom: 22px; }
    .input-wrapper { position: relative; }

    /* Icon inside inputs */
    .input-wrapper i {
      position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
      color: #9ca3af; font-size: 1.05rem; transition: color .25s ease; z-index: 2;
    }

    /* Floating labels (default position) */
    .input-wrapper label {
      position: absolute; left: 50px; top: 17px; color: #9ca3af; font-weight: 400;
      transition: all .2s ease; pointer-events: none; background: #fff; padding: 0 8px; z-index: 3;
    }

    /* Fields */
    input[type="text"], input[type="tel"], input[type="email"], input[type="password"], select {
      width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
      padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
      transition: all .25s ease; outline: none; color: #111827;
    }
    input:focus, select:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }

    /* Floating label states for inputs (driven by JS) */
    .input-wrapper.filled label,
    .input-wrapper.focused label {
      top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
    }
    .input-wrapper.focused i { color: #4facfe; }

    /* Select UI */
    select {
      cursor: pointer; appearance: none;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
      background-position: right 12px center; background-repeat: no-repeat; background-size: 16px;
    }

    /* Select-specific: keep label "in front" of the select text */
    .input-wrapper.has-select label {
      top: -8px; left: 42px; font-size: 0.85rem; color: #6b7280; font-weight: 600;
      pointer-events: none; z-index: 3;
    }
    .input-wrapper.has-select select {
      position: relative; z-index: 1; padding-top: 20px;
    }
    .input-wrapper.has-select.focused label { color: #4facfe; }

    /* Buttons */
    .button-group { display: flex; gap: 14px; margin-top: 28px; justify-content: center; flex-wrap: wrap; }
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
    .btn-secondary:hover { background: #eef2f7; transform: translateY(-2px); text-decoration: none; }

    /* Responsive */
    @media (max-width: 640px) {
      .form-container { margin: 20px; padding: 28px 20px; }
      .form-header h1 { font-size: 1.9rem; }
      .btn { width: 100%; justify-content: center; }
    }

    /* Remove any old rules like:
       input:focus + i + label, input:not(:placeholder-shown) + i + label,
       select:focus + i + label, select:not([value=""]) + i + label
       to avoid conflicts. */
  </style>
</head>
<body>
  <div class="form-container">
    <div class="form-header">
      <h1><i class="fas fa-id-card-clip" aria-hidden="true"></i> Insert Driver</h1>
      <p>Add a new driver and assign a vehicle</p>
    </div>

    <?php if (!empty($error_message)): ?>
      <div class="alert alert-error" role="alert">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <?php echo htmlspecialchars($error_message); ?>
      </div>
    <?php endif; ?>

    <form method="post" action="" novalidate>
      <div class="form-group">
        <div class="input-wrapper">
          <input type="text" id="name" name="name" placeholder=" " required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" />
          <i class="fas fa-user" aria-hidden="true"></i>
          <label for="name">Driver Name</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input type="text" id="license_number" name="license_number" placeholder=" " required value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>" />
          <i class="fas fa-id-card" aria-hidden="true"></i>
          <label for="license_number">License Number</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input type="text" id="category" name="category" placeholder=" " required value="<?php echo htmlspecialchars($_POST['category'] ?? ''); ?>" />
          <i class="fas fa-layer-group" aria-hidden="true"></i>
          <label for="category">Category</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper has-select">
          <select id="plate_number" name="plate_number" required>
            <option value="">Select Plate Number</option>
            <?php
              $selectedPlate = $_POST['plate_number'] ?? '';
              foreach ($cars_for_dropdown as $car):
                $rawPlate = $car['plate_number'];
                $plate = htmlspecialchars($rawPlate);
            ?>
              <option value="<?php echo $plate; ?>" <?php echo ($selectedPlate === $rawPlate) ? 'selected' : ''; ?>>
                <?php echo $plate; ?>
              </option>
            <?php endforeach; ?>
          </select>
          <i class="fas fa-hashtag" aria-hidden="true"></i>
          <label for="plate_number">Assigned Plate Number</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input type="tel" id="phone" name="phone" placeholder=" " required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" />
          <i class="fas fa-phone" aria-hidden="true"></i>
          <label for="phone">Phone</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input type="email" id="email" name="email" placeholder=" " required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" />
          <i class="fas fa-envelope" aria-hidden="true"></i>
          <label for="email">Email</label>
        </div>
      </div>

      <div class="form-group">
        <div class="input-wrapper">
          <input type="password" id="password" name="password" placeholder=" " required autocomplete="new-password" />
          <i class="fas fa-lock" aria-hidden="true"></i>
          <label for="password">Password</label>
        </div>
      </div>

      <div class="button-group">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-plus" aria-hidden="true"></i>
          Insert Driver
        </button>
        <a href="view_drivers.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left" aria-hidden="true"></i>
          Back
        </a>
      </div>
    </form>
  </div>

  <script>
    // Floating label handling for inputs and selects
    function updateFilledState(el) {
      const wrapper = el.closest('.input-wrapper');
      if (!wrapper) return;
      const hasValue = !!(el.value && el.value.trim() !== '');
      // For selects, we don't move the label (it's pinned), but we can still mark filled if you want styles.
      if (!wrapper.classList.contains('has-select')) {
        wrapper.classList.toggle('filled', hasValue);
      }
    }

    document.querySelectorAll('.input-wrapper input, .input-wrapper select').forEach((el) => {
      updateFilledState(el); // initial state (handles POST-filled values)
      el.addEventListener('input', () => updateFilledState(el));
      el.addEventListener('change', () => updateFilledState(el));
      el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
      el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
    });
  </script>
</body>
</html>