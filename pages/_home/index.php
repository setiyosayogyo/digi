<?php 
switch( @$_SESSION['menu']['selected_menu'] ) {
  // case 'i': include "input.php"; break;
  // case 'e': include "edit.php"; break;
  // case 'd': include "del.php"; break;
  // case 'u': include "fileUpload.php"; break;
  // case 'a': include "terupload.php"; break;
  // case 's': include "show.php"; break;
  default: include "main.php"; break;
} ?>