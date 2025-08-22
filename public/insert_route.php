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

// Fetch stops for dropdowns in their natural database order (by insertion ID)
try {
  $stmt_stops = $pdo->prepare("SELECT id, name FROM stops");
  $stmt_stops->execute();
  $stops = $stmt_stops->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log("Error fetching stops for dropdowns: " . $e->getMessage());
  $message = "Could not load stops list. Please try again later.";
}

// Handle route insertion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $origin_stop_id = $_POST['origin_stop_id'] ?? '';
  $destination_stop_id = $_POST['destination_stop_id'] ?? '';

  if ($name === '' || $origin_stop_id === '' || $destination_stop_id === '') {
    $message = "Error: All fields are required.";
  } elseif ($origin_stop_id === $destination_stop_id) {
    $message = "Error: Origin Stop and Destination Stop cannot be the same.";
  } else {
    // Check duplicate route name
    try {
      $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM routes WHERE name = ?");
      $check_stmt->execute([$name]);
      $count = (int)$check_stmt->fetchColumn();

      if ($count > 0) {
        $message = "Error: A route with this name already exists!";
      } else {
        $stmt = $pdo->prepare("INSERT INTO routes (name, origin_stop_id, destination_stop_id) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $origin_stop_id, $destination_stop_id])) {
          header('Location: view_routes.php');
          exit;
        } else {
          $message = "Error inserting route.";
        }
      }
    } catch (PDOException $e) {
      $message = "Error adding route: " . htmlspecialchars($e->getMessage());
      error_log("Insert route error: " . $e->getMessage());
    }
  }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Insert Route</title>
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
    max-width: 720px;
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

  .form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
  }
  @media (min-width: 700px) {
    .form-grid.two-col {
      grid-template-columns: 1fr 1fr;
    }
  }

  .form-group { position: relative; }

  /* Floating input with icon */
  .input-wrapper { position: relative; }
  .input-wrapper i {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    color: #9ca3af; font-size: 1.05rem; transition: color .25s ease; z-index: 2;
  }
  .input-wrapper label {
    position: absolute; left: 50px; top: 17px; color: #9ca3af; font-weight: 400;
    transition: all .2s ease; pointer-events: none; background: #fff; padding: 0 8px; z-index: 3;
  }
  input[type="text"] {
    width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
    padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
    transition: all .25s ease; outline: none; color: #111827;
  }
  input[type="text"]:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
  .input-wrapper.focused i { color: #4facfe; }
  .input-wrapper.filled label,
  .input-wrapper.focused label {
    top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
  }

  /* Select with icon and pinned label */
  .select-wrapper { position: relative; }
  .select-icon {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    color: #9ca3af; font-size: 1.05rem; z-index: 2;
  }
  .pinned-label {
    position: absolute; left: 50px; top: -8px; font-size: 0.85rem; color: #4facfe; font-weight: 700;
    background: #fff; padding: 0 8px; z-index: 3; border-radius: 6px;
  }
  select {
    width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
    padding: 16px 40px 16px 50px; font-size: 1rem; background: #fff;
    transition: all .25s ease; outline: none; color: #111827; appearance: none;
    background-image: url('data:image/svg+xml;utf8,<svg fill="%239ca3af" height="20" viewBox="0 0 20 20" width="20" xmlns="http://www.w3.org/2000/svg"><path d="M5.516 7.548a.625.625 0 10-.883.884l4.167 4.166a.625.625 0 00.883 0l4.167-4.166a.625.625 0 10-.883-.884L10 10.915 5.516 7.548z"/></svg>');
    background-repeat: no-repeat; background-position: right 12px center;
    background-size: 20px;
  }
  select:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }

  /* Help / hint text */
  .hint { font-size: 0.875rem; color: #64748b; margin-top: 6px; }

  .button-group { display: flex; gap: 14px; margin-top: 26px; justify-content: center; flex-wrap: wrap; }
  .btn {
    padding: 14px 28px; border: none; border-radius: 12px; font-weight: 700; font-size: 1rem;
    cursor: pointer; transition: all .25s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 10px;
  }
  .btn-primary {
    background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;
    box-shadow: 0 6px 18px rgba(79,172,254,0.35);
  }
  .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(79,172,254,0.45); }
  .btn-secondary { background: #f8fafc; color: #475569; border: 2px solid #e2e8f0; }
  .btn-secondary:hover { background: #eef2f7; transform: translateY(-2px); }
  .btn-ghost {
    background: #ffffff; color: #475569; border: 2px dashed #e2e8f0;
  }
  .btn-ghost:hover { background: #f8fafc; transform: translateY(-2px); }

  /* Small swap button between selects */
  .swap-row {
    display: flex; align-items: center; gap: 12px;
  }
  .swap-btn {
    border: none; background: #ffffff; border: 2px solid #e2e8f0; color: #475569;
    width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .2s ease;
  }
  .swap-btn:hover { border-color: #4facfe; color: #4facfe; transform: translateY(-2px); box-shadow: 0 6px 18px rgba(79,172,254,0.25); }

  .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
</style>
</head>
<body>
  <div class="form-container">
    <div class="form-header">
      <h1><i class="fas fa-route" aria-hidden="true"></i> Insert Route</h1>
      <p>Create a new route by choosing origin and destination</p>
    </div>

    <?php if (!empty($message)): ?>
      <div class="alert alert-error" role="alert" aria-live="polite">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <?php echo htmlspecialchars($message); ?>
      </div>
    <?php endif; ?>

    <form id="insert-route-form" action="" method="post">
      <div class="form-grid">
         Route Name 
        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="input-wrapper">
            <input
              type="text"
              id="name"
              name="name"
              placeholder=" "
              required
              value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
              aria-describedby="nameHint"
            />
            <i class="fas fa-signature" aria-hidden="true"></i>
            <label for="name">Route Name</label>
          </div>
          <div class="hint" id="nameHint">Tip: Leave blank and it will auto-fill as Origin → Destination.</div>
        </div>

         Origin and Destination with swap 
        <div class="form-group">
          <div class="select-wrapper">
            <span class="pinned-label">Origin Stop</span>
            <i class="fas fa-location-arrow select-icon" aria-hidden="true"></i>
            <select id="origin_stop_id" name="origin_stop_id" required aria-label="Origin Stop">
              <option value="">-- Select Origin Stop --</option>
              <?php
              $origin_value = $_POST['origin_stop_id'] ?? '';
              foreach ($stops as $stop_option):
                $sid = (string)$stop_option['id'];
                $selected = ($origin_value !== '' && $origin_value == $sid) ? 'selected' : '';
              ?>
                <option value="<?php echo htmlspecialchars($sid); ?>" <?php echo $selected; ?>>
                  <?php echo htmlspecialchars($stop_option['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group swap-row" aria-hidden="false">
          <button type="button" class="swap-btn" id="swapBtn" title="Swap Origin and Destination" aria-label="Swap Origin and Destination">
            <i class="fas fa-right-left"></i>
          </button>
        </div>

        <div class="form-group">
          <div class="select-wrapper">
            <span class="pinned-label">Destination Stop</span>
            <i class="fas fa-location-dot select-icon" aria-hidden="true"></i>
            <select id="destination_stop_id" name="destination_stop_id" required aria-label="Destination Stop">
              <option value="">-- Select Destination Stop --</option>
              <?php
              $destination_value = $_POST['destination_stop_id'] ?? '';
              foreach ($stops as $stop_option):
                $sid = (string)$stop_option['id'];
                $selected = ($destination_value !== '' && $destination_value == $sid) ? 'selected' : '';
              ?>
                <option value="<?php echo htmlspecialchars($sid); ?>" <?php echo $selected; ?>>
                  <?php echo htmlspecialchars($stop_option['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="button-group">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-plus" aria-hidden="true"></i>
          Insert
        </button>
        <a href="view_routes.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left" aria-hidden="true"></i>
          Back
        </a>
      </div>
    </form>
  </div>

  <script>
    // Floating label for Route Name
    (function () {
      const input = document.getElementById('name');
      const wrapper = input.closest('.input-wrapper');

      function update() {
        const hasValue = input.value.trim() !== '';
        wrapper.classList.toggle('filled', hasValue);
      }
      input.addEventListener('focus', () => wrapper.classList.add('focused'));
      input.addEventListener('blur', () => wrapper.classList.remove('focused'));
      input.addEventListener('input', update);
      update();
    })();

    // Auto-fill route name as "Origin → Destination" if user hasn't typed a custom name
    (function () {
      const nameInput = document.getElementById('name');
      const origin = document.getElementById('origin_stop_id');
      const dest = document.getElementById('destination_stop_id');
      const swapBtn = document.getElementById('swapBtn');

      let userTyped = false;
      nameInput.addEventListener('input', () => {
        userTyped = nameInput.value.trim().length > 0;
      });

      function stopText(sel) {
        const o = sel.options[sel.selectedIndex];
        return o ? o.text.trim() : '';
      }

      function updateName() {
        if (userTyped) return;
        const o = stopText(origin);
        const d = stopText(dest);
        if (o && d && origin.value && dest.value && origin.value !== dest.value) {
          nameInput.value = o + ' → ' + d;
          nameInput.dispatchEvent(new Event('input'));
        }
      }

      origin.addEventListener('change', () => {
        updateName();
        validateDifferent();
      });
      dest.addEventListener('change', () => {
        updateName();
        validateDifferent();
      });

      // Swap origin and destination selections
      swapBtn.addEventListener('click', () => {
        const oVal = origin.value;
        const dVal = dest.value;
        origin.value = dVal;
        dest.value = oVal;
        updateName();
        validateDifferent();
      });

      // Inline validation: origin != destination
      function validateDifferent() {
        if (origin.value && dest.value && origin.value === dest.value) {
          origin.style.borderColor = '#ef4444';
          dest.style.borderColor = '#ef4444';
          origin.style.boxShadow = '0 0 0 3px rgba(239,68,68,0.12)';
          dest.style.boxShadow = '0 0 0 3px rgba(239,68,68,0.12)';
        } else {
          origin.style.borderColor = '#e5e7eb';
          dest.style.borderColor = '#e5e7eb';
          origin.style.boxShadow = 'none';
          dest.style.boxShadow = 'none';
        }
      }

      // Initial validation and name
      updateName();
      validateDifferent();
    })();
  </script>

  
</body>
</html>