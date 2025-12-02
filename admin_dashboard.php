<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hotel_appointment_system";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['book_appointment'])) {
        // Book new appointment
        $user_name = $_POST['user_name'];
        $user_email = $_POST['user_email'];
        $booking_date = $_POST['booking_date'];
        $start_time = $_POST['start_time'];
        $duration = $_POST['duration'];
        $room_type = $_POST['room_type'];
        
        // Calculate end time
        $end_time = date('H:i', strtotime("+$duration hours", strtotime($start_time)));
        
        // Insert into database
        $sql = "INSERT INTO appointments (user_name, user_email, booking_date, start_time, end_time, duration, room_type, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssis", $user_name, $user_email, $booking_date, $start_time, $end_time, $duration, $room_type);
        
        if ($stmt->execute()) {
            $success_message = "Appointment booked successfully!";
        } else {
            $error_message = "Error booking appointment: " . $conn->error;
        }
    }
    
    if (isset($_POST['delete_appointment'])) {
        // Delete appointment
        $appointment_id = $_POST['appointment_id'];
        
        $sql = "DELETE FROM appointments WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $appointment_id);
        
        if ($stmt->execute()) {
            $success_message = "Appointment deleted successfully!";
        } else {
            $error_message = "Error deleting appointment: " . $conn->error;
        }
    }
}

// Fetch appointments from database
$sql = "SELECT * FROM appointments ORDER BY booking_date, start_time";
$result = $conn->query($sql);

// Calculate stats
$total_bookings = $result->num_rows;
$pending_payments = 0;
$completed = 0;
$canceled = 0;

// Reset pointer to beginning for later use
$result->data_seek(0);

// Count statuses
while ($row = $result->fetch_assoc()) {
    switch ($row['status']) {
        case 'confirmed':
            $completed++;
            break;
        case 'pending':
            $pending_payments++;
            break;
        case 'canceled':
            $canceled++;
            break;
    }
}

// Reset pointer again for display
$result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">

<style>
/* All CSS styles from the original code remain the same */
*{margin:0;padding:0;box-sizing:border-box;font-family:"Poppins",sans-serif;}

:root{
  --bg:#f4f6f8;
  --card:#ffffff;
  --text:#1f2937;
  --accent:#3b82f6;
  --sidebar:#111827;
  --sidebar-text:#d1d5db;
  --hover:#e0f2fe;
}

body.dark{
  --bg:#0f172a;
  --card:#1e293b;
  --text:#e2e8f0;
  --accent:#38bdf8;
  --sidebar:#020617;
  --sidebar-text:#94a3b8;
  --hover:#1e293b;
}

body{
  background:var(--bg);
  color:var(--text);
  transition:0.3s;
  overflow-x:hidden;
}

/* Header */
header{
  background:var(--sidebar);
  padding:1rem 1.5rem;
  display:flex;
  justify-content:space-between;
  align-items:center;
  color:white;
  position:fixed;
  width:100%;
  top:0;
  z-index:300;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1.5rem;
}

header h2{
  font-size: 1.5rem;
  font-weight: 600;
}

.admin-profile {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  transition: background 0.3s;
  cursor: pointer;
  position: relative;
}

.admin-profile:hover {
  background: rgba(255,255,255,0.1);
}

.admin-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, #667eea, #764ba2);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  color: white;
  font-size: 1.1rem;
}

.admin-info {
  display: flex;
  flex-direction: column;
}

.admin-name {
  font-weight: 600;
  font-size: 0.95rem;
}

.admin-role {
  font-size: 0.8rem;
  opacity: 0.8;
}

.profile-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  background: var(--card);
  color: var(--text);
  width: 200px;
  border-radius: 8px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
  padding: 0.5rem 0;
  display: none;
  z-index: 350;
}

.profile-dropdown.active {
  display: block;
  animation: fadeIn 0.3s;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}

.profile-dropdown a {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  text-decoration: none;
  color: var(--text);
  transition: background 0.3s;
  font-size: 0.9rem;
}

.profile-dropdown a:hover {
  background: var(--hover);
}

.profile-dropdown a i {
  font-size: 1.1rem;
  width: 20px;
  text-align: center;
}

.profile-dropdown hr {
  border: none;
  border-top: 1px solid #e5e7eb;
  margin: 0.5rem 0;
}

.btn-group{
  display:flex;
  align-items:center;
  gap:1rem;
}
.menu-btn,
.dark-toggle{
  font-size:1.5rem;
  cursor:pointer;
  background:none;
  border:none;
  color:white;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 6px;
  transition: background 0.3s;
}
.menu-btn:hover,
.dark-toggle:hover{
  background: rgba(255,255,255,0.1);
}

/* Sidebar */
.sidebar{
  position:fixed;
  top:0;
  left:-260px;
  width:260px;
  height:100vh;
  background:var(--sidebar);
  padding-top:5rem;
  transition:left 0.4s ease;
  flex-direction:column;
  z-index:200;
  overflow-y:auto;
  display:flex;
  box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}
.sidebar.active{left:0;}
.sidebar a, .submenu-btn{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:1rem 2rem;
  text-decoration:none;
  color:var(--sidebar-text);
  font-size:1rem;
  cursor:pointer;
  background:none;
  border:none;
  transition:0.3s;
  width: 100%;
  text-align: left;
}
.sidebar a:hover, .submenu-btn:hover{background:#1f2937;color:white;}

/* Submenu */
.submenu{
  max-height:0;
  overflow:hidden;
  flex-direction:column;
  background:#1b253b;
  transition:max-height 0.3s ease;
}
.submenu a{padding-left:3rem;font-size:0.95rem;}
.submenu-btn i{transition: transform 0.3s ease;}
.submenu-btn.active i{transform: rotate(180deg);}

/* Overlay for mobile */
.overlay{
  position:fixed;
  top:0;
  left:0;
  width:100%;
  height:100%;
  background:rgba(0,0,0,0.5);
  opacity:0;
  visibility:hidden;
  transition:opacity 0.3s ease;
  z-index:150;
}
.overlay.active{
  opacity:1;
  visibility:visible;
}

/* Main content */
.main{
  padding:6rem 1.5rem 2rem;
  margin-left:0;
  transition:margin-left 0.4s ease, transform 0.4s ease;
}

/* Shift main on desktop when sidebar opens */
@media(min-width:901px){
  .sidebar.active ~ .main{
    margin-left:260px;
    transform:translateX(0);
  }
}

/* Cards & stats */
.profile-card, .stat-box{
  background:var(--card);
  border-radius:10px;
  padding:1.5rem;
  box-shadow:0 3px 10px rgba(0,0,0,0.1);
  opacity:0; transform:translateY(20px);
  transition:0.6s ease-out;
}
.profile-card.visible, .stat-box.visible, tbody tr.visible{
  opacity:1; transform:translateY(0);
}

.profile-card h2 {
  margin-bottom: 0.5rem;
  color: var(--accent);
}

.stats{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(170px,1fr));
  gap:1rem;
  margin-bottom:1.5rem;
}
.stat-box h3{font-size:2rem;color:var(--accent);}
.stat-box p {
  color: var(--text);
  opacity: 0.8;
}

.search-filter{
  display:flex;
  gap:1rem;
  margin-bottom:1rem;
  flex-wrap:wrap;
  opacity:0; transform:translateY(20px);
  transition:0.6s ease-out;
}
.search-filter.visible {
  opacity: 1;
  transform: translateY(0);
}

/* Search Box with Button */
.search-box {
  position: relative;
  width: 100%;
  max-width: 250px;
}

.search-box input {
  width: 100%;
  padding: 0.7rem 3rem 0.7rem 1rem;
  border-radius: 8px;
  border: 1px solid #ccc;
  background: var(--card);
  color: var(--text);
  font-size: 0.9rem;
  transition: all 0.3s;
}

.search-box input:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.search-button {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  background: var(--accent);
  border: none;
  border-radius: 6px;
  color: white;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s;
  font-size: 1rem;
}

.search-button:hover {
  background: #2563eb;
  transform: translateY(-50%) scale(1.05);
}

.search-button:active {
  transform: translateY(-50%) scale(0.95);
}

.search-filter select{
  width:100%;
  max-width:200px;
  padding:0.7rem;
  border-radius:8px;
  border:1px solid #ccc;
  background: var(--card);
  color: var(--text);
}

/* Table */
.table-responsive{
  overflow-x:auto;
  -webkit-overflow-scrolling:touch;
  border-radius: 10px;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
.table-responsive table{
  width:100%;
  min-width:700px;
  background:var(--card);
  border-collapse:collapse;
  margin-top:1rem;
  border-radius:10px;
  overflow:hidden;
}
th,td{padding:1rem;border-bottom:1px solid #e5e7eb; text-align: left;}
th{background:var(--sidebar); color: white;}
tbody tr{cursor:pointer; opacity:0; transform:translateY(20px); transition:0.6s ease-out, background 0.3s;}
tbody tr:hover{background:var(--hover);}

/* Time Duration Display */
.time-duration {
  display: flex;
  flex-direction: column;
}

.time-main {
  font-weight: 500;
}

.time-length {
  font-size: 0.85rem;
  color: #6b7280;
  margin-top: 3px;
}

/* Buttons */
.btn-delete,.btn-book{
  border:none;
  padding:0.5rem 1rem;
  border-radius:6px;
  cursor:pointer;
  margin-right:0.3rem;
  transition:0.3s;
  font-weight: 500;
}
.btn-delete{background:#ef4444;color:white;}
.btn-delete:hover{background:#dc2626; transform: translateY(-2px);}
.btn-book{background:var(--accent);color:white;}
.btn-book:hover{background:#2563eb; transform: translateY(-2px);}

.status{padding:0.3rem 0.6rem;border-radius:6px;color:white;font-size:0.85rem;font-weight:600; display: inline-block;}
.status.confirmed{background:#10b981;}
.status.pending{background:#f59e0b;}
.status.canceled{background:#ef4444;}

.room-type {
  padding: 0.3rem 0.6rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  display: inline-block;
}

.room-type.single { background: #dbeafe; color: #1e40af; }
.room-type.double { background: #f3e8ff; color: #7c3aed; }
.room-type.suite { background: #fef3c7; color: #d97706; }
.room-type.deluxe { background: #dcfce7; color: #166534; }

/* Room type icons */
.room-icon {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

/* Modals */
.modal{
  display:none;
  position:fixed;
  top:0;left:0;
  width:100%;height:100%;
  background:rgba(0,0,0,0.5);
  justify-content:center;
  align-items:center;
  z-index:1000;
}
.modal-content{
  background:var(--card);
  padding:2rem;
  border-radius:10px;
  width:90%;
  max-width:500px;
  position:relative;
  box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}
.close-btn{
  position:absolute; 
  top:10px; 
  right:10px; 
  background:none; 
  border:none; 
  font-size:1.5rem; 
  cursor:pointer;
  color: var(--text);
  width: 30px;
  height: 30px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: background 0.3s;
}
.close-btn:hover {
  background: rgba(0,0,0,0.1);
}

.modal-content h3 {
  margin-bottom: 1rem;
  color: var(--accent);
}

.modal-content p {
  margin-bottom: 1.5rem;
}

.modal-content label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
}

.modal-content input, .modal-content select, .modal-content textarea {
  width: 100%;
  padding: 0.7rem;
  margin-bottom: 1rem;
  border-radius: 6px;
  border: 1px solid #ccc;
  background: var(--card);
  color: var(--text);
}

.modal-buttons {
  display: flex;
  gap: 10px;
  margin-top: 1.5rem;
}

.modal-buttons button {
  flex: 1;
}

/* Room details view */
.room-details {
  display: none;
  background: var(--card);
  border-radius: 10px;
  padding: 1.5rem;
  margin-top: 1rem;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.room-details.active {
  display: block;
  animation: fadeIn 0.3s;
}

.room-details-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid #e5e7eb;
}

.room-details-content {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.room-feature {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.room-feature i {
  color: var(--accent);
}

/* Alert messages */
.alert {
  padding: 1rem;
  margin-bottom: 1rem;
  border-radius: 8px;
  font-weight: 500;
}

.alert-success {
  background-color: #d1fae5;
  color: #065f46;
  border: 1px solid #a7f3d0;
}

.alert-error {
  background-color: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

/* Mobile responsive */
@media(max-width:900px){
  .menu-btn{display:block;}
  .main{padding-top:6rem;}
  .sidebar.active ~ .main {
    margin-left: 0;
  }
  .admin-info {
    display: none;
  }
}
@media(max-width:600px){
  table{font-size:0.85rem;}
  th,td{padding:0.8rem;}
  .search-filter{flex-direction:column;align-items:flex-start;}
  .search-filter .search-box,
  .search-filter select {
    max-width: 100%;
  }
  .stats {
    grid-template-columns: 1fr 1fr;
  }
  .header-right {
    gap: 0.75rem;
  }
  .room-details-content {
    grid-template-columns: 1fr;
  }
  .time-length {
    font-size: 0.75rem;
  }
}
</style>
</head>
<body>

<header>
  <div class="header-left">
    <div class="btn-group">
      <button class="menu-btn" onclick="toggleSidebar()" title="Toggle Menu"><i class="ri-menu-line"></i></button>
      <button class="dark-toggle" onclick="toggleDark()"><i class="ri-moon-line"></i></button>
    </div>
    <h2>Admin Dashboard</h2>
  </div>
  
  <div class="header-right">
    <div class="admin-profile" onclick="toggleProfileDropdown()">
      <div class="admin-avatar">JD</div>
      <div class="admin-info">
        <div class="admin-name">John Doe</div>
        <div class="admin-role">Administrator</div>
      </div>
      <i class="ri-arrow-down-s-line"></i>
      
      <div class="profile-dropdown" id="profileDropdown">
        <a href="#"><i class="ri-user-line"></i> My Profile</a>
        <a href="#"><i class="ri-notification-3-line"></i> Notifications</a>
        <hr>
        <a href="#" onclick="openModal('logoutModal')"><i class="ri-logout-box-line"></i> Logout</a>
      </div>
    </div>
  </div>
</header>

<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<div class="sidebar" id="sidebar">
  <a href="admin_dashboard.php"><i class="ri-dashboard-line"></i> Dashboard</a>
  <button class="submenu-btn"><i class="ri-calendar-check-line"></i> Appointments <i class="ri-arrow-down-s-line"></i></button>
  <div class="submenu">
    <a href="View_Appointment.php"><i class="ri-eye-line"></i> View Appointments</a>
    <a href="Cancel_Delete_Bookings.php"><i class="ri-close-circle-line"></i> Cancel/Delete Bookings</a>
    <a href="Book_In_Out_slots.php"><i class="ri-time-line"></i> Book In/Out Slots</a>
  </div>
  <button class="submenu-btn"><i class="ri-notification-3-line"></i> Notifications <i class="ri-arrow-down-s-line"></i></button>
  <div class="submenu">
    <a href="email.php"><i class="ri-mail-line"></i> Email Notifications</a>
    <a href="cancel_reschedule.php"><i class="ri-refresh-line"></i> Cancel/Reschedule</a>
  </div>
  <a href="analytics.php"><i class="ri-bar-chart-line"></i> Analytics</a>
  <a href="users.php"><i class="ri-user-line"></i> User Management</a>
</div>

<div class="main" id="mainContent">
  <?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
  <?php endif; ?>
  
  <?php if (isset($error_message)): ?>
    <div class="alert alert-error"><?php echo $error_message; ?></div>
  <?php endif; ?>

  <div class="profile-card scroll-item">
    <h2>Welcome, Admin</h2>
    <p>Email: admin@example.com</p>
    <p>Role: System Administrator</p>
  </div>

  <div class="stats">
    <div class="stat-box scroll-item"><h3><?php echo $total_bookings; ?></h3><p>Total Bookings</p></div>
    <div class="stat-box scroll-item"><h3><?php echo $pending_payments; ?></h3><p>Pending Payments</p></div>
    <div class="stat-box scroll-item"><h3><?php echo $completed; ?></h3><p>Completed</p></div>
    <div class="stat-box scroll-item"><h3><?php echo $canceled; ?></h3><p>Canceled</p></div>
  </div>

  <div class="search-filter scroll-item">
    <div class="search-box">
      <input type="text" placeholder="Search user..." id="searchInput">
      <button type="button" class="search-button" id="searchButton" title="Search">
        <i class="ri-search-line"></i>
      </button>
    </div>
    <select id="dateFilter">
      <option>All Dates</option>
      <option>Today</option>
      <option>Tomorrow</option>
      <option>This Week</option>
    </select>
    <select id="statusFilter">
      <option>All Status</option>
      <option>Confirmed</option>
      <option>Pending</option>
      <option>Canceled</option>
    </select>
    <select id="roomTypeFilter">
      <option>All Room Types</option>
      <option>Single Room</option>
      <option>Double Room</option>
      <option>Suite</option>
      <option>Deluxe Suite</option>
    </select>
  </div>

  <div class="table-responsive scroll-item">
    <table>
      <thead>
        <tr>
          <th>User</th><th>Date</th><th>Time Duration</th><th>Room Type</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody id="appointmentsTable">
        <?php if ($result->num_rows > 0): ?>
          <?php while($row = $result->fetch_assoc()): ?>
            <tr onclick="toggleRoomDetails(<?php echo $row['id']; ?>)">
              <td><?php echo htmlspecialchars($row['user_name']); ?></td>
              <td><?php echo date('M j, Y', strtotime($row['booking_date'])); ?></td>
              <td>
                <div class="time-duration">
                  <div class="time-main"><?php echo date('H:i', strtotime($row['start_time'])); ?> - <?php echo date('H:i', strtotime($row['end_time'])); ?></div>
                  <div class="time-length">
                    <i class="ri-time-line"></i> 
                    <?php echo $row['duration']; ?> hours
                  </div>
                </div>
              </td>
              <td>
                <?php 
                  $room_type_class = strtolower(str_replace(' ', '-', $row['room_type']));
                ?>
                <span class="room-type <?php echo $room_type_class; ?>">
                  <span class="room-icon">
                    <?php if ($row['room_type'] == 'Single Room'): ?>
                      <i class="ri-user-line"></i> Single Room
                    <?php elseif ($row['room_type'] == 'Double Room'): ?>
                      <i class="ri-user-shared-line"></i> Double Room
                    <?php elseif ($row['room_type'] == 'Suite'): ?>
                      <i class="ri-hotel-bed-line"></i> Suite
                    <?php else: ?>
                      <i class="ri-star-line"></i> Deluxe Suite
                    <?php endif; ?>
                  </span>
                </span>
              </td>
              <td><span class="status <?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
              <td>
                <button class="btn-book" onclick="event.stopPropagation(); openModal('bookModal')">Book</button>
                <button class="btn-delete" onclick="event.stopPropagation(); deleteAppointment(<?php echo $row['id']; ?>)">Delete</button>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" style="text-align: center;">No appointments found</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Room Details Sections -->
  <div class="room-details" id="roomDetails1">
    <div class="room-details-header">
      <h3>Single Room Details</h3>
      <button class="close-btn" onclick="closeRoomDetails(1)">&times;</button>
    </div>
    <div class="room-details-content">
      <div>
        <h4>Room Information</h4>
        <div class="room-feature"><i class="ri-user-line"></i> <span>Capacity: 1 person</span></div>
        <div class="room-feature"><i class="ri-ruler-line"></i> <span>Size: 25 m²</span></div>
        <div class="room-feature"><i class="ri-bed-line"></i> <span>Bed: Single bed</span></div>
        <div class="room-feature"><i class="ri-wifi-line"></i> <span>Free WiFi</span></div>
      </div>
      <div>
        <h4>Amenities</h4>
        <div class="room-feature"><i class="ri-tv-line"></i> <span>Flat-screen TV</span></div>
        <div class="room-feature"><i class="ri-cup-line"></i> <span>Tea/Coffee maker</span></div>
        <div class="room-feature"><i class="ri-snowy-line"></i> <span>Air conditioning</span></div>
        <div class="room-feature"><i class="ri-shield-keyhole-line"></i> <span>Safe</span></div>
      </div>
    </div>
  </div>

  <div class="room-details" id="roomDetails2">
    <div class="room-details-header">
      <h3>Double Room Details</h3>
      <button class="close-btn" onclick="closeRoomDetails(2)">&times;</button>
    </div>
    <div class="room-details-content">
      <div>
        <h4>Room Information</h4>
        <div class="room-feature"><i class="ri-user-shared-line"></i> <span>Capacity: 2 people</span></div>
        <div class="room-feature"><i class="ri-ruler-line"></i> <span>Size: 35 m²</span></div>
        <div class="room-feature"><i class="ri-bed-line"></i> <span>Bed: Double bed</span></div>
        <div class="room-feature"><i class="ri-wifi-line"></i> <span>Free WiFi</span></div>
      </div>
      <div>
        <h4>Amenities</h4>
        <div class="room-feature"><i class="ri-tv-line"></i> <span>Flat-screen TV</span></div>
        <div class="room-feature"><i class="ri-cup-line"></i> <span>Tea/Coffee maker</span></div>
        <div class="room-feature"><i class="ri-snowy-line"></i> <span>Air conditioning</span></div>
        <div class="room-feature"><i class="ri-bath-line"></i> <span>Private bathroom</span></div>
      </div>
    </div>
  </div>

  <div class="room-details" id="roomDetails3">
    <div class="room-details-header">
      <h3>Suite Details</h3>
      <button class="close-btn" onclick="closeRoomDetails(3)">&times;</button>
    </div>
    <div class="room-details-content">
      <div>
        <h4>Room Information</h4>
        <div class="room-feature"><i class="ri-user-shared-line"></i> <span>Capacity: 2-3 people</span></div>
        <div class="room-feature"><i class="ri-ruler-line"></i> <span>Size: 50 m²</span></div>
        <div class="room-feature"><i class="ri-bed-line"></i> <span>Bed: King bed + Sofa bed</span></div>
        <div class="room-feature"><i class="ri-wifi-line"></i> <span>Free WiFi</span></div>
      </div>
      <div>
        <h4>Amenities</h4>
        <div class="room-feature"><i class="ri-tv-line"></i> <span>Smart TV</span></div>
        <div class="room-feature"><i class="ri-cup-line"></i> <span>Mini bar</span></div>
        <div class="room-feature"><i class="ri-snowy-line"></i> <span>Air conditioning</span></div>
        <div class="room-feature"><i class="ri-sofa-line"></i> <span>Living area</span></div>
      </div>
    </div>
  </div>

  <div class="room-details" id="roomDetails4">
    <div class="room-details-header">
      <h3>Deluxe Suite Details</h3>
      <button class="close-btn" onclick="closeRoomDetails(4)">&times;</button>
    </div>
    <div class="room-details-content">
      <div>
        <h4>Room Information</h4>
        <div class="room-feature"><i class="ri-group-line"></i> <span>Capacity: 2-4 people</span></div>
        <div class="room-feature"><i class="ri-ruler-line"></i> <span>Size: 75 m²</span></div>
        <div class="room-feature"><i class="ri-bed-line"></i> <span>Bed: King bed + Extra beds</span></div>
        <div class="room-feature"><i class="ri-wifi-line"></i> <span>Free WiFi</span></div>
      </div>
      <div>
        <h4>Amenities</h4>
        <div class="room-feature"><i class="ri-tv-line"></i> <span>Smart TV & Sound system</span></div>
        <div class="room-feature"><i class="ri-cup-line"></i> <span>Premium mini bar</span></div>
        <div class="room-feature"><i class="ri-snowy-line"></i> <span>Air conditioning</span></div>
        <div class="room-feature"><i class="ri-restaurant-line"></i> <span>Dining area</span></div>
      </div>
    </div>
  </div>
</div>

<!-- Modals -->
<div id="deleteModal" class="modal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeModal('deleteModal')">&times;</button>
    <h3>Delete Appointment</h3>
    <p>Are you sure you want to delete this appointment?</p>
    <form method="POST" id="deleteForm">
      <input type="hidden" name="appointment_id" id="deleteAppointmentId">
      <div class="modal-buttons">
        <button type="submit" name="delete_appointment" class="btn-delete">Yes, Delete</button>
        <button type="button" class="btn-book" onclick="closeModal('deleteModal')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div id="bookModal" class="modal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeModal('bookModal')">&times;</button>
    <h3>Book New Appointment</h3>
    <form method="POST" id="bookingForm">
      <label>User Name:</label>
      <input type="text" name="user_name" id="userName" required>
      
      <label>Email:</label>
      <input type="email" name="user_email" id="userEmail" required>
      
      <label>Date:</label>
      <input type="date" name="booking_date" id="bookingDate" required>
      
      <label>Start Time:</label>
      <input type="time" name="start_time" id="startTime" required>
      
      <label>Duration:</label>
      <select name="duration" id="duration" required>
        <option value="1">1 hour</option>
        <option value="2">2 hours</option>
        <option value="3">3 hours</option>
        <option value="4">4 hours</option>
        <option value="6">6 hours</option>
        <option value="8">8 hours</option>
      </select>
      
      <label>End Time:</label>
      <input type="time" name="end_time" id="endTime" readonly>
      
      <label>Room Type:</label>
      <select name="room_type" id="roomType" required>
        <option value="Single Room">Single Room</option>
        <option value="Double Room">Double Room</option>
        <option value="Suite">Suite</option>
        <option value="Deluxe Suite">Deluxe Suite</option>
      </select>
      
      <div class="modal-buttons">
        <button type="submit" name="book_appointment" class="btn-book">Book Appointment</button>
        <button type="button" class="btn-delete" onclick="closeModal('bookModal')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div id="logoutModal" class="modal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeModal('logoutModal')">&times;</button>
    <h3>Logout</h3>
    <p>Are you sure you want to logout?</p>
    <div class="modal-buttons">
      <button class="btn-delete" onclick="logout(); closeModal('logoutModal')">Yes, Logout</button>
      <button class="btn-book" onclick="closeModal('logoutModal')">Cancel</button>
    </div>
  </div>
</div>

<script>
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');
const mainContent = document.getElementById('mainContent');

// Toggle sidebar
function toggleSidebar() {
  sidebar.classList.toggle('active');
  overlay.classList.toggle('active');
}

// Close sidebar on overlay click
function closeSidebar(){
  sidebar.classList.remove('active');
  overlay.classList.remove('active');
}

// Toggle profile dropdown
function toggleProfileDropdown() {
  const dropdown = document.getElementById('profileDropdown');
  dropdown.classList.toggle('active');
}

// Close profile dropdown when clicking elsewhere
document.addEventListener('click', function(e) {
  if (!e.target.closest('.admin-profile')) {
    document.getElementById('profileDropdown').classList.remove('active');
  }
});

// Dark mode
function toggleDark() {
  document.body.classList.toggle('dark');
  const darkToggle = document.querySelector('.dark-toggle');
  const icon = darkToggle.querySelector('i');
  
  if(document.body.classList.contains('dark')) {
    icon.className = 'ri-sun-line';
    darkToggle.title = 'Switch to Light Mode';
    localStorage.setItem('darkMode', 'enabled');
  } else {
    icon.className = 'ri-moon-line';
    darkToggle.title = 'Switch to Dark Mode';
    localStorage.setItem('darkMode', 'disabled');
  }
}

// Submenu toggle
document.querySelectorAll('.submenu-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    const submenu = btn.nextElementSibling;
    btn.classList.toggle('active');
    if(submenu.style.maxHeight){
      submenu.style.maxHeight = null;
    } else {
      submenu.style.maxHeight = submenu.scrollHeight + "px";
    }
  });
});

// Room details toggle
function toggleRoomDetails(roomId) {
  // Close all room details first
  document.querySelectorAll('.room-details').forEach(detail => {
    detail.classList.remove('active');
  });
  
  // Open the selected room details
  const roomDetails = document.getElementById(`roomDetails${roomId}`);
  if (roomDetails) {
    roomDetails.classList.add('active');
    
    // Scroll to the room details
    roomDetails.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
}

function closeRoomDetails(roomId) {
  const roomDetails = document.getElementById(`roomDetails${roomId}`);
  if (roomDetails) {
    roomDetails.classList.remove('active');
  }
}

// Modals
function openModal(id){
  document.getElementById(id).style.display='flex';
}
function closeModal(id){
  document.getElementById(id).style.display='none';
}

// Close modal when clicking outside
window.addEventListener('click', function(e) {
  const modals = document.querySelectorAll('.modal');
  modals.forEach(modal => {
    if (e.target === modal) {
      modal.style.display = 'none';
    }
  });
});

// Scroll animation
const scrollItems = document.querySelectorAll('.scroll-item, tbody tr');
function checkScroll(){
  const triggerBottom = window.innerHeight * 0.9;
  scrollItems.forEach(item=>{
    const boxTop = item.getBoundingClientRect().top;
    if(boxTop < triggerBottom){item.classList.add('visible');}
  });
}
window.addEventListener('scroll', checkScroll);
window.addEventListener('load', checkScroll);

// Search function
function performSearch() {
  const searchText = document.getElementById('searchInput').value.toLowerCase();
  const rows = document.querySelectorAll('#appointmentsTable tr');
  
  rows.forEach(row => {
    const userCell = row.cells[0];
    if (userCell) {
      const userText = userCell.textContent.toLowerCase();
      if (userText.includes(searchText)) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    }
  });
}

// Delete appointment function
function deleteAppointment(appointmentId) {
  document.getElementById('deleteAppointmentId').value = appointmentId;
  openModal('deleteModal');
}

// Initialize dark mode from localStorage
document.addEventListener('DOMContentLoaded', function() {
  // Check for saved dark mode preference
  if (localStorage.getItem('darkMode') === 'enabled') {
    document.body.classList.add('dark');
  }
  
  const darkToggle = document.querySelector('.dark-toggle');
  const icon = darkToggle.querySelector('i');
  
  if(document.body.classList.contains('dark')) {
    icon.className = 'ri-sun-line';
    darkToggle.title = 'Switch to Light Mode';
  } else {
    icon.className = 'ri-moon-line';
    darkToggle.title = 'Switch to Dark Mode';
  }
  
  // Add search button functionality
  const searchButton = document.getElementById('searchButton');
  const searchInput = document.getElementById('searchInput');
  
  if (searchButton) {
    searchButton.addEventListener('click', performSearch);
  }
  
  // Add Enter key functionality for search
  if (searchInput) {
    searchInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        performSearch();
      }
    });
  }
  
  // Add room type filter functionality
  const roomTypeFilter = document.getElementById('roomTypeFilter');
  const statusFilter = document.getElementById('statusFilter');
  const dateFilter = document.getElementById('dateFilter');
  
  function filterTable() {
    const selectedRoomType = roomTypeFilter.value;
    const selectedStatus = statusFilter.value;
    const selectedDate = dateFilter.value;
    const searchText = searchInput.value.toLowerCase();
    const rows = document.querySelectorAll('#appointmentsTable tr');
    
    rows.forEach(row => {
      const roomTypeCell = row.cells[3];
      const statusCell = row.cells[4];
      const dateCell = row.cells[1];
      const userCell = row.cells[0];
      
      let showRow = true;
      
      // Filter by room type
      if (selectedRoomType !== 'All Room Types' && roomTypeCell) {
        const roomTypeText = roomTypeCell.textContent.trim();
        if (!roomTypeText.includes(selectedRoomType)) {
          showRow = false;
        }
      }
      
      // Filter by status
      if (selectedStatus !== 'All Status' && statusCell) {
        const statusText = statusCell.textContent.trim();
        if (!statusText.includes(selectedStatus)) {
          showRow = false;
        }
      }
      
      // Filter by search text
      if (searchText && userCell) {
        const userText = userCell.textContent.toLowerCase();
        if (!userText.includes(searchText)) {
          showRow = false;
        }
      }
      
      // Filter by date (simplified - in real app you would parse dates)
      if (selectedDate !== 'All Dates' && dateCell) {
        // This is a simplified date filter - in a real app you would parse dates properly
        const dateText = dateCell.textContent.trim();
        const today = new Date();
        const tomorrow = new Date();
        tomorrow.setDate(today.getDate() + 1);
        
        const todayFormatted = today.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const tomorrowFormatted = tomorrow.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        
        if (selectedDate === 'Today' && !dateText.includes(todayFormatted)) {
          showRow = false;
        } else if (selectedDate === 'Tomorrow' && !dateText.includes(tomorrowFormatted)) {
          showRow = false;
        }
      }
      
      row.style.display = showRow ? '' : 'none';
    });
  }
  
  // Add event listeners for filters
  if (roomTypeFilter) roomTypeFilter.addEventListener('change', filterTable);
  if (statusFilter) statusFilter.addEventListener('change', filterTable);
  if (dateFilter) dateFilter.addEventListener('change', filterTable);
  
  // Add time calculation for book modal
  const bookModal = document.getElementById('bookModal');
  if (bookModal) {
    const startTimeInput = bookModal.querySelector('#startTime');
    const durationSelect = bookModal.querySelector('#duration');
    const endTimeInput = bookModal.querySelector('#endTime');
    
    function calculateEndTime() {
      if (startTimeInput.value && durationSelect.value) {
        const [hours, minutes] = startTimeInput.value.split(':').map(Number);
        const duration = parseInt(durationSelect.value);
        const totalMinutes = hours * 60 + minutes + duration * 60;
        const endHours = Math.floor(totalMinutes / 60) % 24;
        const endMinutes = totalMinutes % 60;
        
        // Format the end time as HH:MM
        endTimeInput.value = `${endHours.toString().padStart(2, '0')}:${endMinutes.toString().padStart(2, '0')}`;
      }
    }
    
    startTimeInput.addEventListener('change', calculateEndTime);
    durationSelect.addEventListener('change', calculateEndTime);
  }
});

// Function to logout
function logout() {
  // In a real application, you would clear sessions and redirect
  alert('Logged out successfully!');
  window.location.href = 'login.php';
}
</script>

</body>
</html>

<?php
// Close database connection
$conn->close();
?>