<?php
function isMobileDevice() {
    return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo
|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i"
, $_SERVER["HTTP_USER_AGENT"]);
}
function log_activity($user_role, $type, $object, $conn){

   
    $stmt = $conn->prepare("INSERT INTO logs () VALUES ()");
    if (!$stmt->execute()) {
        return;
    }

    $last_id = $conn->insert_id;

  
    $hex_id = sprintf('%06X', $last_id);
    $id = "ADM-" . $hex_id;

  
    $datetime = (new DateTime("now", new DateTimeZone("Asia/Manila")))
                ->format("Y-m-d H:i:s");

    $action = $type . " " . $object;

  
    $device = isMobileDevice() ? "Mobile" : "Desktop/Laptop";

    
    $stmt = $conn->prepare("
        UPDATE logs
        SET id=?, user_role=?, action=?, type=?, timestamp=?, device=?
        WHERE number=?
    ");

    $stmt->bind_param(
        "ssssssi",
        $id,
        $user_role,
        $action,
        $type,
        $datetime,
        $device,
        $last_id
    );

    $stmt->execute();
    $stmt->close();
}