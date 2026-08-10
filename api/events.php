<?php
require_once __DIR__ . '/_bootstrap.php';

requireMethod('POST');
$rawBody = file_get_contents('php://input');
$payload = readJsonBody();
$source = trim($_SERVER['HTTP_X_EVENT_SOURCE'] ?? $payload['source'] ?? '');
$eventId = trim($_SERVER['HTTP_X_EVENT_ID'] ?? $payload['event_id'] ?? '');
$eventType = trim($payload['event_type'] ?? '');
$occurredAt = normalizeDateTime($payload['occurred_at'] ?? null);

if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $source)
    || !preg_match('/^[A-Za-z0-9._:-]{1,128}$/', $eventId)
    || !preg_match('/^[a-z][a-z0-9._-]{1,63}$/', $eventType)) {
    apiResponse(false, 'Header/source event_id event_type wajib diisi.', null, 422, ['code' => 'VALIDATION_ERROR']);
}

$keys = [
    'SMARTBANK' => getenv('UMKM_INSIGHT_SMARTBANK_KEY') ?: '',
    'WARUNGPOS' => getenv('UMKM_INSIGHT_WARUNGPOS_KEY') ?: '',
    'MARKETPLACE' => getenv('UMKM_INSIGHT_MARKETPLACE_KEY') ?: '',
    'SUPPLIERHUB' => getenv('UMKM_INSIGHT_SUPPLIERHUB_KEY') ?: '',
];
$sourceKey = $keys[strtoupper($source)] ?? '';
if ($sourceKey === '') {
    apiResponse(false, 'Source event tidak dikonfigurasi.', null, 401, ['code' => 'UNAUTHORIZED']);
}

$providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (!hash_equals($sourceKey, $providedKey)) {
    apiResponse(false, 'API key event tidak valid.', null, 401, ['code' => 'UNAUTHORIZED']);
}

$secret = getenv('UMKM_INSIGHT_EVENT_HMAC_SECRET') ?: '';
$signature = $_SERVER['HTTP_X_EVENT_SIGNATURE'] ?? '';
if ($secret === '' || $signature === '' || !hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
    apiResponse(false, 'Signature event tidak valid.', null, 401, ['code' => 'INVALID_SIGNATURE']);
}

$subjectId = trim((string) ($payload['analytics_subject_id'] ?? ''));
$reference = trim((string) ($payload['transaction_id'] ?? $payload['external_ref_id'] ?? ''));
$hash = hash('sha256', $rawBody);

try {
    $pdo->beginTransaction();
    $rateStmt = $pdo->prepare('SELECT COUNT(*) FROM integration_events WHERE source = ? AND received_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE)');
    $rateStmt->execute([$source]);
    if ((int) $rateStmt->fetchColumn() >= 100) {
        $pdo->rollBack();
        apiResponse(false, 'Rate limit event terlampaui.', null, 429, ['code' => 'RATE_LIMITED']);
    }
    $eventStmt = $pdo->prepare('INSERT INTO integration_events (source, event_id, event_type, subject_id, source_reference, occurred_at, payload_hash, payload) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    try {
        $eventStmt->execute([$source, $eventId, $eventType, $subjectId ?: null, $reference ?: null, $occurredAt, $hash, $rawBody]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            $pdo->commit();
            apiResponse(true, 'Event duplikat diabaikan.', ['event_id' => $eventId, 'duplicate' => true], 202);
        }
        throw $error;
    }

    $mappingPending = false;
    if ($eventType === 'payment.settled') {
        if ($subjectId === '' || !isset($payload['amount'])) throw new RuntimeException('payment.settled membutuhkan analytics_subject_id dan amount.');
        if (!preg_match('/^[A-Za-z0-9._:-]{1,128}$/', $subjectId)) throw new RuntimeException('analytics_subject_id tidak valid.');
        if (!is_int($payload['amount']) && !is_float($payload['amount']) && !is_string($payload['amount'])) throw new RuntimeException('amount tidak valid.');
        $amount = filter_var($payload['amount'], FILTER_VALIDATE_FLOAT);
        if ($amount === false || !is_finite($amount) || $amount <= 0 || $amount > 999999999) throw new RuntimeException('amount di luar batas yang diizinkan.');
        $subjectStmt = $pdo->prepare('SELECT user_id FROM integration_subjects WHERE source = ? AND external_subject_id = ? LIMIT 1');
        $subjectStmt->execute([$source, $subjectId]);
        $subject = $subjectStmt->fetch();
        if (!$subject) {
            $mappingPending = true;
        } else {
            $cacheStmt = $pdo->prepare('INSERT INTO transaction_cache (external_id, user_id, type, source, amount, status, transaction_date, description, source_payload) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $cacheStmt->execute([$reference ?: $eventId, $subject['user_id'], 'Income', $source, number_format($amount, 2, '.', ''), 'Success', $occurredAt, substr(trim((string) ($payload['description'] ?? 'Payment settled')), 0, 255), $rawBody]);
        }
    }

    $pdo->commit();
    apiResponse(true, $mappingPending ? 'Event diterima; mapping subject diperlukan.' : 'Event diterima.', ['event_id' => $eventId, 'mapping_pending' => $mappingPending], 202);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log(json_encode(['event' => 'integration_event_rejected', 'source' => $source, 'event_id' => $eventId, 'error' => $error->getMessage()]));
    apiResponse(false, 'Event ditolak.', null, 422, ['code' => 'EVENT_REJECTED']);
}
