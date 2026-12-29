<?php
function getrecentfees($table){
	include("libs/db_connect.php");
	$sql = "SELECT * FROM $table ORDER BY id DESC LIMIT 10";
	if ($result = db_query($sql, $con)) {
		$rowcount = db_num_rows($result);
		if ($rowcount == 0) {
			echo "No Recent Fees";
		}
		while ($feesdetails = db_fetch_assoc($result)) {
			$StudentID = $feesdetails['Student'];
			$BalanceID = $feesdetails['Balance'];
			$getfullname = sqlValue("SELECT FullName FROM students WHERE id='$StudentID'");
			$getbalance = sqlValue("SELECT Balance FROM students WHERE id='$BalanceID'");
			echo '<tr>
        <td>' . $feesdetails['id'] . '</td>
        <td>' . $getfullname . '</td>
        <td>' . $feesdetails['PaidAmount'] . '</td>
        <td>' . $getbalance . '</td></tr>';
		}
	}
}
?>
