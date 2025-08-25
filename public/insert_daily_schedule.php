<?php
session_start();
// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Initialize message variable
$message = "";

// Fetch routes for dropdown
$routes = [];
try {
    $stmt_routes = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt_routes->execute();
    $routes = $stmt_routes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching routes for dropdown: " . $e->getMessage());
    $message = "Error fetching routes. Please try again.";
}

// Fetch cars and their associated drivers using the plate_number
$cars_and_drivers = [];
try {
    $query_cars = "SELECT c.id AS car_id, c.plate_number, c.name AS car_name, d.id AS driver_id, d.name AS driver_name FROM cars c INNER JOIN drivers d ON c.plate_number = d.plate_number ORDER BY c.plate_number";
    $stmt_cars = $pdo->prepare($query_cars);
    $stmt_cars->execute();
    $cars_and_drivers = $stmt_cars->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching cars and drivers for dropdown: " . $e->getMessage());
    $message = "Error fetching car and driver data. Please try again.";
}

// Fetch all drivers for the driver dropdown, just in case
$drivers = [];
try {
    $stmt_drivers = $pdo->prepare("SELECT id, name FROM drivers ORDER BY name");
    $stmt_drivers->execute();
    $drivers = $stmt_drivers->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching drivers for dropdown: " . $e->getMessage());
    $message = "Error fetching drivers. Please try again.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from the form
    $route_id = $_POST['route_id'] ?? '';
    $car_id = $_POST['car_id'] ?? '';
    $driver_id = $_POST['driver_id'] ?? '';
    $car_name = $_POST['car_name'] ?? '';
    $departure_time = $_POST['departure_time'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Basic validation
    if (empty($route_id) || empty($car_id) || empty($driver_id) || empty($car_name) || empty($departure_time)) {
        $message = "Error: Route, Car, Driver, Car Name, and Departure Time are required fields.";
    } else {
        // Format the departure time to include today's date
        $scheduled_departure = date('Y-m-d') . ' ' . $departure_time;

        // Prepare the SQL INSERT statement
        $query = "INSERT INTO daily_schedules (route_id, car_id, driver_id, car_name, departure_time, is_active) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($query);
        try {
            if ($stmt->execute([$route_id, $car_id, $driver_id, $car_name, $scheduled_departure, $is_active])) {
                header('Location: view_daily_schedules.php');
                exit;
            } else {
                $message = "Error inserting daily schedule.";
            }
        } catch (PDOException $e) {
            $message = "Database error adding daily schedule: " . $e->getMessage();
        }
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Insert Daily Schedule</title>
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
    max-width: 760px;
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
  @media (min-width: 720px) {
    .form-grid.two-col {
      grid-template-columns: 1fr 1fr;
    }
  }

  .form-group { position: relative; }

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
    background-repeat: no-repeat; background-position: right 12px center; background-size: 20px;
  }
  select:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }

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
  input[type="text"], input[type="time"] {
    width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
    padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
    transition: all .25s ease; outline: none; color: #111827;
  }
  input[type="text"]:focus, input[type="time"]:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
  .input-wrapper.focused i { color: #4facfe; }
  .input-wrapper.filled label,
  .input-wrapper.focused label {
    top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
  }

  /* Readonly car name styling */
  .readonly {
    background-color: #f3f4f6;
    color: #111827;
  }

  /* Switch style checkbox group */
  .checkbox-group { display: flex; align-items: center; gap: 10px; margin-top: 8px; }
  .checkbox-group input[type="checkbox"] {
    width: 18px; height: 18px;
    accent-color: #4facfe;
  }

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

  @media (max-width: 768px) {
    .form-container { padding: 24px; margin: 20px auto; }
  }
</style>
</head>
<body>
  <div class="form-container">
    <div class="form-header">
      <h1><i class="fas fa-calendar-day" aria-hidden="true"></i> Insert Daily Schedule</h1>
      <p>Create a daily schedule by selecting a route, car, driver, and time</p>
    </div>

    <?php if (!empty($message)): ?>
      <div class="alert alert-error" role="alert" aria-live="polite">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <?php echo htmlspecialchars($message); ?>
      </div>
    <?php endif; ?>

    <form id="insert-daily-schedule-form" action="" method="post" autocomplete="off">
      <div class="form-grid two-col">
        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="select-wrapper">
            <span class="pinned-label">Route</span>
            <i class="fas fa-route select-icon" aria-hidden="true"></i>
            <select id="route_id" name="route_id" required aria-label="Route">
              <option value="">-- Select Route --</option>
              <?php
                $route_post = $_POST['route_id'] ?? '';
                foreach ($routes as $route_option):
                  $rid = (string)$route_option['id'];
                  $selected = ($route_post !== '' && $route_post == $rid) ? 'selected' : '';
              ?>
                <option value="<?php echo htmlspecialchars($rid); ?>" <?php echo $selected; ?>>
                  <?php echo htmlspecialchars($route_option['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <div class="select-wrapper">
            <span class="pinned-label">Car</span>
            <i class="fas fa-car-side select-icon" aria-hidden="true"></i>
            <select id="car_id" name="car_id" required aria-label="Car">
              <option value="">-- Select Car --</option>
              <?php
                $car_post = $_POST['car_id'] ?? '';
                foreach ($cars_and_drivers as $car_and_driver_option):
                  $cid = (string)$car_and_driver_option['car_id'];
                  $selected = ($car_post !== '' && $car_post == $cid) ? 'selected' : '';
              ?>
                <option
                  value="<?php echo htmlspecialchars($cid); ?>"
                  data-car-name="<?php echo htmlspecialchars($car_and_driver_option['car_name']); ?>"
                  data-driver-id="<?php echo htmlspecialchars($car_and_driver_option['driver_id']); ?>"
                  <?php echo $selected; ?>
                >
                  <?php echo htmlspecialchars($car_and_driver_option['plate_number']); ?> (<?php echo htmlspecialchars($car_and_driver_option['driver_name']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <div class="select-wrapper">
            <span class="pinned-label">Driver</span>
            <i class="fas fa-id-badge select-icon" aria-hidden="true"></i>
            <select id="driver_id" name="driver_id" required aria-label="Driver">
              <option value="">-- Select Driver --</option>
              <?php
                $driver_post = $_POST['driver_id'] ?? '';
                foreach ($drivers as $driver_option):
                  $did = (string)$driver_option['id'];
                  $selected = ($driver_post !== '' && $driver_post == $did) ? 'selected' : '';
              ?>
                <option value="<?php echo htmlspecialchars($did); ?>" <?php echo $selected; ?>>
                  <?php echo htmlspecialchars($driver_option['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="input-wrapper">
            <input
              type="text"
              id="car_name_display"
              class="readonly"
              placeholder=" "
              readonly
              value="<?php echo isset($_POST['car_name']) ? htmlspecialchars($_POST['car_name']) : ''; ?>"
              aria-describedby="carNameHint"
            />
            <i class="fas fa-tag" aria-hidden="true"></i>
            <label for="car_name_display">Car Name</label>
            <input type="hidden" id="car_name_hidden" name="car_name" value="<?php echo isset($_POST['car_name']) ? htmlspecialchars($_POST['car_name']) : ''; ?>" />
          </div>
          <div class="hint" id="carNameHint">This name is saved with the schedule for quick reference.</div>
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="input-wrapper">
            <input
              type="time"
              id="departure_time"
              name="departure_time"
              placeholder=" "
              required
              value="<?php echo isset($_POST['departure_time']) ? htmlspecialchars($_POST['departure_time']) : ''; ?>"
            />
            <i class="fas fa-clock" aria-hidden="true"></i>
            <label for="departure_time">Departure Time</label>
          </div>
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="checkbox-group">
            <?php
              $is_active_posted = isset($_POST['is_active']) ? (int)!!$_POST['is_active'] : 1; // default checked
              $checked = $is_active_posted ? 'checked' : '';
            ?>
            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo $checked; ?> />
            <label for="is_active">Is Active</label>
          </div>
        </div>
      </div>

      <div class="button-group">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-plus" aria-hidden="true"></i>
          Insert
        </button>
        <a href="view_daily_schedules.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left" aria-hidden="true"></i>
          Back
        </a>
      </div>
    </form>
  </div>

  <script>
    const carSelect = document.getElementById('car_id');
    const carNameDisplay = document.getElementById('car_name_display');
    const carNameHidden = document.getElementById('car_name_hidden');
    const driverSelect = document.getElementById('driver_id');

    function updateFields() {
      const selectedOption = carSelect.options[carSelect.selectedIndex];

      if (selectedOption.value) {
        // Get values from data attributes
        const selectedCarName = selectedOption.getAttribute('data-car-name');
        const selectedDriverId = selectedOption.getAttribute('data-driver-id');

        // Update car name display and hidden input
        carNameDisplay.value = selectedCarName;
        carNameHidden.value = selectedCarName;
        
        // Update driver dropdown
        if (selectedDriverId) {
          driverSelect.value = selectedDriverId;
        } else {
          driverSelect.value = '';
        }
      } else {
        // Clear fields if no car is selected
        carNameDisplay.value = '';
        carNameHidden.value = '';
        driverSelect.value = '';
      }

      // Update floating label states
      updateFilledState(carNameDisplay);
    }

    // Floating label handling for inputs
    function updateFilledState(el) {
      const wrapper = el.closest('.input-wrapper');
      if (!wrapper) return;
      const hasValue = el.value && el.value.toString().trim() !== '';
      wrapper.classList.toggle('filled', hasValue);
    }

    document.querySelectorAll('.input-wrapper input').forEach((el) => {
      updateFilledState(el); // initial state
      el.addEventListener('input', () => updateFilledState(el));
      el.addEventListener('change', () => updateFilledState(el));
      el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
      el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
    });

    carSelect.addEventListener('change', updateFields);

    // Initialize on page load to handle preselected values
    document.addEventListener('DOMContentLoaded', () => {
      updateFields();
    });
  </script>

</body>
</html>