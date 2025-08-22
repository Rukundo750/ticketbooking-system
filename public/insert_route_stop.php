<?php
// Enable error reporting for debugging (optional for production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
// Authentication check
if (!isset($_SESSION['admin_id'])) {
  header('Location: admin_login.php');
  exit;
}

require '../config/database.php'; // Ensure this path is correct
$message = "";

// Fetch all routes
try {
  $stmtRoutes = $pdo->prepare("SELECT id, name, origin_stop_id, destination_stop_id FROM routes ORDER BY name");
  $stmtRoutes->execute();
  $routes = $stmtRoutes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log("Error fetching routes: " . $e->getMessage());
  $routes = [];
  $message = "Database error fetching routes: " . $e->getMessage();
}

// Fetch all available stops from the 'stops' table
try {
  $stmtAllStops = $pdo->prepare("SELECT id, name FROM stops ORDER BY id"); // Keep by ID for range filtering logic
  $stmtAllStops->execute();
  $allAvailableStops = $stmtAllStops->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log("Error fetching all stops: " . $e->getMessage());
  $allAvailableStops = [];
  $message = "Database error fetching all stops: " . $e->getMessage();
}

// Fetch existing route_stops data to determine next stop order for a route
try {
  $stmtRouteStopsData = $pdo->prepare("
    SELECT s.id AS stop_id, s.name AS stop_name, rs.route_id, rs.stop_order
    FROM stops s
    INNER JOIN route_stops rs ON s.id = rs.stop_id
    ORDER BY rs.route_id, rs.stop_order
  ");
  $stmtRouteStopsData->execute();
  $existingRouteStops = $stmtRouteStopsData->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log("Error fetching existing route stops data: " . $e->getMessage());
  $existingRouteStops = [];
  $message = "Database error fetching existing route stops data: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $route_id   = $_POST['route_id'] ?? '';
  $stop_id    = $_POST['stop_id'] ?? '';
  $stop_order = $_POST['stop_order'] ?? '';
  $travel_time = $_POST['travel_time'] ?? '0';

  if (empty($route_id) || empty($stop_id) || empty($stop_order)) {
    $message = "Error: All fields except travel time are required.";
  } elseif (!is_numeric($stop_order) || $stop_order <= 0) {
    $message = "Error: Stop order must be a positive number.";
  } elseif (!is_numeric($travel_time) || $travel_time < 0) {
    $message = "Error: Travel time must be zero or positive.";
  } else {
    // Check for existing route-stop-stop_order combination
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM route_stops WHERE route_id = ? AND stop_id = ? AND stop_order = ?");
    try {
      $checkStmt->execute([$route_id, $stop_id, $stop_order]);
      $count = $checkStmt->fetchColumn();
    } catch (PDOException $e) {
      $message = "Database error checking existing combination: " . $e->getMessage();
      $count = 1; // Prevent insertion on error
    }

    if ($count > 0) {
      $message = "Error: This route-stop-stop_order combination already exists.";
    } else {
      // Also check if the stop_id is already assigned to this route (any order)
      $checkStopOnRouteStmt = $pdo->prepare("SELECT COUNT(*) FROM route_stops WHERE route_id = ? AND stop_id = ?");
      try {
        $checkStopOnRouteStmt->execute([$route_id, $stop_id]);
        $stopOnRouteCount = $checkStopOnRouteStmt->fetchColumn();
      } catch (PDOException $e) {
        $message = "Database error checking if stop is already on route: " . $e->getMessage();
        $stopOnRouteCount = 1; // Prevent insertion on error
      }

      if ($stopOnRouteCount > 0) {
        $message = "Error: This stop is already assigned to this route. Please choose a different stop or update the existing entry.";
      } else {
        $insertStmt = $pdo->prepare("INSERT INTO route_stops (route_id, stop_id, stop_order, travel_time) VALUES (?, ?, ?, ?)");
        try {
          if ($insertStmt->execute([$route_id, $stop_id, $stop_order, $travel_time])) {
            header('Location: view_route_stops.php'); // Redirect on success
            exit;
          } else {
            $message = "Error inserting route stop.";
          }
        } catch (PDOException $e) {
          $message = "Database error during insertion: " . $e->getMessage();
        }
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
<title>Insert Route Stop</title>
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
  @media (min-width: 700px) {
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
  input[type="number"] {
    width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
    padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
    transition: all .25s ease; outline: none; color: #111827;
  }
  input[type="number"]:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
  .input-wrapper.focused i { color: #4facfe; }
  .input-wrapper.filled label,
  .input-wrapper.focused label {
    top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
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
      <h1><i class="fas fa-location-dot" aria-hidden="true"></i> Insert Route Stop</h1>
      <p>Add an intermediate stop to a route and set its order and travel time</p>
    </div>

    <?php if (!empty($message)): ?>
      <div class="alert alert-error" role="alert" aria-live="polite">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <?php echo htmlspecialchars($message); ?>
      </div>
    <?php endif; ?>

    <form action="" method="post" id="insert-route-stop-form" autocomplete="off">
      <div class="form-grid two-col">
        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="select-wrapper">
            <span class="pinned-label">Route</span>
            <i class="fas fa-route select-icon" aria-hidden="true"></i>
            <select id="route_id" name="route_id" required aria-label="Route">
              <option value="">-- Select Route --</option>
              <?php foreach ($routes as $route_option): ?>
                <option
                  value="<?= htmlspecialchars($route_option['id']) ?>"
                  data-origin="<?= htmlspecialchars($route_option['origin_stop_id']) ?>"
                  data-destination="<?= htmlspecialchars($route_option['destination_stop_id']) ?>"
                  <?php echo (isset($_POST['route_id']) && $_POST['route_id'] == $route_option['id']) ? 'selected' : ''; ?>
                >
                  <?= htmlspecialchars($route_option['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="hint">Stops will be filtered between the origin and destination stop IDs of this route.</div>
        </div>

        <div class="form-group">
          <div class="select-wrapper">
            <span class="pinned-label">Stop</span>
            <i class="fas fa-map-pin select-icon" aria-hidden="true"></i>
            <select id="stop_id" name="stop_id" required aria-label="Stop" disabled>
              <option value="">-- Select Stop --</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <div class="input-wrapper">
            <input
              type="number"
              id="stop_order"
              name="stop_order"
              min="1"
              placeholder=" "
              required
              value="<?php echo isset($_POST['stop_order']) ? htmlspecialchars($_POST['stop_order']) : ''; ?>"
            />
            <i class="fas fa-list-ol" aria-hidden="true"></i>
            <label for="stop_order">Stop Order</label>
          </div>
          <div class="hint">Suggested next order is auto-filled when you select a route.</div>
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
          <div class="input-wrapper">
            <input
              type="number"
              id="travel_time"
              name="travel_time"
              min="0"
              placeholder=" "
              required
              value="<?php echo isset($_POST['travel_time']) ? htmlspecialchars($_POST['travel_time']) : '0'; ?>"
            />
            <i class="fas fa-stopwatch" aria-hidden="true"></i>
            <label for="travel_time">Travel Time (minutes)</label>
          </div>
        </div>
      </div>

      <div class="button-group">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-plus" aria-hidden="true"></i>
          Insert
        </button>
        <a href="view_route_stops.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left" aria-hidden="true"></i>
          Back
        </a>
      </div>
    </form>
  </div>

  <script>
    // Data from PHP
    const routes = <?php echo json_encode($routes); ?>;
    const allAvailableStops = <?php echo json_encode($allAvailableStops); ?>;
    const existingRouteStops = <?php echo json_encode($existingRouteStops); ?>;

    // Helpers for floating labels on number inputs
    function updateFilledState(el) {
      const wrapper = el.closest('.input-wrapper');
      if (!wrapper) return;
      const hasValue = el.value && el.value.toString().trim() !== '';
      wrapper.classList.toggle('filled', hasValue);
    }

    window.addEventListener('DOMContentLoaded', () => {
      const routeSelect = document.getElementById('route_id');
      const stopSelect = document.getElementById('stop_id');
      const stopOrderInput = document.getElementById('stop_order');

      // Floating label interactions
      document.querySelectorAll('.input-wrapper input').forEach((el) => {
        updateFilledState(el);
        el.addEventListener('input', () => updateFilledState(el));
        el.addEventListener('change', () => updateFilledState(el));
        el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
        el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
      });

      function resetStopOptions() {
        stopSelect.innerHTML = '<option value="">-- Select Stop --</option>';
        stopSelect.disabled = true;
      }

      // Initialize the stop dropdown on page load
      resetStopOptions();

      routeSelect.addEventListener('change', () => {
        resetStopOptions(); // Reset stops for a new route selection
        const selectedRouteId = routeSelect.value;
        if (!selectedRouteId) return;

        const selectedRoute = routes.find(r => String(r.id) === String(selectedRouteId));
        if (!selectedRoute) return;

        const originStopId = parseInt(selectedRoute.origin_stop_id, 10);
        const destinationStopId = parseInt(selectedRoute.destination_stop_id, 10);

        // Determine range of stop IDs for this route
        const minStopId = Math.min(originStopId, destinationStopId);
        const maxStopId = Math.max(originStopId, destinationStopId);

        // Filter allAvailableStops to include only stops within the route's ID range
        const stopsForRoutePath = allAvailableStops
          .filter(stop => {
            const stopId = parseInt(stop.id, 10);
            return stopId >= minStopId && stopId <= maxStopId;
          })
          .sort((a, b) => parseInt(a.id, 10) - parseInt(b.id, 10));

        // Populate the stop dropdown
        stopsForRoutePath.forEach((stop) => {
          const option = document.createElement('option');
          option.value = stop.id;
          option.textContent = stop.name;
          stopSelect.appendChild(option);
        });
        stopSelect.disabled = false;

        // Suggest next stop order
        const stopsAlreadyOnRoute = existingRouteStops.filter(s => String(s.route_id) === String(selectedRouteId));
        if (stopsAlreadyOnRoute.length > 0) {
          const maxStopOrder = Math.max(...stopsAlreadyOnRoute.map(s => parseInt(s.stop_order, 10)));
          stopOrderInput.value = (isFinite(maxStopOrder) ? maxStopOrder + 1 : 1);
        } else {
          stopOrderInput.value = 1;
        }
        updateFilledState(stopOrderInput);

        // If user had picked a stop previously (after failed POST), try to restore it
        <?php if (isset($_POST['stop_id']) && !empty($_POST['stop_id'])): ?>
          const prevStopId = "<?php echo htmlspecialchars($_POST['stop_id']); ?>";
          const prevOption = Array.from(stopSelect.options).find(o => String(o.value) === String(prevStopId));
          if (prevOption) {
            stopSelect.value = prevStopId;
          }
        <?php endif; ?>
      });

      // Re-fill form on POST failure (if route was selected)
      <?php if (isset($_POST['route_id']) && !empty($_POST['route_id'])): ?>
        routeSelect.value = "<?php echo htmlspecialchars($_POST['route_id']); ?>";
        if (routeSelect.value === "<?php echo htmlspecialchars($_POST['route_id']); ?>") {
          routeSelect.dispatchEvent(new Event('change'));
        }
      <?php endif; ?>
    });
  </script>

</body>
</html>