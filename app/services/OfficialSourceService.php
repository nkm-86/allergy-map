<?php
const SOURCE_REVIEW_DAYS = 365;

function sourceReviewNow(): int {
    static $now;
    return $now ??= time();
}

/** 確認日時の厳密なUTC解析。旧データの日付のみの形式も許容する。 */
function parseReviewDate(?string $value): ?int {
    if ($value === null || !preg_match('/^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?$/D', $value)) return null;
    if (strlen($value) === 10) $value .= ' 00:00:00';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
    return $date !== false && $date->format('Y-m-d H:i:s') === $value ? $date->getTimestamp() : null;
}

/** 確認済みとして扱う日時の条件。列名は内部の固定値のみを渡す。 */
function currentReviewCondition(PDO $pdo, string $column): string {
    $now = sourceReviewNow();
    $from = $pdo->quote(gmdate('Y-m-d H:i:s', $now - SOURCE_REVIEW_DAYS * 86400));
    $to = $pdo->quote(gmdate('Y-m-d H:i:s', $now));
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $normalized = "CASE WHEN length($column)=10 THEN $column || ' 00:00:00' ELSE $column END";
        return "(datetime($column, '+0 seconds') = ($normalized) AND datetime($column, '+0 seconds') BETWEEN $from AND $to)";
    }
    return "($column BETWEEN $from AND $to AND DAYOFMONTH($column) BETWEEN 1 AND DAYOFMONTH(LAST_DAY($column)))";
}

function verifiedSourceCondition(PDO $pdo): string {
    return "s.verification_status='verified' AND " . currentReviewCondition($pdo, 's.checked_at');
}

/** http / https の安全なURLかどうかを検証する */
function validSourceUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}

/** 確認日時が一定日数（デフォルト365日）を超過しているか判定する */
function isSourceStale(?string $checkedAt, int $maxDays = SOURCE_REVIEW_DAYS): bool {
    $ts = parseReviewDate($checkedAt);
    $now = sourceReviewNow();
    return $ts === null || $ts > $now || $now - $ts > $maxDays * 86400;
}

function effectiveSourceState(array $source): string {
    $state = $source['verification_status'] ?? 'pending';
    if ($state !== 'verified') return $state;
    return isSourceStale($source['checked_at'] ?? null) ? 'stale' : 'verified';
}

/** 店舗の確認状態配列から表示用ラベルを決定する */
function resolveOfficialTagFromStates(array $states): array {
    if (in_array('verified', $states, true)) {
        return ['公式情報確認済み'];
    }
    if (in_array('stale', $states, true)) {
        return ['公式情報の再確認が必要'];
    }
    if (in_array('pending', $states, true)) {
        return ['公式情報確認待ち'];
    }
    return [$states ? '公式情報に問題あり' : '公式情報未登録'];
}

/** 店舗の公式情報源の確認状態を日本語ラベルに変換して返す */
function officialTags(PDO $pdo, int $id): array {
    $q = $pdo->prepare('SELECT verification_status, checked_at FROM allergy_sources WHERE restaurant_id=?');
    $q->execute([$id]);
    return resolveOfficialTagFromStates(array_map('effectiveSourceState', $q->fetchAll(PDO::FETCH_ASSOC)));
}

/** 複数店舗の公式情報確認状態を一括取得する（N+1防止） */
function officialTagsByRestaurantIds(PDO $pdo, array $ids): array {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT restaurant_id, verification_status, checked_at FROM allergy_sources WHERE restaurant_id IN ($placeholders)");
    $q->execute($ids);
    $grouped = [];
    foreach ($ids as $id) {
        $grouped[$id] = [];
    }
    foreach ($q->fetchAll() as $row) {
        $grouped[(int)$row['restaurant_id']][] = effectiveSourceState($row);
    }
    $result = [];
    foreach ($grouped as $id => $states) {
        $result[$id] = resolveOfficialTagFromStates($states);
    }
    return $result;
}
