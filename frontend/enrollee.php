<?php
session_start();
include 'connections.php';

// Fetch enrolled vs not enrolled students
$enrolled = $conn->query("SELECT COUNT(*) AS total FROM users WHERE status='Enrolled'")->fetch_assoc()['total'];
$not_enrolled = $conn->query("SELECT COUNT(*) AS total FROM users WHERE status='Not Enrolled'")->fetch_assoc()['total'];
$total_students = $enrolled + $not_enrolled;

// Percentages
$enrolled_percent = $total_students > 0 ? round(($enrolled / $total_students) * 100, 2) : 0;
$not_enrolled_percent = $total_students > 0 ? round(($not_enrolled / $total_students) * 100, 2) : 0;

// Fetch enrolled students
$students_enrolled = $conn->query("
    SELECT users.id, users.email, users.status, 
           user_info.firstname, user_info.middlename, user_info.lastname,
           user_info.program, user_info.mobile, user_info.nationality
    FROM users
    LEFT JOIN user_info ON users.id = user_info.user_id
    WHERE users.status = 'Enrolled'
");

// Fetch not enrolled students
$students_not = $conn->query("
    SELECT users.id, users.email, users.status, 
           user_info.firstname, user_info.middlename, user_info.lastname,
           user_info.program, user_info.mobile, user_info.nationality
    FROM users
    LEFT JOIN user_info ON users.id = user_info.user_id
    WHERE users.status = 'Not Enrolled'
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Enrollee Statistics</title>
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg bg-navy px-3">
  <a class="navbar-brand fw-bold text-golden" href="index.php">National University - Lipa</a>
  <div class="collapse navbar-collapse justify-content-end">
    <ul class="navbar-nav align-items-center">
      <li class="nav-item"><a class="nav-link text-white fw-bold" href="index.php">Home</a></li>
      <li class="nav-item"><a class="nav-link text-golden fw-bold" href="enrollee_stats.php">Dashboard</a></li>
      <li class="nav-item"><a class="nav-link text-white fw-bold" href="admin.php">Admin Panel</a></li>
      <li class="nav-item dropdown ms-3">
        <a href="#" class="nav-link dropdown-toggle text-white fw-bold" data-bs-toggle="dropdown">
          <?= isset($_SESSION['user']) ? $_SESSION['user']['firstname'] : "User"; ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <?php if (isset($_SESSION['user'])): ?>
            <li><a class="dropdown-item">Email: <?= $_SESSION['user']['email']; ?></a></li>
            <li><a class="dropdown-item">Program: <?= $_SESSION['user']['program'] ?? ''; ?></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
          <?php else: ?>
            <li><a class="dropdown-item" href="login.php">Login</a></li>
          <?php endif; ?>
        </ul>
      </li>
    </ul>
  </div>
</nav>

<!-- Main Section -->
<section class="hero">
  <div class="container mt-5">

    <!-- Total Students -->
    <div class="row mb-4">
      <div class="col-md-4 offset-md-4">
        <div class="card text-center shadow-lg border-0 bg-navy text-golden">
          <div class="card-body">
            <h5 class="fw-bold">Total Students</h5>
            <h2 class="fw-bold"><?= $total_students ?></h2>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      
      <!-- Pie Chart -->
      <div class="col-md-4 d-flex justify-content-center align-items-center">
        <div class="card shadow-lg p-3 w-100">
          <h6 class="text-center text-navy mb-3">Enrolled vs Not Enrolled</h6>
          <div class="chart-container">
            <canvas id="enrollChart"></canvas>
          </div>
        </div>
      </div>

      <!-- Right Side -->
      <div class="col-md-8">
        
        <!-- Percentage Bars -->
        <div class="card shadow-lg p-3 mb-3">
          <h6 class="fw-bold text-navy">Most Likely to Enroll / Not Enroll</h6>
          <div class="progress mb-2">
            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $enrolled_percent ?>%">
              Enrolled <?= $enrolled_percent ?>%
            </div>
          </div>
          <div class="progress">
            <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $not_enrolled_percent ?>%">
              Not Enrolled <?= $not_enrolled_percent ?>%
            </div>
          </div>
        </div>

        <!-- Tabs for Student Details -->
        <div class="card shadow-lg p-3">
          <h6 class="fw-bold text-navy mb-3">Student Details</h6>
          
          <ul class="nav nav-tabs" id="studentTabs" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active" id="enrolled-tab" data-bs-toggle="tab" data-bs-target="#enrolled" type="button" role="tab">Enrolled</button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link" id="not-tab" data-bs-toggle="tab" data-bs-target="#not" type="button" role="tab">Not Enrolled</button>
            </li>
          </ul>
          
          <div class="tab-content mt-3">
            
            <!-- Enrolled Tab -->
            <div class="tab-pane fade show active" id="enrolled" role="tabpanel">
              <div class="table-responsive" style="max-height:300px; overflow-y:auto;">
                <table class="table table-bordered table-sm">
                  <thead class="table-dark">
                    <tr>
                      <th>ID</th><th>Name</th><th>Email</th><th>Program</th><th>Mobile</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while ($row = $students_enrolled->fetch_assoc()): ?>
                      <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars(trim($row['firstname']." ".$row['middlename']." ".$row['lastname'])) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['program']) ?></td>
                        <td><?= htmlspecialchars($row['mobile']) ?></td>
                      </tr>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>
            </div>
            
            <!-- Not Enrolled Tab -->
            <div class="tab-pane fade" id="not" role="tabpanel">
              <div class="table-responsive" style="max-height:300px; overflow-y:auto;">
                <table class="table table-bordered table-sm">
                  <thead class="table-dark">
                    <tr>
                      <th>ID</th><th>Name</th><th>Email</th><th>Program</th><th>Mobile</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while ($row = $students_not->fetch_assoc()): ?>
                      <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars(trim($row['firstname']." ".$row['middlename']." ".$row['lastname'])) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['program']) ?></td>
                        <td><?= htmlspecialchars($row['mobile']) ?></td>
                      </tr>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>
            </div>
            
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- Chart Script -->
<script>
const ctx = document.getElementById('enrollChart').getContext('2d');
new Chart(ctx, {
  type: 'pie',
  data: {
    labels: ['Enrolled', 'Not Enrolled'],
    datasets: [{
      data: [<?= $enrolled ?>, <?= $not_enrolled ?>],
      backgroundColor: ['#001f3f', '#FFD700'],
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'bottom' } }
  }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
