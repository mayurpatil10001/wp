<?php
function send_sms($number, $message){
    file_put_contents("otp_send_log.txt", date("c")." -> $number = $message\n", FILE_APPEND);
    return true;
}
?>
