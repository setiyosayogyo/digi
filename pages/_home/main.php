<?php
if (isset($_SESSION['auth']['nama'])) {
  $userInfo = $_SESSION;
  // pre($_SESSION);
  echo "Selamat datang, " . htmlspecialchars($userInfo['auth']['nama']);

  if(empty($_SESSION['auth']['roles'])){
    echo "<br>Anda sudah login ADOP tetapi belum teregister di User Database BWI. 
    <br>Register dan Hubungi Admin untuk aktivasi role.
    <div class=\"row\">
    <div class=\"col-sm-2\">
      <button type=\"button\" class=\"btn btn-primary \" data-bs-toggle=\"modal\" data-bs-target=\"#userModal\">
      Register Disini </button>
    </div></div>";

// ambil data untuk pilihan user role pull down di modal
    $sql = "SELECT distinct role
        FROM tm_users t
        ORDER BY t.role ASC
        ";

    // Eksekusi query
    $result = $mysqli->query($sql);

    // Simpan hasil ke dalam array
    $data_role = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data_role[] = $row['role'];
        }
    }

    // pre($data_role);
  }
} else {
  echo "Anda belum login atau jaringan sedang error.";
}
?>
