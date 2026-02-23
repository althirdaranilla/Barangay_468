<?php
session_start();
require_once "../database/pdo_connect.php";

// OPTIONAL: protect admin
// require "./components/auth.php";

$request_id = (int)($_POST['request_id'] ?? 0);
if ($request_id <= 0) {
    die("Invalid request.");
}

$pdo->beginTransaction();

try {
    // 1) Get request (must be pending)
    $rq = $pdo->prepare("SELECT * FROM blotter_requests WHERE request_id = ? FOR UPDATE");
    $rq->execute([$request_id]);
    $req = $rq->fetch(PDO::FETCH_ASSOC);

    if (!$req) throw new Exception("Request not found.");
    if (strtolower((string)$req['status']) !== 'pending') {
        throw new Exception("Only PENDING requests can be approved.");
    }

    // 2) Get parties from request (FULL MATCH)
    $p = $pdo->prepare("SELECT * FROM blotter_request_parties WHERE request_id = ? ORDER BY id ASC");
    $p->execute([$request_id]);
    $parties = $p->fetchAll(PDO::FETCH_ASSOC);

    if (!$parties) throw new Exception("No parties found for this request.");

    $hasComplainant = false;
    $hasRespondent  = false;

    $residentIds = [];
    foreach ($parties as $x) {
        if (($x['role'] ?? '') === 'COMPLAINANT') $hasComplainant = true;
        if (($x['role'] ?? '') === 'RESPONDENT')  $hasRespondent  = true;
        if (!empty($x['resident_id'])) $residentIds[] = (int)$x['resident_id'];
    }

    if (!$hasComplainant || !$hasRespondent) {
        throw new Exception("Request must have at least 1 COMPLAINANT and 1 RESPONDENT.");
    }

    // 3) Build resident map (NOTE: your residents table has NO address column)
    $resMap = [];
    $residentIds = array_values(array_unique($residentIds));
    if (!empty($residentIds)) {
        $placeholders = implode(',', array_fill(0, count($residentIds), '?'));
        $rs = $pdo->prepare("
            SELECT resident_id, fullname, contact_number, resident_details
            FROM residents
            WHERE resident_id IN ($placeholders)
        ");
        $rs->execute($residentIds);
        foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $resMap[(int)$r['resident_id']] = $r;
        }
    }

    // 4) Determine incident type text (since blotter.incident_type is NOT NULL in your table)
    $incident_type_text = null;
    if (!empty($req['incident_type_id'])) {
        $it = $pdo->prepare("SELECT type_name FROM incident_types WHERE type_id = ?");
        $it->execute([(int)$req['incident_type_id']]);
        $typeRow = $it->fetch(PDO::FETCH_ASSOC);
        $incident_type_text = $typeRow['type_name'] ?? null;
    }
    if (!$incident_type_text) {
        $incident_type_text = $req['incident_type_other'] ?? 'Others';
    }

    // 5) Decide classification (based on parties + serious crime)
    $anyOutside = false;
    foreach ($parties as $x) {
        // if resident_id exists => within = 1 automatically
        $within = !empty($x['resident_id']) ? 1 : (int)($x['is_within_barangay'] ?? 0);
        if ($within === 0) $anyOutside = true;
    }

    if ((int)$req['serious_crime'] === 1) {
        $classification = 'PNP_REFERRAL';
    } elseif ($anyOutside === false) {
        $classification = 'FULL_MEDIATION';
    } else {
        $classification = 'RECORD_ONLY';
    }

    // 6) For compatibility with your blotter table NOT NULL complainant_resident_id/respondent_resident_id:
    // take the FIRST resident_id if available, otherwise empty string (not null)
    $firstComplainantResidentId = '';
    $firstRespondentResidentId  = '';

    foreach ($parties as $x) {
        if ($firstComplainantResidentId === '' && ($x['role'] ?? '') === 'COMPLAINANT' && !empty($x['resident_id'])) {
            $firstComplainantResidentId = (string)$x['resident_id'];
        }
        if ($firstRespondentResidentId === '' && ($x['role'] ?? '') === 'RESPONDENT' && !empty($x['resident_id'])) {
            $firstRespondentResidentId = (string)$x['resident_id'];
        }
    }

    // 7) Insert blotter record (MAIN TABLE)
    $ins = $pdo->prepare("
        INSERT INTO blotter (
            blotter_no,
            incident_type,
            incident_date,
            incident_time,
            location,
            details,
            status,
            complainant_resident_id,
            respondent_resident_id,
            serious_crime,
            classification,
            incident_type_id,
            incident_type_other,
            evidence_file,
            action_taken,
            hearing_date,
            hearing_time
        ) VALUES (
            '', ?, ?, ?, ?, ?,
            'pending',
            ?, ?,
            ?, ?,
            ?, ?,
            NULL,
            NULL, NULL, NULL
        )
    ");

    $ins->execute([
        $incident_type_text,
        $req['incident_date'],
        ($req['incident_time'] ?: null),
        $req['location'],
        $req['details'],

        $firstComplainantResidentId, // varchar NOT NULL -> '' ok
        $firstRespondentResidentId,  // varchar NOT NULL -> '' ok

        (int)$req['serious_crime'],
        $classification,

        !empty($req['incident_type_id']) ? (int)$req['incident_type_id'] : null,
        $req['incident_type_other'] ?: null
    ]);

    $newBlotterId = (int)$pdo->lastInsertId();

    // 8) Generate blotter_no
    $blotter_no = "BLT-" . date("Y") . "-" . str_pad((string)$newBlotterId, 6, "0", STR_PAD_LEFT);
    $pdo->prepare("UPDATE blotter SET blotter_no = ? WHERE blotter_id = ?")
        ->execute([$blotter_no, $newBlotterId]);

    // 9) Insert parties into blotter_parties (FULL MATCH)
    $insP = $pdo->prepare("
        INSERT INTO blotter_parties
        (blotter_id, role, resident_id, full_name, mobile, address, is_within_barangay)
        VALUES (?,?,?,?,?,?,?)
    ");

    foreach ($parties as $x) {
        $role = $x['role'] ?? '';
        if ($role !== 'COMPLAINANT' && $role !== 'RESPONDENT') continue;

        $residentId = !empty($x['resident_id']) ? (int)$x['resident_id'] : null;

        $fullName = $x['full_name'] ?? null;
        $mobile   = $x['mobile'] ?? null;
        $address  = $x['address'] ?? null;

        // if resident, override with residents table values
        if ($residentId) {
            if (!isset($resMap[$residentId])) throw new Exception("Invalid resident in request parties.");
            $r = $resMap[$residentId];

            $fullName = $r['fullname'] ?? $fullName;
            if (empty($mobile) && !empty($r['contact_number'])) $mobile = $r['contact_number'];

            // fallback: use resident_details as "address"
            if (empty($address) && !empty($r['resident_details'])) $address = $r['resident_details'];

            $within = 1;
        } else {
            $within = (int)($x['is_within_barangay'] ?? 0);
        }

        $insP->execute([
            $newBlotterId,
            $role,
            $residentId,
            $fullName,
            $mobile,
            $address,
            $within
        ]);
    }

    // 10) Update request status
    $pdo->prepare("UPDATE blotter_requests SET status='approved' WHERE request_id=?")
        ->execute([$request_id]);

    $pdo->commit();

    header("Location: BlotterRequests.php?approved=1&blotter_id=$newBlotterId");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Approve failed: " . $e->getMessage());
}
